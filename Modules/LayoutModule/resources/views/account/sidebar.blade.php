{{-- Student menu --}}
<li class="pc-item pc-caption">
    <label>{{ __('layoutmodule::ui.menu.main') }}</label>
    <i class="ph-duotone ph-gauge"></i>
</li>
@include('layoutmodule::partials.menu-item', ['route' => 'account.dashboard', 'icon' => 'ph-house', 'label' => __('studentmodule::account.dashboard')])
