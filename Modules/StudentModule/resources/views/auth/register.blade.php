@extends('layoutmodule::auth.main')

@section('title', __('studentmodule::auth.register_title'))
@section('subtitle', __('studentmodule::auth.register_subtitle'))

@section('content')
    <form method="POST" action="{{ route('register.store') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('studentmodule::auth.attributes.name'), 'required' => true, 'attrs' => 'autofocus autocomplete=name'])
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('studentmodule::auth.attributes.email'), 'required' => true, 'attrs' => 'dir=ltr autocomplete=email'])
        @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('studentmodule::auth.attributes.phone'), 'required' => true, 'attrs' => 'dir=ltr autocomplete=tel'])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('studentmodule::auth.attributes.password'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
        @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('studentmodule::auth.attributes.password_confirmation'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
        @include('layoutmodule::partials.field', ['name' => 'referral_code', 'label' => __('studentmodule::auth.attributes.referral_code'), 'value' => $referralCode, 'hint' => __('studentmodule::auth.referral_hint'), 'attrs' => 'dir=ltr'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary">{{ __('studentmodule::auth.register') }}</button>
        </div>
    </form>
@endsection

@section('below')
    {{ __('studentmodule::auth.have_account') }} <a href="{{ route('login') }}">{{ __('studentmodule::auth.login_title') }}</a>
@endsection
