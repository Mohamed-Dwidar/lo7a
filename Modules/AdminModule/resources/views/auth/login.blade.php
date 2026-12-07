@extends('layoutmodule::auth.main')

@section('title', __('adminmodule::admins.login_title'))

@section('content')
    @if ($errors->any())
        <div class="alert alert-warning mb-3" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('admin.login.store') }}" id="form-login">
        @csrf
        <div class="mb-3">
            <input type="email" class="form-control" name="email" id="email" value="{{ old('email') }}" dir="ltr"
                placeholder="{{ __('adminmodule::admins.attributes.email') }}" required autofocus autocomplete="email">
        </div>
        <div class="mb-3">
            <input type="password" class="form-control" id="password" name="password"
                placeholder="{{ __('adminmodule::admins.attributes.password') }}" required autocomplete="current-password">
        </div>
        <div class="d-flex mt-1 justify-content-between align-items-center">
            <div class="form-check">
                <input class="form-check-input input-primary" type="checkbox" name="remember" value="1" id="remember">
                <label class="form-check-label text-muted" for="remember">{{ __('usermodule::auth.remember') }}</label>
            </div>
        </div>
        <div class="d-grid mt-4"><button type="submit" class="btn btn-primary">{{ __('usermodule::auth.login') }}</button></div>
    </form>
@endsection
