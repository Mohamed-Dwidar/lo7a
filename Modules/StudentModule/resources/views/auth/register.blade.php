@extends('layoutmodule::student.auth')

@section('title', __('auth.register_title'))
@section('subtitle', __('auth.register_subtitle'))
@section('auth-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('register.store') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('auth.attributes.name'), 'required' => true, 'attrs' => 'autofocus autocomplete=name maxlength=255'])
        @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('auth.attributes.phone'), 'required' => true,
            'hint' => __('account.phone_hint'), 'attrs' => 'dir=ltr autocomplete=tel inputmode=numeric placeholder=01xxxxxxxxx maxlength=13'])
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('auth.attributes.email'), 'required' => true, 'attrs' => 'dir=ltr autocomplete=email maxlength=255'])
        @include('studentmodule::partials.college', ['student' => null])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('auth.attributes.password'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password minlength=8'])
        @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('auth.attributes.password_confirmation'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
        @include('layoutmodule::partials.field', ['name' => 'referral_code', 'label' => __('auth.attributes.referral_code'), 'value' => $referralCode, 'hint' => __('auth.referral_hint'), 'attrs' => 'dir=ltr maxlength=20'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary btn-lg">{{ __('auth.register') }}</button>
        </div>
    </form>
@endsection

@section('below')
    {{ __('auth.have_account') }} <a href="{{ route('login') }}">{{ __('auth.login_title') }}</a>
@endsection
