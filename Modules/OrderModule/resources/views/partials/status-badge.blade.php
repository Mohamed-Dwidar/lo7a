{{--
    An order status badge (student pages now, admin later): soft background of the status color, solid border, darker text,
    icon + label. @include('ordermodule::partials.status-badge', ['status' => $order->orderStatus])
--}}
<span class="order-status" style="--status-color: {{ $status->cssColor() }}">
    @if ($status->icon)<i class="ti ti-{{ $status->icon }}" aria-hidden="true"></i>@endif{{ $status->label() }}
</span>
