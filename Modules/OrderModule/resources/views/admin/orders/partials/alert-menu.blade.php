{{-- The new-order alert switches in the header's account menu (admins with can:orders) --}}
@foreach (['sound' => 'ph-speaker-high', 'desktop' => 'ph-bell-ringing'] as $alert => $icon)
    <li class="list-group-item">
        @include('ordermodule::admin.orders.partials.alert-switch', ['alert' => $alert, 'icon' => $icon, 'place' => 'menu'])
    </li>
@endforeach
