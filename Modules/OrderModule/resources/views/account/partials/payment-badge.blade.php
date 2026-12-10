{{--
    The payment badge, soft like the order status badge (tinted background, dark text, thin border), from Order::paymentState():
    Paid green (any method); unpaid cash = "Pay on delivery" grey; unpaid InstaPay / wallet = "Unpaid" amber; the total changed after
    the payment = "Paid X · Due Y" amber / "Paid X · Refund Y" blue. Every payment status display uses it.
    @include('ordermodule::account.partials.payment-badge', ['order' => $order])
--}}
@php
    $state = $order->paymentState();
    $label = $order->paymentLabel();
    if ($state === 'unpaid' && $order->payment_method === 'cash') {
        $state = 'pay_on_delivery';
        $label = __('messages.orders.payment_statuses.pay_on_delivery');
    }
    // "Paid X ·" and "Due Y": two blocks, a narrow badge wraps between them
    $parts = explode("\u{00A0}· ", $label, 2);
    $icon = ['paid' => 'ti-circle-check', 'pay_on_delivery' => 'ti-cash', 'unpaid' => 'ti-clock', 'due' => 'ti-clock', 'refund' => 'ti-receipt-refund'][$state];
@endphp
<span class="order-pay-status order-pay-status--{{ $state }}">
    <i class="ti {{ $icon }}" aria-hidden="true"></i>@if (count($parts) > 1)<span><span class="order-pay-status__part">{{ $parts[0] }} ·</span> <span class="order-pay-status__part">{{ $parts[1] }}</span></span>@else{{ $label }}@endif
</span>
