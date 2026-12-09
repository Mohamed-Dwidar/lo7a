{{--
    The payment status badge, soft like the order status badge (tinted background, dark text, thin border): Paid green (any
    method); unpaid cash = "Pay on delivery" grey; unpaid InstaPay / wallet = "Unpaid" amber. Every payment status display
    uses it. @include('ordermodule::account.partials.payment-badge', ['order' => $order])
--}}
@php
    $state = $order->payment_status === 'paid' ? 'paid' : ($order->payment_method === 'cash' ? 'pay_on_delivery' : 'unpaid');
    $icon = ['paid' => 'ti-circle-check', 'pay_on_delivery' => 'ti-cash', 'unpaid' => 'ti-clock'][$state];
@endphp
<span class="order-pay-status order-pay-status--{{ $state }}">
    <i class="ti {{ $icon }}" aria-hidden="true"></i>{{ __('messages.orders.payment_statuses.' . $state) }}
</span>
