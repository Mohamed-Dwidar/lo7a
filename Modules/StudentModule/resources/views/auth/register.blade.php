@extends('layoutmodule::student.auth')

@section('title', __('messages.auth.register_title'))
@section('subtitle', __('messages.auth.register_subtitle'))
@section('auth-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('register.store') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.auth.attributes.name'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autofocus autocomplete=name maxlength=255'])
        @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('messages.auth.attributes.phone'), 'required' => true, 'wrapperClass' => 'col-md-6',
            'hint' => __('messages.account.phone_hint'), 'attrs' => 'dir=ltr autocomplete=tel inputmode=numeric placeholder=01xxxxxxxxx maxlength=13'])
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('messages.auth.attributes.email'), 'required' => true, 'attrs' => 'dir=ltr autocomplete=email maxlength=255'])
        @include('studentmodule::partials.college', ['student' => null])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('messages.auth.attributes.password'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password minlength=8'])
        @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('messages.auth.attributes.password_confirmation'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
        @include('layoutmodule::partials.field', ['name' => 'referral_code', 'label' => __('messages.auth.attributes.referral_code'), 'value' => $referralCode, 'hint' => __('messages.auth.referral_hint'), 'attrs' => 'dir=ltr maxlength=20'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary btn-lg">{{ __('messages.auth.register') }}</button>
        </div>
    </form>
@endsection

@section('below')
    {{ __('messages.auth.have_account') }} <a href="{{ route('login') }}">{{ __('messages.auth.login_title') }}</a>
@endsection
