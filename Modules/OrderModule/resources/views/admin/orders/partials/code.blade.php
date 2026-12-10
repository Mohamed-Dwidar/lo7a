{{-- The code cell of the admin list: the link to the order (the whole row opens it, data-row-link) + a flag while its page count needs a check, over when it was placed. --}}
<a href="{{ route('admin.orders.show', $order->id) }}" class="fw-semibold" dir="ltr" data-row-link>{{ $order->code }}</a>
@if ($order->needs_page_review)
    <i class="ti ti-flag-3 order-review-flag" role="img" title="{{ __('messages.orders.admin.needs_review') }}" aria-label="{{ __('messages.orders.admin.needs_review') }}"></i>
@endif
<div class="small text-muted">@include('ordermodule::admin.orders.partials.when', ['at' => $order->created_at])</div>
