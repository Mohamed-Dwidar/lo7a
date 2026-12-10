{{-- Where an order goes, one line: "Pick up at X" or "street · zone". @include('ordermodule::account.partials.destination', ['order' => $order]) --}}
@if ($order->destination_type === 'pickup_point')
    <i class="ti ti-building"></i> {{ __('messages.orders.show.pickup_at', ['name' => $order->pickup_point_name]) }}
@else
    <i class="ti ti-map-pin"></i> @if ($order->street){{ $order->street }} · @endif{{ $order->zone_name }}
@endif
