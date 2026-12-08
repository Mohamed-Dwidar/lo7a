{{--
    Student guest pages (login / register / forgot / reset password), same look as student.main ("Student theme").
    Sections: title, subtitle, content (the form), below (links under the form), auth-size (sm default | lg for wide forms).
--}}
@php($dir = in_array(app()->getLocale(), config('layoutmodule.rtl_locales', [])) ? 'rtl' : 'ltr')
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}">

<head>
    @include('layoutmodule::student.partials.head')
</head>

<body class="student-theme" data-pc-preset="preset-1" data-pc-direction="{{ $dir }}">
    <main class="st-auth">
        <div class="st-auth__box st-auth__box--@yield('auth-size', 'sm')">
            <div class="text-center mb-3">
                <a href="{{ route('login') }}" class="d-inline-block">
                    <span class="brand-logo" style="--logo-h: 96px"><img src="{{ asset('assets/images/logo.png') }}" alt="{{ config('app.name') }}"></span>
                </a>
            </div>

            <div class="st-panel">
                <div class="st-panel__body">
                    <h1 class="st-auth__title">@yield('title')</h1>
                    @hasSection('subtitle')
                        <p class="text-muted mb-4">@yield('subtitle')</p>
                    @endif

                    @if ($message = Session::get('success'))
                        <div class="alert alert-success mb-3" role="alert">{{ $message }}</div>
                    @endif

                    @yield('content')
                </div>
            </div>

            @hasSection('below')
                <div class="text-center mt-3 st-auth__below">@yield('below')</div>
            @endif
        </div>
    </main>

    @include('layoutmodule::student.partials.scripts')
</body>

</html>
