{{-- <head> of the student layouts (student.main / student.auth): Bootstrap from the template CSS + custom.css ("Student theme"); $dir from the layout --}}
<title>@yield('title') - {{ config('app.name') }}</title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('layoutmodule::partials.head-assets')
@stack('styles')
