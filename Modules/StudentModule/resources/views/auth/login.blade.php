@extends('layoutmodule::student.auth')

@section('title', __('auth.login_title'))
@section('subtitle', __('auth.login_subtitle'))

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('auth.attributes.phone'), 'required' => true,
            'attrs' => 'dir=ltr autofocus autocomplete=tel inputmode=tel maxlength=30 placeholder=01012345678'])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('auth.attributes.password'), 'required' => true, 'attrs' => 'autocomplete=current-password'])
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div class="form-check">
                <input class="form-check-input input-primary" type="checkbox" name="remember" value="1" id="remember">
                <label class="form-check-label text-muted" for="remember">{{ __('auth.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="f-w-400">{{ __('auth.forgot') }}</a>
        </div>
        <div class="col-12 d-grid mt-4">
            <button type="submit" class="btn btn-primary">{{ __('auth.login') }}</button>
        </div>
    </form>
@endsection

@section('below')
    {{ __('auth.no_account') }} <a href="{{ route('register') }}">{{ __('auth.register_title') }}</a>
@endsection
