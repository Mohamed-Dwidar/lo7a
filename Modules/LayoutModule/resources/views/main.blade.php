{{--
    Shell of the logged in areas (DESIGN template "Light Able"; direction from the locale, see config rtl_locales). admin/main and account/main extend it and fill:
    sidebar, header. Pages fill: title, title_extra (optional, inside the h2 after the title, e.g. a status badge; not in <title>), actions (buttons next to the title), content, banner (optional, above the title); @push('styles') / @push('scripts').
--}}
@php($dir = in_array(app()->getLocale(), config('layoutmodule.rtl_locales', [])) ? 'rtl' : 'ltr')
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}">

<head>
    <title>@yield('title') - {{ config('app.name') }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layoutmodule::partials.head-assets')
    @stack('styles')
</head>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="light" data-pc-sidebar-caption="true" data-pc-direction="{{ $dir }}"
    data-pc-theme="light">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>

    @yield('sidebar')

    @yield('header')

    <section class="pc-container">
        <div class="pc-content">
            @yield('banner')
            <div class="page-header">
                <div class="page-block">
                    <div class="row g-2 align-items-center">
                        <div class="col">
                            <div class="page-header-title">
                                <h2 class="mb-0">@yield('title')@hasSection('title_extra') @yield('title_extra')@endif</h2>
                            </div>
                        </div>
                        @hasSection('actions')
                            <div class="col-auto page-actions">
                                @yield('actions')
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @include('layoutmodule::flash')

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('layoutmodule::footer')

    {{-- the popup of a[data-modal] links (custom.js appModal), its content renders with layoutmodule::modal --}}
    <div class="modal fade" id="app-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down app-modal__dialog">
            <div class="modal-content app-modal__body"></div>
        </div>
    </div>
    <template id="field-error-template">
        <div class="{{ config('layoutmodule.form.error') }}" data-ajax-error></div>
    </template>

    @include('layoutmodule::partials.body-scripts')
    @stack('scripts')
</body>

</html>
