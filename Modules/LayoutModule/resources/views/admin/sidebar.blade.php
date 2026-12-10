{{-- Admin menu. Each new screen: its item here behind @can('<permission>') (names from PermissionsSeeder). --}}
<li class="pc-item pc-caption">
    <label>{{ __('messages.ui.menu.main') }}</label>
    <i class="ph-duotone ph-gauge"></i>
</li>
@include('layoutmodule::partials.menu-item', ['route' => 'admin.dashboard', 'icon' => 'ph-gauge', 'label' => __('messages.ui.dashboard')])

@canany(['orders', 'students'])
    <li class="pc-item pc-caption">
        <label>{{ __('messages.ui.menu.orders') }}</label>
        <i class="ph-duotone ph-package"></i>
    </li>
    @can('orders')
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'icon' => 'ph-package', 'label' => __('messages.orders.admin.title')])
    @endcan
    @can('students')
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.students.index', 'active' => 'admin.students.*', 'icon' => 'ph-student', 'label' => __('messages.students.title')])
    @endcan
@endcanany

{{-- super-admin passes every @can (Gate::before), so @canany also shows the group to them --}}
@canany(['pricing', 'zones', 'pickup_points'])
    <li class="pc-item pc-caption">
        <label>{{ __('messages.ui.menu.pricing_settings') }}</label>
        <i class="ph-duotone ph-currency-circle-dollar"></i>
    </li>
    @can('pricing')
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.paper_types.index', 'active' => 'admin.paper_types.*', 'icon' => 'ph-stack', 'label' => __('messages.paper_types.title')])
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.paper_sizes.index', 'active' => 'admin.paper_sizes.*', 'icon' => 'ph-frame-corners', 'label' => __('messages.paper_sizes.title')])
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.paper_prices.edit', 'active' => 'admin.paper_prices.*', 'icon' => 'ph-grid-four', 'label' => __('messages.paper_prices.title')])
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.extras.index', 'active' => 'admin.extras.*', 'icon' => 'ph-plus-circle', 'label' => __('messages.extras.title')])
    @endcan
    @can('zones')
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.zones.index', 'active' => 'admin.zones.*', 'icon' => 'ph-map-trifold', 'label' => __('messages.zones.title')])
    @endcan
    @can('pickup_points')
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.pickup_points.index', 'active' => 'admin.pickup_points.*', 'icon' => 'ph-map-pin', 'label' => __('messages.pickup_points.title')])
    @endcan
    @role('super-admin')
        @include('layoutmodule::partials.menu-item', ['route' => 'admin.settings.edit', 'active' => 'admin.settings.*', 'icon' => 'ph-sliders-horizontal', 'label' => __('messages.settings.title')])
    @endrole
@endcanany

@can('coupons')
    <li class="pc-item pc-caption">
        <label>{{ __('messages.ui.menu.discounts') }}</label>
        <i class="ph-duotone ph-ticket"></i>
    </li>
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.coupons.index', 'active' => 'admin.coupons.*', 'icon' => 'ph-ticket', 'label' => __('messages.coupons.title')])
@endcan

@can('referrals')
    <li class="pc-item pc-caption">
        <label>{{ __('messages.ui.menu.referrals') }}</label>
        <i class="ph-duotone ph-gift"></i>
    </li>
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.referrals.index', 'active' => ['admin.referrals.index', 'admin.referrals.show', 'admin.referrals.payout.*'], 'icon' => 'ph-users-three', 'label' => __('messages.referrals.referrers_title')])
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.referrals.payouts.index', 'active' => 'admin.referrals.payouts.*', 'icon' => 'ph-hand-coins', 'label' => __('messages.referrals.payouts_title')])
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.referrals.settings.edit', 'active' => 'admin.referrals.settings.*', 'icon' => 'ph-sliders-horizontal', 'label' => __('messages.referrals.settings_title')])
@endcan

@role('super-admin')
    <li class="pc-item pc-caption">
        <label>{{ __('messages.ui.menu.system') }}</label>
        <i class="ph-duotone ph-gear-six"></i>
    </li>
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.admins.index', 'active' => 'admin.admins.*', 'icon' => 'ph-user-gear', 'label' => __('messages.admins.title')])
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'icon' => 'ph-shield-check', 'label' => __('messages.roles.title')])
    @include('layoutmodule::partials.menu-item', ['route' => 'admin.order_files.index', 'active' => 'admin.order_files.*', 'icon' => 'ph-hard-drives', 'label' => __('messages.order_files.title')])
@endrole
