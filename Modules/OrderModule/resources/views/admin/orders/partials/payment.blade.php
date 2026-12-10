{{-- The payment cell of the admin list: the method over the shared payment badge. --}}
<div class="small mb-1">{{ __('messages.orders.payment_methods.' . $order->payment_method) }}</div>
@include('ordermodule::account.partials.payment-badge', ['order' => $order])
