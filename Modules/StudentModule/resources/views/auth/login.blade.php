@extends('layoutmodule::student.auth')

@section('title', __('messages.auth.login_title'))
@section('subtitle', __('messages.auth.login_subtitle'))

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('messages.auth.attributes.phone'), 'required' => true,
            'attrs' => 'dir=ltr autofocus autocomplete=tel inputmode=tel maxlength=30 placeholder=01012345678'])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('messages.auth.attributes.password'), 'required' => true, 'attrs' => 'autocomplete=current-password'])
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div class="form-check">
                <input class="form-check-input input-primary" type="checkbox" name="remember" value="1" id="remember">
                <label class="form-check-label text-muted" for="remember">{{ __('messages.auth.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="f-w-400">{{ __('messages.auth.forgot') }}</a>
        </div>
        <div class="col-12 d-grid mt-4">
            <button type="submit" class="btn btn-primary">{{ __('messages.auth.login') }}</button>
        </div>
    </form>
@endsection

@section('below')
    {{ __('messages.auth.no_account') }} <a href="{{ route('register') }}">{{ __('messages.auth.register_title') }}</a>
@endsection
