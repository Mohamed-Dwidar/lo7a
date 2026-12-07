{{--
    Sidebar shell: @include('layoutmodule::sidebar', ['homeUrl' => ..., 'menu' => 'layoutmodule::admin.sidebar'])
    $menu = the view of the <li> items.
--}}
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header d-flex">
            <a href="{{ $homeUrl }}" class="b-brand text-primary d-inline-block">
                <span class="brand-logo" style="--logo-h: 80px"><img src="{{ asset('assets/images/logo.png') }}" alt="{{ config('app.name') }}" class="logo"></span>
            </a>
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar">
                @include($menu)
            </ul>
        </div>
    </div>
</nav>
