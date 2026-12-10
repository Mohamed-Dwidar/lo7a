{{-- The payments and refunds of an order, newest first: type · method + signed amount, note, who and when. ['payments' => $order->payments] --}}
<ul class="order-ledger">
    @foreach ($payments->sortByDesc('id') as $payment)
        <li class="order-ledger__item">
            <div class="order-ledger__line">
                <span><strong>{{ __('orders.admin.ledger.' . $payment->type) }}</strong> · {{ __('orders.payment_methods.' . $payment->method) }}</span>
                <strong @class(['order-ledger__amount', 'order-ledger__amount--refund' => $payment->isRefund()])>{{ $payment->isRefund() ? '−' : '+' }} {{ Str::money($payment->amount) }}</strong>
            </div>
            @if ($payment->note)
                <div class="order-log__note">{{ $payment->note }}</div>
            @endif
            <div class="text-muted small">{{ collect([$payment->user?->displayName(), Str::dateTime($payment->created_at)])->filter()->implode(' · ') }}</div>
        </li>
    @endforeach
</ul>
