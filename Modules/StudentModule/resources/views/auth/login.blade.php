@extends('layoutmodule::auth.main')

@section('title', __('studentmodule::auth.login_title'))
@section('subtitle', __('studentmodule::auth.login_subtitle'))

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('studentmodule::auth.attributes.email'), 'required' => true, 'attrs' => 'dir=ltr autofocus autocomplete=email'])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('studentmodule::auth.attributes.password'), 'required' => true, 'attrs' => 'autocomplete=current-password'])
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div class="form-check">
                <input class="form-check-input input-primary" type="checkbox" name="remember" value="1" id="remember">
                <label class="form-check-label text-muted" for="remember">{{ __('studentmodule::auth.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="f-w-400">{{ __('studentmodule::auth.forgot') }}</a>
        </div>
        <div class="col-12 d-grid mt-4">
            <button type="submit" class="btn btn-primary">{{ __('studentmodule::auth.login') }}</button>
        </div>
    </form>
@endsection

@section('below')
    {{ __('studentmodule::auth.no_account') }} <a href="{{ route('register') }}">{{ __('studentmodule::auth.register_title') }}</a>
@endsection
