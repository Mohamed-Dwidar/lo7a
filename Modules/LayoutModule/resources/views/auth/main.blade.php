{{--
    Guest pages (login / register / password): the DESIGN template's auth page.
    Sections: title, subtitle, content (the form), below (links under the form).
--}}
@php($dir = in_array(app()->getLocale(), config('layoutmodule.rtl_locales', [])) ? 'rtl' : 'ltr')
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}">

<head>
    <title>@yield('title') - {{ config('app.name') }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,user-scalable=0,minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layoutmodule::partials.head-assets')
</head>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="light" data-pc-sidebar-caption="true" data-pc-direction="{{ $dir }}"
    data-pc-theme="light">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>

    <div class="auth-main v1">
        <div class="auth-wrapper">
            <div class="auth-form">
                <div class="card my-5">
                    <div class="card-body">
                        <div class="text-center">
                            <span class="brand-logo mb-3" style="--logo-h: 130px"><img src="{{ asset('assets/images/logo.png') }}" alt="{{ config('app.name') }}"></span>
                            <h4 class="f-w-500 mb-1">@yield('title')</h4>
                            @hasSection('subtitle')
                                <p class="mb-3 text-muted">@yield('subtitle')</p>
                            @endif
                        </div>

                        @if ($message = Session::get('success'))
                            <div class="alert alert-success mb-3" role="alert">{{ $message }}</div>
                        @endif

                        @yield('content')

                        @hasSection('below')
                            <div class="text-center mt-4">@yield('below')</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/admin/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/plugins/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/script.js') }}"></script>
</body>

</html>
