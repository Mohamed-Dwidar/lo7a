{{--
    The logo without the empty margins of its file (.brand-logo in custom.css). horizontal => true = logo-h.png (admin: login,
    sidebar, dashboard), else logo.png (student pages). height: any CSS length of the drawn part; class: extra classes.
    @include('layoutmodule::partials.logo', ['height' => '50px', 'horizontal' => true])
--}}
@php($logoFile = 'assets/images/' . (!empty($horizontal) ? 'logo-h.png' : 'logo.png'))
<span @class(['brand-logo', 'brand-logo--h' => !empty($horizontal), $class ?? '']) style="--logo-h: {{ $height }}"><img src="{{ asset($logoFile) }}?v={{ filemtime(public_path($logoFile)) }}" alt="{{ config('app.name') }}"></span>
