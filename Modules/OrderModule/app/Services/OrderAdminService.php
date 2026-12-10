<?php

namespace Modules\OrderModule\app\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\CouponModule\app\Services\CouponService;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderFile;
use Modules\OrderModule\app\Models\OrderPayment;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Repositories\OrderRepository;
use Modules\ReferralModule\app\Services\ReferralService;
use Modules\UserModule\app\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Orders of the admin side (can:orders). Every change runs in a transaction with the order row locked and writes a log line
 * (a status change, or a note with from = to).
 * Statuses are free: any status to any other one. The hooks follow the change:
 *  - into cancelled: the coupon use is freed and the referral first order reset (same as a student's cancel)
 *  - out of cancelled: the coupon use is stored again without checks, and the order is the student's first one if he has none now
 *  - delivered AND fully paid (paid_amount >= total), whichever comes last, a page fix included: the referral reward is approved (once); leaving that state never touches it
 */
class OrderAdminService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private OrderPricingService $pricingService,
        private OrderUploadService $uploadService,
        private OrderStatusService $statusService,
        private CouponService $couponService,
        private ReferralService $referralService,
    ) {}

    /* ---------------- list ---------------- */

    // the list's tabs that are not one status: every order still in work, and those of them delivered today
    const TAB_ACTIVE = 'active';
    const TAB_TODAY = 'today';

    // $studentId: only this student's orders
    public function listQuery(?int $studentId = null)
    {
        return $this->orderRepository->adminListQuery($studentId);
    }

    // $filters: OrderRepository::applyAdminFilters() + status (a tab: TAB_ACTIVE, TAB_TODAY or a status key; anything else = all)
    public function applyFilters($query, array $filters)
    {
        $this->orderRepository->applyAdminFilters($query, $filters);
        $tab = $filters['status'] ?? null;
        if (in_array($tab, [self::TAB_ACTIVE, self::TAB_TODAY], true)) {
            $query->whereIn('orders.order_status_id', $this->statusService->activeIds());
            if ($tab === self::TAB_TODAY) {
                $this->orderRepository->whereDeliveryOn($query, Carbon::today());
            }
        } elseif (in_array($tab, OrderStatus::KEYS, true)) {
            $query->where('orders.order_status_id', $this->statusService->idFor($tab));
        }

        return $query;
    }

    // the numbers on the tabs with the other filters applied: ['active' => n, 'today' => n, 'all' => n, status key => n]
    public function statusCounts(array $filters): array
    {
        $counts = $this->orderRepository->countByStatus($filters);
        $today = $this->orderRepository->countByStatus($filters, Carbon::today());
        $active = array_flip($this->statusService->activeIds());

        return [
            self::TAB_ACTIVE => array_sum(array_intersect_key($counts, $active)),
            self::TAB_TODAY => array_sum(array_intersect_key($today, $active)),
            'all' => array_sum($counts),
        ]
            + $this->statusService->all()->map(fn (OrderStatus $status) => $counts[$status->id] ?? 0)->all();
    }

    public function find(int $id): Order
    {
        return $this->orderRepository->findForAdmin($id);
    }

    public function findFile(int $orderId, int $fileId): OrderFile
    {
        return $this->orderRepository->findFile($orderId, $fileId);
    }

    // null = the file was removed (purged)
    public function downloadFile(int $orderId, int $fileId): ?StreamedResponse
    {
        return $this->uploadService->downloadResponse($this->findFile($orderId, $fileId));
    }

    /* ---------------- status ---------------- */

    /**
     * Any status -> any other one. $deliveryAt: the new delivery time, required (and different) when a not collected order goes
     * out for delivery again; ignored otherwise.
     */
    public function changeStatus(int $id, string $key, User $by, ?string $note = null, ?Carbon $deliveryAt = null): Order
    {
        return DB::transaction(function () use ($id, $key, $by, $note, $deliveryAt) {
            $order = $this->orderRepository->findLocked($id);
            $from = $order->orderStatus;
            $to = $this->statusService->find($key);
            if ($from->id === $to->id) {
                throw ValidationException::withMessages(['status' => __('orders.admin.errors.same_status')]);
            }

            if ($this->needsNewDelivery($from->key, $to->key)) {
                if (! $deliveryAt || $deliveryAt->equalTo($order->delivery_at)) {
                    throw ValidationException::withMessages(['delivery_date' => __('orders.admin.errors.new_delivery')]);
                }
                $note = trim($note . "\n" . $this->changeText('delivery', Str::dateTime($order->delivery_at), Str::dateTime($deliveryAt)));
                $order->delivery_at = $deliveryAt;
            }

            $order->orderStatus()->associate($to);
            $order->cancelled_by = $to->key === OrderStatus::CANCELLED ? $by->id : null;
            $this->orderRepository->save($order);
            $this->orderRepository->createLog($order, ['from_status_id' => $from->id, 'to_status_id' => $to->id, 'user_id' => $by->id, 'note' => $note ?: null]);

            if ($to->key === OrderStatus::CANCELLED) {
                $this->couponService->releaseForOrder($order->id);
                $this->referralService->cancelForOrder($order->id);
            } elseif ($from->key === OrderStatus::CANCELLED) {
                $this->reopened($order);
            }
            $this->approveReward($order);

            return $order;
        });
    }

    public function needsNewDelivery(string $from, string $to): bool
    {
        return $from === OrderStatus::NOT_COLLECTED && $to === OrderStatus::OUT_FOR_DELIVERY;
    }

    // the order counts again: its discount stays as stored (no coupon check: the admin decided)
    private function reopened(Order $order): void
    {
        if ($order->discount_source === Order::DISCOUNT_COUPON && $order->coupon_id) {
            $this->couponService->restoreForOrder($order->coupon_id, $order->student_id, $order->id, (float) $order->base_amount, (float) $order->discount_amount);
        }
        // does nothing when the student has a first order now
        $this->referralService->registerFirstOrder($order->student, $order->id, (float) $order->print_subtotal);
    }

    // safe to call after every change: only a pending reward is approved
    private function approveReward(Order $order): void
    {
        if ($order->status === OrderStatus::DELIVERED && $order->isPaid()) {
            $this->referralService->approveForOrder($order->id);
        }
    }

    /* ---------------- payment, delivery, notes ---------------- */

    // paid: the whole current total is paid (also when a part was paid before and the total changed since); unpaid: the payment is cleared
    public function setPaid(int $id, bool $paid, User $by): Order
    {
        return DB::transaction(function () use ($id, $paid, $by) {
            $order = $this->orderRepository->findLocked($id);
            // nothing to do; a refund is settled by markRefunded() only
            if ($paid ? $order->isPaid() : $order->paid_amount === null) {
                return $order;
            }

            $before = $order->paid_amount;
            if ($paid) {
                $order->fill(['paid_at' => now(), 'paid_by' => $by->id]);
            }
            $this->setPaidAmount($order, $paid ? (float) $order->total : null, $by, $paid ? null : __('orders.admin.ledger.marked_unpaid'));
            $note = __($paid ? 'orders.admin.logs.paid' : 'orders.admin.logs.unpaid', ['amount' => Str::money($paid ? $order->total : $before)]);
            if ($paid && $before !== null) {
                $note .= "\n" . $this->changeText('paid_amount', Str::money($before), Str::money($order->paid_amount));
            }
            $this->note($order, $by, $note);
            $this->approveReward($order);

            return $order;
        });
    }

    /**
     * The refund was given back: paid_amount = total; a cancelled order keeps nothing (no payment, so it is unpaid if it is
     * reopened). $amount: what the admin saw; refused when the order changed meanwhile.
     */
    public function markRefunded(int $id, float $amount, User $by, ?string $note = null): Order
    {
        return DB::transaction(function () use ($id, $amount, $by, $note) {
            $order = $this->orderRepository->findLocked($id);
            $refund = $order->refundAmount();
            if ($refund <= 0 || round($amount - $refund, 2) !== 0.0) {
                throw ValidationException::withMessages(['note' => __('orders.admin.errors.refund_changed')]);
            }

            $this->setPaidAmount($order, $order->status === OrderStatus::CANCELLED ? null : (float) $order->total, $by, $note);
            $this->note($order, $by, trim(__('orders.admin.logs.refunded', ['amount' => Str::money($refund)]) . "\n" . $note));

            return $order;
        });
    }

    /**
     * The only place that changes paid_amount: the difference becomes one ledger row (more = a payment, less = a refund), so
     * paid_amount is always the payments minus the refunds. null = nothing paid any more. Inside the caller's transaction, the
     * order row locked.
     */
    private function setPaidAmount(Order $order, ?float $amount, User $by, ?string $note = null): void
    {
        $difference = round(($amount ?? 0.0) - (float) $order->paid_amount, 2);
        $order->paid_amount = $amount;
        if ($amount === null) {
            $order->fill(['paid_at' => null, 'paid_by' => null]);
        }
        $this->orderRepository->save($order);

        if ($difference !== 0.0) {   // a free order has no money to move
            $this->orderRepository->createPayment($order, [
                'type' => $difference > 0 ? OrderPayment::TYPE_PAYMENT : OrderPayment::TYPE_REFUND,
                'amount' => abs($difference),
                'method' => $order->payment_method,
                'note' => $note ?: null,
                'user_id' => $by->id,
            ]);
        }
    }

    // $data: delivery_at (Carbon, any time: the lead time is for students only), recipient_name, recipient_phone
    public function updateDelivery(int $id, array $data, User $by): Order
    {
        return DB::transaction(function () use ($id, $data, $by) {
            $order = $this->orderRepository->findLocked($id);
            $changes = [];
            if (! $data['delivery_at']->equalTo($order->delivery_at)) {
                $changes[] = $this->changeText('delivery', Str::dateTime($order->delivery_at), Str::dateTime($data['delivery_at']));
            }
            $recipient = fn ($name, $phone) => $name . ' · ' . $phone;
            if ($data['recipient_name'] !== $order->recipient_name || $data['recipient_phone'] !== $order->recipient_phone) {
                $changes[] = $this->changeText('recipient', $recipient($order->recipient_name, $order->recipient_phone), $recipient($data['recipient_name'], $data['recipient_phone']));
            }
            if ($changes) {
                $order->fill(array_intersect_key($data, array_flip(['delivery_at', 'recipient_name', 'recipient_phone'])));
                $this->orderRepository->save($order);
                $this->note($order, $by, implode("\n", $changes));
            }

            return $order;
        });
    }

    // internal, never shown to the student
    public function updateNotes(int $id, ?string $notes): Order
    {
        return DB::transaction(function () use ($id, $notes) {
            $order = $this->orderRepository->findLocked($id);
            $order->admin_notes = $notes;
            $this->orderRepository->save($order);

            return $order;
        });
    }

    /* ---------------- files ---------------- */

    public function setPrinted(int $orderId, int $fileId, bool $printed, User $by): OrderFile
    {
        $file = $this->findFile($orderId, $fileId);
        if (($file->printed_at !== null) !== $printed) {
            $file->printed_at = $printed ? now() : null;
            $file->printedBy()->associate($printed ? $by : null);
            $this->orderRepository->saveFile($file);
        }

        return $file;
    }

    // [files, printed ones]
    public function printedCounts(int $orderId): array
    {
        return $this->orderRepository->printedCounts($orderId);
    }

    /**
     * The checked page count of a file: the file is verified, its line and the order's totals are recalculated from the order's
     * snapshots, and the coupon use / pending referral reward follow. The same number just confirms it. What was paid stays:
     * when the total of a paid order changes, the log says what is due or to refund now.
     */
    public function fixPages(int $orderId, int $fileId, int $pages, User $by): Order
    {
        return DB::transaction(function () use ($orderId, $fileId, $pages, $by) {
            $order = $this->orderRepository->findLocked($orderId);
            $order->load(['files.extras', 'orderExtras']);
            $file = $order->files->firstWhere('id', $fileId);
            abort_if(! $file, 404);

            $oldPages = $file->pages;
            $oldTotal = $order->total;
            $file->pages = $pages;
            $file->pages_verified = true;
            if ($pages !== $oldPages) {
                $this->pricingService->recalculate($order);
                foreach ($order->files as $line) {
                    $this->orderRepository->saveFile($line);
                    $line->extras->each(fn ($extra) => $this->orderRepository->saveExtra($extra));
                }
                $this->couponService->updateForOrder($order->id, (float) $order->base_amount, (float) $order->discount_amount);
                $this->referralService->updateForOrder($order->id, (float) $order->print_subtotal);
            } else {
                $this->orderRepository->saveFile($file);
            }
            $order->needs_page_review = $order->files->contains(fn (OrderFile $line) => ! $line->pages_verified);
            $this->orderRepository->save($order);

            $note = __('orders.admin.logs.pages', ['file' => $file->original_name, 'from' => $oldPages, 'to' => $pages]) . "\n"
                . $this->changeText('total', Str::money($oldTotal), Str::money($order->total));
            if ($order->paid_amount !== null && (float) $order->total !== (float) $oldTotal) {
                $note .= "\n" . __('orders.admin.logs.payment', ['state' => $order->paymentLabel()]);
            }
            $this->note($order, $by, $note);
            // a lower total can make a delivered order fully paid
            $this->approveReward($order);

            return $order;
        });
    }

    /* ---------------- log ---------------- */

    // a log line without a status change (from = to)
    public function note(Order $order, User $by, string $note): void
    {
        $this->orderRepository->createLog($order, ['from_status_id' => $order->order_status_id, 'to_status_id' => $order->order_status_id, 'user_id' => $by->id, 'note' => $note]);
    }

    // "Total: 70.00 EGP → 90.00 EGP"
    private function changeText(string $what, string $from, string $to): string
    {
        return __('orders.admin.logs.' . $what, ['from' => $from, 'to' => $to]);
    }
}
