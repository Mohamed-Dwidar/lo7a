{{--
    Student area layout (/account/*): top navbar, no sidebar ("Student theme" in custom.css, not the admin template shell).
    Pages fill: title, title_extra (optional, inside the h1 after the title text, e.g. a status badge; not in <title>),
    actions (buttons next to the title), content (put blocks in <div class="st-panel">); @push('styles') / @push('scripts').
    Navbar active state: "My orders" on account.orders.index / show, "New order" on account.orders.create.
    "My orders" / "New order" link to account.orders.index / account.orders.create once those routes exist (shown disabled until then).
    The account menu's "Referrals" item shows when account.referrals.index exists (ReferralModule).
--}}
@php
    $dir = in_array(app()->getLocale(), config('layoutmodule.rtl_locales', [])) ? 'rtl' : 'ltr';
    $authUser = Auth::user();
    $ordersRoute = Route::has('account.orders.index') ? route('account.orders.index') : null;
    $newOrderRoute = Route::has('account.orders.create') ? route('account.orders.create') : null;
    $referralsRoute = Route::has('account.referrals.index') ? route('account.referrals.index') : null;
    $accountActive = request()->routeIs('account.profile.*', 'account.address.*', 'account.password.*', 'account.referrals.*');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}">

<head>
    @include('layoutmodule::student.partials.head')
</head>

<body class="student-theme" data-pc-preset="preset-1" data-pc-direction="{{ $dir }}">
    <nav class="navbar navbar-expand-lg st-nav">
        <div class="container">
            <a class="navbar-brand st-nav__brand" href="{{ route('account.dashboard') }}">
                <span class="brand-logo" style="--logo-h: 64px"><img src="{{ asset('assets/images/logo.png') }}" alt="{{ config('app.name') }}"></span>
            </a>
            <button class="navbar-toggler st-nav__toggler" type="button" data-bs-toggle="collapse" data-bs-target="#st-nav-menu"
                aria-controls="st-nav-menu" aria-expanded="false" aria-label="{{ __('messages.student_ui.menu') }}">
                <i class="ti ti-menu-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="st-nav-menu">
                <ul class="navbar-nav me-auto st-nav__links">
                    <li class="nav-item">
                        @if ($ordersRoute)
                            <a @class(['nav-link', 'active' => request()->routeIs('account.orders.index', 'account.orders.show')]) href="{{ $ordersRoute }}"><i class="ti ti-files"></i> {{ __('messages.student_ui.my_orders') }}</a>
                        @else
                            <span class="nav-link disabled" aria-disabled="true"><i class="ti ti-files"></i> {{ __('messages.student_ui.my_orders') }} <span class="st-soon">{{ __('messages.student_ui.soon') }}</span></span>
                        @endif
                    </li>
                </ul>

                <div class="st-nav__end">
                    @if ($newOrderRoute)
                        <a href="{{ $newOrderRoute }}" @class(['btn btn-primary st-nav__new', 'active' => request()->routeIs('account.orders.create')])
                            @if (request()->routeIs('account.orders.create')) aria-current="page" @endif><i class="ti ti-plus"></i> {{ __('messages.student_ui.new_order') }}</a>
                    @else
                        <span class="btn btn-primary disabled" aria-disabled="true" title="{{ __('messages.student_ui.soon') }}"><i class="ti ti-plus"></i> {{ __('messages.student_ui.new_order') }}</span>
                    @endif

                    <div class="dropdown st-account">
                        <button @class(['btn btn-outline-dark dropdown-toggle st-account__toggle', 'active' => $accountActive]) type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ti ti-user"></i> <span class="st-account__name">{{ $authUser->displayName() }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-header">
                                <div class="fw-semibold text-dark text-truncate">{{ $authUser->displayName() }}</div>
                                <div class="small text-muted text-truncate" dir="ltr">{{ $authUser->email }}</div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a @class(['dropdown-item', 'active' => request()->routeIs('account.profile.*')]) href="{{ route('account.profile.show') }}"><i class="ti ti-id"></i> {{ __('messages.student_ui.profile') }}</a></li>
                            @if ($referralsRoute)
                                <li><a @class(['dropdown-item', 'active' => request()->routeIs('account.referrals.*')]) href="{{ $referralsRoute }}"><i class="ti ti-gift"></i> {{ __('messages.student_ui.referrals') }}</a></li>
                            @endif
                            <li><a @class(['dropdown-item', 'active' => request()->routeIs('account.password.*')]) href="{{ route('account.password.edit') }}"><i class="ti ti-lock"></i> {{ __('messages.student_ui.password') }}</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('account.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="ti ti-logout"></i> {{ __('messages.ui.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main class="st-main">
        <div class="container">
            <div class="st-page-header">
                <h1 class="st-page-title">@yield('title')@hasSection('title_extra') @yield('title_extra')@endif</h1>
                @hasSection('actions')
                    <div class="st-page-actions">@yield('actions')</div>
                @endif
            </div>

            @include('layoutmodule::flash')

            @yield('content')
        </div>
    </main>

    <footer class="st-footer">
        <div class="container">
            <span class="text-primary fw-semibold">{{ config('app.name') }}</span> &copy; {{ date('Y') }}. {{ __('messages.ui.all_rights') }}
        </div>
    </footer>

    @include('layoutmodule::student.partials.scripts')
</body>

</html>
