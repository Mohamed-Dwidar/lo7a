{{-- A short list of orders, each row a link to its order: ['key' => late | next12h | review | latest, 'orders' => rows of adminListQuery(), 'count' => all of them, or null, 'url' => the orders list with the same orders] --}}
<section class="card">
    <div class="order-section__head">
        <h5 class="order-section__title">{{ __('dashboard.lists.' . $key) }}
            @if ($count)<span @class(['badge rounded-pill ms-1', 'bg-danger' => $key === 'late', 'bg-secondary' => $key !== 'late'])>{{ $count }}</span>@endif</h5>
        <a href="{{ $url }}" class="btn btn-sm btn-light-secondary">{{ __('dashboard.view_all') }}</a>
    </div>
    @forelse ($orders as $order)
        <a href="{{ route('admin.orders.show', $order->id) }}" class="dash-order">
            <span class="dash-order__main">
                <strong dir="ltr">{{ $order->code }}</strong>
                @if ($order->needs_page_review)<i class="ti ti-flag-3 order-review-flag" role="img" title="{{ __('orders.admin.needs_review') }}" aria-label="{{ __('orders.admin.needs_review') }}"></i>@endif
                <span class="dash-order__student">{{ $order->student_name }}</span>
            </span>
            <span class="dash-order__status">@include('ordermodule::partials.status-badge', ['status' => $order->orderStatus])</span>
            <span class="dash-order__when">@include('ordermodule::admin.orders.partials.delivery-time', ['order' => $order])</span>
            <span class="dash-order__total">{{ Str::money($order->total) }}</span>
        </a>
    @empty
        <p class="text-muted text-center py-4 mb-0">{{ __('dashboard.empty.' . $key) }}</p>
    @endforelse
    @if ($count !== null && $count > $orders->count())
        <p class="dash-more">{{ __('dashboard.more', ['count' => $count - $orders->count()]) }}</p>
    @endif
</section>
