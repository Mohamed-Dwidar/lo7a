@extends('layoutmodule::student.auth')

@section('title', __('messages.auth.reset_title'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="row">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('messages.auth.attributes.email'), 'value' => $email, 'required' => true, 'attrs' => 'dir=ltr autocomplete=email'])
        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('messages.auth.attributes.password'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autofocus autocomplete=new-password'])
        @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('messages.auth.attributes.password_confirmation'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary">{{ __('messages.auth.reset') }}</button>
        </div>
    </form>
@endsection
