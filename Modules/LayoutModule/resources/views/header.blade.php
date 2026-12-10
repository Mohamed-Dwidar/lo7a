{{--
    Top bar (DESIGN template): @include('layoutmodule::header', ['userName' => ..., 'userSubtitle' => ..., 'logoutUrl' => ...,
    'accountUrl' => the "My account" link of the account menu (optional)])
--}}
<header class="pc-header">
    <div class="header-wrapper">
        <div class="me-auto pc-mob-drp">
            <ul class="list-unstyled">
                <li class="pc-h-item pc-sidebar-collapse">
                    <a href="#" class="pc-head-link ms-0" id="sidebar-hide"><i class="ti ti-menu-2"></i></a>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <a href="#" class="pc-head-link ms-0" id="mobile-collapse"><i class="ti ti-menu-2"></i></a>
                </li>
            </ul>
        </div>
        <div class="ms-auto">
            <ul class="list-unstyled">
                <li class="dropdown pc-h-item d-none d-md-inline-flex">
                    <b>{{ __('ui.welcome', ['name' => $userName]) }}</b>
                </li>
                <li class="dropdown pc-h-item header-user-profile">
                    <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#"
                        role="button" aria-haspopup="false" data-bs-auto-close="outside" aria-expanded="false">
                        <img src="{{ asset('assets/admin/images/user/avatar-2.jpg') }}" alt="" class="user-avtar">
                    </a>
                    <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                        <div class="dropdown-header d-flex align-items-center justify-content-between">
                            <h5 class="m-0">{{ __('ui.profile') }}</h5>
                        </div>
                        <div class="dropdown-body">
                            <div class="profile-notification-scroll position-relative" style="max-height: calc(100vh - 225px)">
                                <ul class="list-group list-group-flush w-100">
                                    <li class="list-group-item">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <img src="{{ asset('assets/admin/images/user/avatar-2.jpg') }}" alt="" class="wid-50 rounded-circle">
                                            </div>
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="mb-0">{{ $userName }}</h5>
                                                <span class="text-muted">{{ $userSubtitle }}</span>
                                            </div>
                                        </div>
                                    </li>
                                    @if ($accountUrl ?? null)
                                        <li class="list-group-item">
                                            <a href="{{ $accountUrl }}" class="dropdown-item">
                                                <span class="d-flex align-items-center">
                                                    <i class="ph-duotone ph-user-circle"></i>
                                                    <span>{{ __('ui.my_account') }}</span>
                                                </span>
                                            </a>
                                        </li>
                                    @endif
                                    <li class="list-group-item">
                                        <form method="POST" action="{{ $logoutUrl }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <span class="d-flex align-items-center">
                                                    <i class="ph-duotone ph-power"></i>
                                                    <span>{{ __('ui.logout') }}</span>
                                                </span>
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
