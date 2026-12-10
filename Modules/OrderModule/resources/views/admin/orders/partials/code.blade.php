{{-- The code cell of the admin list: the link to the order + a flag while its page count needs a check. --}}
<a href="{{ route('admin.orders.show', $order->id) }}" class="fw-semibold" dir="ltr">{{ $order->code }}</a>
@if ($order->needs_page_review)
    <i class="ti ti-flag-3 order-review-flag" role="img" title="{{ __('messages.orders.admin.needs_review') }}" aria-label="{{ __('messages.orders.admin.needs_review') }}"></i>
@endif
