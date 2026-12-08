{{-- Admin menu. Each new screen: its item here behind @can('<permission>') (names from PermissionsSeeder). --}}
<li class="pc-item pc-caption">
    <label>{{ __('messages.ui.menu.main') }}</label>
    <i class="ph-duotone ph-gauge"></i>
</li>
@include('layoutmodule::partials.menu-item', ['route' => 'admin.dashboard', 'icon' => 'ph-gauge', 'label' => __('messages.ui.dashboard')])

@role('super-admin')
    <li class="pc-item pc-caption">
        <label>{{ __('messages.ui.menu.system') }}</label>
        <i class="ph-duotone ph-gear-six"></i>
    </li>
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.admins.index', 'active' => 'admin.admins.*', 'icon' => 'ph-user-gear', 'label' => __('messages.admins.title')])
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'icon' => 'ph-shield-check', 'label' => __('messages.roles.title')])
@endrole
