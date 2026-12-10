<?php

namespace Modules\OrderModule\app\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Repositories\OrderRepository;
use Modules\OrderModule\app\Repositories\OrderStatsRepository;

/**
 * Read-only numbers about orders: the poll of the new-order alerts and the order parts of the dashboard (DashboardModule).
 * The caller checks can:orders. "Active" = the status is not final, as on the orders list.
 */
class OrderStatsService
{
    // one poll answers at most this many orders (the newest): enough for 15 seconds, or after a weekend away
    const POLL_LIMIT = 20;

    public function __construct(
        private OrderStatsRepository $statsRepository,
        private OrderRepository $orderRepository,
        private OrderStatusService $statusService,
    ) {}

    /**
     * ['latest' => [[id, code, student, total, url]] newest first, 'files_received_count', 'last_id'].
     * $after: the last order id the browser has seen; null = a browser that never polled: no orders, it starts from last_id.
     */
    public function poll(?int $after): array
    {
        $orders = $after === null ? collect() : $this->statsRepository->placedAfter($after, self::POLL_LIMIT);

        return [
            'latest' => $orders->map(fn ($order) => [
                'id' => (int) $order->id,
                'code' => $order->code,
                'student' => $order->student,
                'total' => Str::money($order->total),
                'url' => route('admin.orders.show', $order->id),
            ])->all(),
            'files_received_count' => $this->statsRepository->countInStatus($this->statusService->idFor(OrderStatus::FILES_RECEIVED)),
            // from the rows when there are any, so an order placed between the two queries isn't skipped
            'last_id' => $orders->isNotEmpty() ? (int) $orders->first()->id : $this->statsRepository->lastId(),
        ];
    }

    /**
     * Every day of the period, zeros included: ['Y-m-d' => ['orders' => n, 'collected' => amount]]. orders = placed that day
     * (cancelled ones too), collected = payments - refunds made that day (can be negative).
     */
    public function perDay(Carbon $from, Carbon $to): array
    {
        $placed = $this->statsRepository->placedPerDay($from, $to);
        $collected = $this->statsRepository->collectedPerDay($from, $to);
        $days = [];
        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            $key = $day->format('Y-m-d');
            $days[$key] = ['orders' => $placed[$key] ?? 0, 'collected' => $collected[$key] ?? 0.0];
        }

        return $days;
    }

    // ['active', 'late', 'next12h', 'review' => counts; 'expected', 'due', 'refund' => amounts]
    public function now(): array
    {
        $active = $this->statsRepository->activeTotals($this->statusService->activeIds(), Carbon::now());

        return array_map('intval', ['active' => $active->active, 'late' => $active->late, 'next12h' => $active->next12h, 'review' => $active->review])
            + array_map(fn ($amount) => round((float) $amount, 2), [
                'expected' => $active->expected,
                'due' => $this->statsRepository->dueTotal(),
                'refund' => $this->statsRepository->refundTotal($this->statusService->idFor(OrderStatus::CANCELLED)),
            ]);
    }

    // the late orders, the longest waiting first
    public function late(int $limit): Collection
    {
        return $this->activeQuery()->where('orders.delivery_at', '<', Carbon::now())->orderBy('orders.delivery_at')->orderBy('orders.id')->limit($limit)->get();
    }

    // still to deliver in the next 12 hours, by time
    public function next12Hours(int $limit): Collection
    {
        return $this->orderRepository->whereNext12Hours($this->activeQuery())->orderBy('orders.delivery_at')->orderBy('orders.id')->limit($limit)->get();
    }

    // active orders whose page count needs a check, the soonest delivery first
    public function needsReview(int $limit): Collection
    {
        return $this->activeQuery()->where('orders.needs_page_review', true)->orderBy('orders.delivery_at')->orderBy('orders.id')->limit($limit)->get();
    }

    // the newest orders, every status
    public function latest(int $limit): Collection
    {
        return $this->orderRepository->adminListQuery()->orderByDesc('orders.id')->limit($limit)->get();
    }

    private function activeQuery()
    {
        return $this->orderRepository->adminListQuery()->whereIn('orders.order_status_id', $this->statusService->activeIds());
    }
}
