<?php

namespace Modules\OrderModule\app\Repositories;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\OrderModule\app\Models\OrderPayment;

// read-only sums and counts over orders (the new-order alerts and the dashboard); the rows of lists come from OrderRepository
class OrderStatsRepository
{
    public function __construct(private OrderRepository $orderRepository) {}

    public function lastId(): int
    {
        return (int) DB::table('orders')->max('id');
    }

    // the newest $limit orders after this id, newest first: id, code, total, student (name)
    public function placedAfter(int $id, int $limit): Collection
    {
        return DB::table('orders')->join('students', 'students.id', '=', 'orders.student_id')
            ->where('orders.id', '>', $id)
            ->orderByDesc('orders.id')->limit($limit)
            ->get(['orders.id', 'orders.code', 'orders.total', 'students.name as student']);
    }

    public function countInStatus(int $statusId): int
    {
        return DB::table('orders')->where('order_status_id', $statusId)->count();
    }

    // ['Y-m-d' => orders placed that day] (days without orders are missing)
    public function placedPerDay(Carbon $from, Carbon $to): array
    {
        return DB::table('orders')->whereBetween('created_at', [$from, $to])
            ->selectRaw('date(created_at) as day, count(*) as orders_count')->groupByRaw('date(created_at)')
            ->pluck('orders_count', 'day')->map(fn ($count) => (int) $count)->all();
    }

    // ['Y-m-d' => payments - refunds made that day] (a later refund never changes a past day)
    public function collectedPerDay(Carbon $from, Carbon $to): array
    {
        return DB::table('order_payments')->whereBetween('created_at', [$from, $to])
            ->selectRaw('date(created_at) as day, sum(case when type = ? then -amount else amount end) as collected', [OrderPayment::TYPE_REFUND])
            ->groupByRaw('date(created_at)')
            ->pluck('collected', 'day')->map(fn ($amount) => round((float) $amount, 2))->all();
    }

    /**
     * The orders with work left to do ($activeIds = the statuses that are not final): active, late (Order::isLate()), next12h
     * (OrderRepository::whereNext12Hours()), review (needs a page check), expected (the totals of those without a payment).
     */
    public function activeTotals(array $activeIds, Carbon $now): object
    {
        return DB::table('orders')->whereIn('order_status_id', $activeIds)
            ->selectRaw('count(*) as active')
            ->selectRaw('coalesce(sum(case when delivery_at < ? then 1 else 0 end), 0) as late', [$now])
            ->selectRaw('coalesce(sum(case when delivery_at between ? and ? then 1 else 0 end), 0) as next12h', [$now, $now->copy()->addHours(12)])
            ->selectRaw('coalesce(sum(case when needs_page_review = 1 then 1 else 0 end), 0) as review')
            ->selectRaw('coalesce(sum(case when paid_amount is null then total else 0 end), 0) as expected')
            ->first();
    }

    // what is left to pay of the due orders (OrderRepository::whereDue())
    public function dueTotal(): float
    {
        return round((float) $this->orderRepository->whereDue(DB::table('orders'))->sum(DB::raw('orders.total - coalesce(orders.paid_amount, 0)')), 2);
    }

    // Order::refundAmount() of every order in SQL (like StudentRepository::orderTotals(): change them together)
    public function refundTotal(int $cancelledId): float
    {
        $row = DB::table('orders')->whereNotNull('paid_amount')
            ->selectRaw('sum(case when order_status_id = ? then paid_amount when paid_amount > total then paid_amount - total else 0 end) as refund', [$cancelledId])
            ->first();

        return round((float) $row->refund, 2);
    }
}
