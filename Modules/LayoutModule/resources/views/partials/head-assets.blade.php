{{-- CSS of the template (public/assets/admin, from the DESIGN reference) + public/assets/css/custom.css; $dir comes from the layout --}}
<link rel="icon" href="{{ asset('assets/images/favicon.png') }}" type="image/png">
<link rel="stylesheet" href="{{ asset('assets/admin/fonts/phosphor/duotone/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/fonts/tabler-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/fonts/feather.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/fonts/fontawesome.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/fonts/material.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/style.css') }}" id="main-style-link">
<link rel="stylesheet" href="{{ asset('assets/admin/css/style-preset.css') }}">
@if (($dir ?? 'ltr') == 'rtl')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/custom_rtl.css') }}">
@endif
<link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}?v={{ filemtime(public_path('assets/css/custom.css')) }}">
