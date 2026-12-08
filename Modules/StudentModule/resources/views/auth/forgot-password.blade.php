@extends('layoutmodule::student.auth')

@section('title', __('messages.auth.forgot_title'))
@section('subtitle', __('messages.auth.forgot_subtitle'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('messages.auth.attributes.email'), 'required' => true, 'attrs' => 'dir=ltr autofocus autocomplete=email'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary">{{ __('messages.auth.send_link') }}</button>
        </div>
    </form>
@endsection

@section('below')
    <a href="{{ route('login') }}">{{ __('messages.auth.back_to_login') }}</a>
@endsection
