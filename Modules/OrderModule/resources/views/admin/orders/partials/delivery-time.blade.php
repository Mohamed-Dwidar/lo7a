{{--
    The delivery time cell of the admin list: the date and time over how far it is: "Late 11h", "in 3h", "Tomorrow", "in 4d"
    (nothing once the status is final). ['order' => Order]
--}}
@php
    $at = $order->delivery_at;
    $late = $order->isLate();
    $minutes = max(1, (int) abs(now()->diffInMinutes($at)));
    $days = (int) abs(today()->diffInDays($at->copy()->startOfDay()));
    $span = fn (string $unit, int $count) => __('messages.orders.admin.relative.' . $unit, ['count' => $count]);
    $hours = $minutes < 60 ? $span('minutes', $minutes) : $span('hours', intdiv($minutes, 60));
    $relative = match (true) {
        $order->orderStatus->is_final => null,
        $late => __('messages.orders.admin.relative.late', ['time' => $minutes < 1440 ? $hours : $span('days', intdiv($minutes, 1440))]),
        // a few hours away stays in hours after midnight too
        $days === 0 || $minutes < 360 => __('messages.orders.admin.relative.in', ['time' => $hours]),
        $days === 1 => __('messages.orders.admin.relative.tomorrow'),
        default => __('messages.orders.admin.relative.in', ['time' => $span('days', $days)]),
    };
@endphp
<div @class(['order-due', 'order-due--late' => $late])>
    <strong>@include('ordermodule::admin.orders.partials.when', ['at' => $at])</strong>
    @if ($relative)
        <div class="order-due__relative">{{ $relative }}</div>
    @endif
</div>
