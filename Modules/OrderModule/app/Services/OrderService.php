<?php

namespace Modules\OrderModule\app\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Modules\CouponModule\app\Services\CouponService;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Repositories\OrderRepository;
use Modules\ReferralModule\app\Services\ReferralService;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;

/**
 * Orders of the student side (the admin side: OrderAdminService). place(): one transaction that re-checks everything, recomputes the prices from the
 * stored page counts (OrderPricingService), writes the order + snapshots, moves the uploads to orders/{id}/, redeems the coupon
 * (or keeps the referral discount), registers the first order (ReferralService) and logs files_received.
 * cancel(): the student, only while files_received; frees the coupon use and resets the referral first order.
 */
class OrderService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private OrderPricingService $pricingService,
        private OrderUploadService $uploadService,
        private CouponService $couponService,
        private ReferralService $referralService,
        private SettingService $settingService,
        private OrderStatusService $statusService,
    ) {}

    public function leadHours(): int
    {
        return max(0, (int) $this->settingService->get('min_lead_hours'));
    }

    // the earliest delivery time a student can choose now
    public function earliestDelivery(): Carbon
    {
        return now()->addHours($this->leadHours());
    }

    /**
     * The delivery times offered on a day: every 30 minutes from..to (config ordermodule.delivery_hours), "HH:MM".
     */
    public function timeSlots(): array
    {
        $hours = config('ordermodule.delivery_hours', ['from' => '00:00', 'to' => '23:30']);
        $toMinutes = fn (string $time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $slots = [];
        for ($minutes = $toMinutes($hours['from']); $minutes <= $toMinutes($hours['to']); $minutes += 30) {
            $slots[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $slots;
    }

    // the nearest slot a student can choose now: the earliest time (now + min_lead_hours) rounded up to 30 minutes
    // (after the day's last slot -> the next day's first slot; with delivery hours shorter than the day, before the first
    // slot -> that day's first slot)
    public function firstSlot(): Carbon
    {
        $slots = $this->timeSlots();
        $earliest = $this->earliestDelivery()->second(0);
        $day = $earliest->copy()->startOfDay();
        foreach ([$day, $day->copy()->addDay()] as $date) {
            foreach ($slots as $slot) {
                $at = $date->copy()->setTimeFromTimeString($slot);
                if ($at->gte($earliest)) {
                    return $at;
                }
            }
        }

        return $day->copy()->addDays(2)->setTimeFromTimeString($slots[0]);
    }

    public function latestDelivery(): Carbon
    {
        return now()->addDays((int) config('ordermodule.max_days_ahead', 60))->endOfDay();
    }

    /**
     * $data (validated by OrderRequest): files, order_extras, destination_type, pickup_point_id, address [...], delivery_at
     * (Carbon), recipient_name, recipient_phone, notes, payment_method, coupon_code. ValidationException on any problem
     * (nothing is written, moved files go back).
     */
    public function place(Student $student, User $by, array $data): Order
    {
        $moved = [];
        try {
            return DB::transaction(function () use ($student, $by, $data, &$moved) {
                $deliveryAt = $data['delivery_at'];
                if ($deliveryAt->lt($this->earliestDelivery()->subMinute())) {
                    throw ValidationException::withMessages(['delivery_date' => __('messages.orders.errors.lead_time', ['hours' => $this->leadHours()])]);
                }
                if ($deliveryAt->gt($this->latestDelivery())) {
                    throw ValidationException::withMessages(['delivery_date' => __('messages.orders.errors.too_far', ['days' => config('ordermodule.max_days_ahead', 60)])]);
                }

                $uploads = $this->uploadService->unusedFor($student, array_column($data['files'] ?? [], 'uuid'), lock: true);
                $price = $this->pricingService->calculate($student, $data, $uploads, strict: true);
                if ($price['errors']) {
                    throw ValidationException::withMessages($price['errors']);
                }

                $order = $this->orderRepository->createOrder($this->orderColumns($student, $data, $price));
                $order->code = 'LO-' . (1000 + $order->id);
                $this->orderRepository->save($order);

                foreach ($price['lines'] as $line) {
                    $upload = $line['upload'];
                    $from = $upload->path;
                    $path = $this->uploadService->attachToOrder($upload, $order->id);
                    $moved[] = [$path, $from];

                    $options = $price['options'];
                    $file = $this->orderRepository->createFile($order, [
                        'original_name' => $upload->original_name,
                        'path' => $path,
                        'mime' => $upload->mime,
                        'size_bytes' => $upload->size_bytes,
                        'pages' => $line['pages'],
                        'pages_verified' => $line['pages_verified'],
                        'paper_type_id' => $line['paper_type_id'],
                        'paper_type_name' => $options['types']->firstWhere('id', $line['paper_type_id'])->name,
                        'paper_size_id' => $line['paper_size_id'],
                        'paper_size_name' => $options['sizes']->firstWhere('id', $line['paper_size_id'])->name,
                        'color_mode' => $line['color_mode'],
                        'copies' => $line['copies'],
                        'unit_price' => $line['unit_price'],
                        'print_total' => $line['print_total'],
                        'extras_total' => $line['extras_total'],
                        'line_total' => $line['line_total'],
                    ]);
                    foreach ($line['extras'] as $extra) {
                        $this->orderRepository->createExtra($order, $this->extraColumns($extra) + ['order_file_id' => $file->id]);
                    }
                }
                foreach ($price['order_extras'] as $extra) {
                    $this->orderRepository->createExtra($order, $this->extraColumns($extra) + ['order_file_id' => null]);
                }

                if ($price['discount_source'] === Order::DISCOUNT_COUPON) {
                    // same checks with the coupon row locked: refused -> ValidationException (key coupon) -> all rolled back
                    $discount = $this->couponService->redeem($student, $price['coupon']['code'], $order->id, $price['base_amount']);
                    if (round($discount, 2) !== round($price['discount_amount'], 2)) {
                        $order->discount_amount = $discount;
                        $order->total = round($price['base_amount'] - $discount + $price['delivery_total'], 2);
                        $order->fill($this->ruleColumns($this->couponService->redeemedRule($price['coupon']['code'])));
                        $this->orderRepository->save($order);
                    }
                }
                // every student's first order (also without a referrer): the referral reward + "first order" for coupons
                $this->referralService->registerFirstOrder($student, $order->id, $price['print_subtotal']);

                $this->orderRepository->createLog($order, ['from_status_id' => null, 'to_status_id' => $order->order_status_id, 'user_id' => $by->id]);

                return $order;
            });
        } catch (\Throwable $e) {
            foreach (array_reverse($moved) as [$from, $to]) {
                $this->uploadService->moveBack($from, $to);
            }
            if ($e instanceof ValidationException && isset($e->errors()['coupon'])) {
                throw ValidationException::withMessages(['coupon_code' => $e->errors()['coupon']]);
            }
            throw $e;
        }
    }

    // null = cancelled, else the reason it can't be (the order must be this student's: else null is never returned, 404)
    public function cancel(Student $student, User $by, int $orderId): ?string
    {
        return DB::transaction(function () use ($student, $by, $orderId) {
            $order = $this->orderRepository->findForStudentLocked($student->id, $orderId);
            abort_if(! $order, 404);
            if (! $order->canBeCancelledByStudent()) {
                return __('messages.orders.cancel_not_allowed');
            }

            $from = $order->order_status_id;
            $order->orderStatus()->associate($this->statusService->find(OrderStatus::CANCELLED));
            $order->cancelled_by = $by->id;
            $this->orderRepository->save($order);
            $this->orderRepository->createLog($order, ['from_status_id' => $from, 'to_status_id' => $order->order_status_id, 'user_id' => $by->id,
                'note' => __('messages.orders.cancelled_by_student')]);

            $this->couponService->releaseForOrder($order->id);
            $this->referralService->cancelForOrder($order->id);

            return null;
        });
    }

    public function paginateFor(Student $student): LengthAwarePaginator
    {
        return $this->orderRepository->paginateForStudent($student->id);
    }

    public function findFor(Student $student, int $id): ?Order
    {
        return $this->orderRepository->findForStudent($student->id, $id);
    }

    // a download of one file of the student's own order (private disk, no public URL); not his / missing -> 404;
    // null = the file was removed (purged)
    public function downloadFile(Student $student, int $orderId, int $fileId): ?StreamedResponse
    {
        $file = $this->orderRepository->findFileForStudent($student->id, $orderId, $fileId);
        abort_if(! $file, 404);

        return $this->uploadService->downloadResponse($file);
    }

    // the order columns: snapshots of the destination, the recipient and every total
    private function orderColumns(Student $student, array $data, array $price): array
    {
        $isAddress = $price['destination']['type'] === Order::DESTINATION_ADDRESS;
        $address = $isAddress ? (array) ($data['address'] ?? []) : [];

        return [
            'student_id' => $student->id,
            'order_status_id' => $this->statusService->idFor(OrderStatus::FILES_RECEIVED),
            'payment_method' => $data['payment_method'],
            'destination_type' => $price['destination']['type'],
            'pickup_point_id' => $price['destination']['point']?->id,
            'pickup_point_name' => $price['destination']['point']?->name,
            'zone_id' => $price['destination']['zone']?->id,
            'zone_name' => $price['destination']['zone']?->name,
            'street' => $address['street'] ?? null,
            'building' => $address['building'] ?? null,
            'floor' => $address['floor'] ?? null,
            'apartment' => $address['apartment'] ?? null,
            'landmark' => $address['landmark'] ?? null,
            'label' => $address['label'] ?? null,
            'recipient_name' => $data['recipient_name'],
            'recipient_phone' => $data['recipient_phone'],
            'delivery_at' => $data['delivery_at'],
            'notes' => $data['notes'] ?? null,
            'print_subtotal' => $price['print_subtotal'],
            'extras_subtotal' => $price['extras_subtotal'],
            'base_amount' => $price['base_amount'],
            'discount_source' => $price['discount_source'],
            'coupon_id' => $price['coupon']['applied'] ? $price['coupon']['model']->id : null,
            'coupon_code' => $price['coupon']['applied'] ? $price['coupon']['code'] : null,
            'discount_amount' => $price['discount_amount'],
            ...$this->ruleColumns($price['discount_rule']),
            'destination_fee' => $price['destination_fee'],
            'extras_delivery_fee' => $price['extras_delivery_fee'],
            'delivery_total' => $price['delivery_total'],
            'total' => $price['total'],
            'needs_page_review' => collect($price['lines'])->contains(fn ($line) => ! $line['pages_verified']),
        ];
    }

    // the rule of the applied discount (null = no discount), kept for a later page fix
    private function ruleColumns(?array $rule): array
    {
        return ['discount_type' => $rule['type'] ?? null, 'discount_rate' => $rule['rate'] ?? null, 'discount_max' => $rule['max'] ?? null];
    }

    private function extraColumns(array $extra): array
    {
        return [
            'extra_id' => $extra['id'],
            'name' => $extra['name'],
            'price' => $extra['price'],
            'applies_to' => $extra['model']->applies_to,
            'delivery_fee' => (float) $extra['model']->delivery_fee,
            'quantity' => $extra['quantity'],
            'total' => $extra['total'],
        ];
    }
}
