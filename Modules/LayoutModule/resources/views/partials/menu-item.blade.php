{{-- One sidebar link: ['route' => 'admin.admins.index', 'icon' => 'ph-users', 'label' => '...', 'active' => 'admin.admins.*'] --}}
<li @class(['pc-item', 'active' => request()->routeIs($active ?? $route)])>
    <a href="{{ route($route) }}" class="pc-link">
        <span class="pc-micon"><i class="ph-duotone {{ $icon }}"></i></span>
        <span class="pc-mtext">{{ $label }}</span>
    </a>
</li>
