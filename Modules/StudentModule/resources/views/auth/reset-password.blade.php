@extends('layoutmodule::auth.main')

@section('title', __('studentmodule::auth.reset_title'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="row">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('studentmodule::auth.attributes.email'), 'value' => $email, 'required' => true, 'attrs' => 'dir=ltr autocomplete=email'])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('studentmodule::auth.attributes.password'), 'required' => true, 'attrs' => 'autofocus autocomplete=new-password'])
        @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('studentmodule::auth.attributes.password_confirmation'), 'required' => true, 'attrs' => 'autocomplete=new-password'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary">{{ __('studentmodule::auth.reset') }}</button>
        </div>
    </form>
@endsection
