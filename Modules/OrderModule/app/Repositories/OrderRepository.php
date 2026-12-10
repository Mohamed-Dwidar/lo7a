<?php

namespace Modules\OrderModule\app\Repositories;

use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderExtra;
use Modules\OrderModule\app\Models\OrderFile;
use Modules\OrderModule\app\Models\OrderPayment;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Models\OrderStatusLog;
use Prettus\Repository\Eloquent\BaseRepository;

class OrderRepository extends BaseRepository
{
    public function model()
    {
        return Order::class;
    }

    public function createOrder(array $data): Order
    {
        return Order::create($data);
    }

    public function save(Order $order): bool
    {
        return $order->save();
    }

    public function createFile(Order $order, array $data): OrderFile
    {
        return $order->files()->create($data);
    }

    public function createExtra(Order $order, array $data): OrderExtra
    {
        return $order->extras()->create($data);
    }

    public function createLog(Order $order, array $data): OrderStatusLog
    {
        return $order->statusLogs()->create($data + ['created_at' => now()]);
    }

    public function createPayment(Order $order, array $data): OrderPayment
    {
        return $order->payments()->create($data);
    }

    // the student's orders, newest first, with their files
    public function paginateForStudent(int $studentId, int $perPage = 12): LengthAwarePaginator
    {
        return Order::where('student_id', $studentId)->with('files')->latest('id')->paginate($perPage);
    }

    // one order of this student (null when it is not his)
    public function findForStudent(int $studentId, int $id): ?Order
    {
        return Order::where('student_id', $studentId)->with(['files.extras', 'orderExtras', 'statusLogs.toStatus'])->find($id);
    }

    // one file of one order of this student (null when the order or the file is not his)
    public function findFileForStudent(int $studentId, int $orderId, int $fileId): ?OrderFile
    {
        return OrderFile::where('order_id', $orderId)
            ->whereIn('order_id', Order::select('id')->where('student_id', $studentId))
            ->find($fileId);
    }

    public function findForStudentLocked(int $studentId, int $id): ?Order
    {
        return Order::where('student_id', $studentId)->lockForUpdate()->find($id);
    }

    /* ---------------- admin ---------------- */

    // the admin list: with the student's name / phone (deleted students too), the number of files and boards
    // ($studentId: only this student's orders)
    public function adminListQuery(?int $studentId = null)
    {
        return Order::query()
            ->select('orders.*', 'students.name as student_name', 'students.phone as student_phone')
            ->selectSub(DB::table('order_files')->selectRaw('count(*)')->whereColumn('order_files.order_id', 'orders.id'), 'files_count')
            ->selectSub(DB::table('order_files')->selectRaw('coalesce(sum(pages * copies), 0)')->whereColumn('order_files.order_id', 'orders.id'), 'boards_count')
            ->join('students', 'students.id', '=', 'orders.student_id')
            ->when($studentId !== null, fn ($query) => $query->where('orders.student_id', $studentId));
    }

    /**
     * The filters of the admin list on a query with students joined (empty ones are skipped): search, placed_from / placed_to /
     * delivery_from / delivery_to (Carbon days, both included), student_id, pickup_point_id, zone_id, payment_method, payment_status
     * (Order::PAYMENT_STATES, compared from paid_amount and total; due = whereDue(), so a delivered unpaid order is in unpaid and due),
     * paper_type_id + paper_size_id (both = on the same file), review, late ('1' = Order::isLate(), '0' = not),
     * next12h (whereNext12Hours()). The status is not here (the tabs count every status).
     */
    public function applyAdminFilters($query, array $filters)
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('orders.code', 'like', "%{$search}%")
                    ->orWhere('students.name', 'like', "%{$search}%")
                    ->orWhere('students.phone', 'like', "%{$search}%");
            });
        }
        foreach (['placed' => 'orders.created_at', 'delivery' => 'orders.delivery_at'] as $name => $column) {
            if (($filters[$name . '_from'] ?? null) instanceof Carbon) {
                $query->where($column, '>=', $filters[$name . '_from']->copy()->startOfDay());
            }
            if (($filters[$name . '_to'] ?? null) instanceof Carbon) {
                $query->where($column, '<=', $filters[$name . '_to']->copy()->endOfDay());
            }
        }
        foreach (['student_id', 'pickup_point_id', 'zone_id', 'payment_method'] as $column) {
            if (! empty($filters[$column])) {
                $query->where('orders.' . $column, $filters[$column]);
            }
        }
        // Order::paymentState() in SQL (a cancelled order: all that was paid is a refund)
        $cancelled = OrderStatus::select('id')->where('key', OrderStatus::CANCELLED);
        match ($filters['payment_status'] ?? null) {
            Order::PAYMENT_UNPAID => $query->whereNull('orders.paid_amount'),
            Order::PAYMENT_PAID => $query->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereColumn('orders.paid_amount', 'orders.total')->whereNotIn('orders.order_status_id', $cancelled))
                ->orWhere(fn ($query) => $query->where('orders.paid_amount', 0)->whereIn('orders.order_status_id', $cancelled))),
            Order::PAYMENT_DUE => $this->whereDue($query),
            Order::PAYMENT_REFUND => $query->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereColumn('orders.paid_amount', '>', 'orders.total')->whereNotIn('orders.order_status_id', $cancelled))
                ->orWhere(fn ($query) => $query->where('orders.paid_amount', '>', 0)->whereIn('orders.order_status_id', $cancelled))),
            default => null,
        };
        $paper = array_filter(['paper_type_id' => $filters['paper_type_id'] ?? null, 'paper_size_id' => $filters['paper_size_id'] ?? null]);
        if ($paper) {
            $query->whereExists(fn ($files) => $files->from('order_files')->whereColumn('order_files.order_id', 'orders.id')->where($paper));
        }
        if (! empty($filters['review'])) {
            $query->where('orders.needs_page_review', true);
        }
        // Order::isLate() in SQL
        $active = OrderStatus::select('id')->where('is_final', false);
        match ((string) ($filters['late'] ?? '')) {
            '1' => $query->where('orders.delivery_at', '<', Carbon::now())->whereIn('orders.order_status_id', $active),
            '0' => $query->where(fn ($query) => $query->where('orders.delivery_at', '>=', Carbon::now())->orWhereNotIn('orders.order_status_id', $active)),
            default => null,
        };
        if (! empty($filters['next12h'])) {
            $this->whereNext12Hours($query);
        }

        return $query;
    }

    // still to deliver in the next 12 hours: not final, its time not passed (never a late order)
    public function whereNext12Hours($query)
    {
        return $query->whereBetween('orders.delivery_at', [Carbon::now(), Carbon::now()->addHours(12)])
            ->whereIn('orders.order_status_id', OrderStatus::select('id')->where('is_final', false));
    }

    /**
     * "Amounts due" (the list's filter and the dashboard): delivered orders not fully paid, unpaid ones too, and active orders
     * paid in part. An active order without a payment is "expected", not due.
     */
    public function whereDue($query)
    {
        $delivered = OrderStatus::select('id')->where('key', OrderStatus::DELIVERED);
        $active = OrderStatus::select('id')->where('is_final', false);

        return $query->where(fn ($query) => $query
            ->where(fn ($query) => $query->whereIn('orders.order_status_id', $delivered)->whereRaw('coalesce(orders.paid_amount, 0) < orders.total'))
            ->orWhere(fn ($query) => $query->whereIn('orders.order_status_id', $active)->whereColumn('orders.paid_amount', '<', 'orders.total')));
    }

    // orders whose delivery time is on this day
    public function whereDeliveryOn($query, Carbon $day)
    {
        return $query->whereBetween('orders.delivery_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
    }

    // [order_status_id => number of orders] with these filters ($day: only the orders delivered on it)
    public function countByStatus(array $filters, ?Carbon $day = null): array
    {
        $query = DB::table('orders')->join('students', 'students.id', '=', 'orders.student_id');

        if ($day) {
            $this->whereDeliveryOn($query, $day);
        }

        return $this->applyAdminFilters($query, $filters)
            ->selectRaw('orders.order_status_id, count(*) as orders_count')->groupBy('orders.order_status_id')
            ->pluck('orders_count', 'order_status_id')->map(fn ($count) => (int) $count)->all();
    }

    // the admin order page
    public function findForAdmin(int $id): Order
    {
        return Order::with(['student.user', 'files.extras', 'files.printedBy.userable', 'orderExtras', 'statusLogs.fromStatus', 'statusLogs.toStatus',
            'statusLogs.user.userable', 'payments.user.userable'])->findOrFail($id);
    }

    public function findOrFail($id): Order
    {
        return Order::findOrFail($id);
    }

    // the order row locked until the transaction ends (every admin change)
    public function findLocked(int $id): Order
    {
        return Order::lockForUpdate()->findOrFail($id);
    }

    public function findFile(int $orderId, int $fileId): OrderFile
    {
        return OrderFile::where('order_id', $orderId)->findOrFail($fileId);
    }

    public function saveFile(OrderFile $file): bool
    {
        return $file->save();
    }

    public function saveExtra(OrderExtra $extra): bool
    {
        return $extra->save();
    }

    // [files, printed ones]
    public function printedCounts(int $orderId): array
    {
        $files = OrderFile::where('order_id', $orderId);

        return [(clone $files)->count(), $files->whereNotNull('printed_at')->count()];
    }

    /* ---------------- file purge ---------------- */

    // the bytes of every order file still on the disk
    public function storedFilesSize(): int
    {
        return (int) OrderFile::whereNull('purged_at')->sum('size_bytes');
    }

    /**
     * Orders in one of these statuses ($statusIds) whose last status change is before $before and that still have files on the
     * disk. The log also holds notes (from = to): they are not status changes. An order without a change counts from its placing.
     */
    public function purgeableOrders(array $statusIds, Carbon $before)
    {
        return Order::whereIn('order_status_id', $statusIds)
            ->where('orders.created_at', '<', $before)
            ->whereNotExists(fn ($logs) => $logs->from('order_status_logs')->whereColumn('order_status_logs.order_id', 'orders.id')
                ->where('order_status_logs.created_at', '>=', $before)
                ->where(fn ($change) => $change->whereNull('from_status_id')->orWhereColumn('from_status_id', '<>', 'to_status_id')))
            ->whereExists(fn ($files) => $files->from('order_files')->whereColumn('order_files.order_id', 'orders.id')->whereNull('purged_at'));
    }

    // [files, bytes, orders] that purgeableOrders() would remove
    public function purgeableTotals(array $statusIds, Carbon $before): array
    {
        $files = OrderFile::whereNull('purged_at')->whereIn('order_id', $this->purgeableOrders($statusIds, $before)->select('orders.id'));

        return [(clone $files)->count(), (int) (clone $files)->sum('size_bytes'), (clone $files)->distinct()->count('order_id')];
    }

    public function purgeableOrderIds(array $statusIds, Carbon $before): array
    {
        return $this->purgeableOrders($statusIds, $before)->orderBy('orders.id')->pluck('orders.id')->all();
    }

    // the same order, locked, or null when it no longer qualifies (e.g. reopened meanwhile)
    public function findPurgeableLocked(int $id, array $statusIds, Carbon $before): ?Order
    {
        return $this->purgeableOrders($statusIds, $before)->whereKey($id)->lockForUpdate()->first();
    }
}
