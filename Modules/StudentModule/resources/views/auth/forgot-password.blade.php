@extends('layoutmodule::auth.main')

@section('title', __('studentmodule::auth.forgot_title'))
@section('subtitle', __('studentmodule::auth.forgot_subtitle'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="row">
        @csrf
        @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('studentmodule::auth.attributes.email'), 'required' => true, 'attrs' => 'dir=ltr autofocus autocomplete=email'])
        <div class="col-12 d-grid mt-2">
            <button type="submit" class="btn btn-primary">{{ __('studentmodule::auth.send_link') }}</button>
        </div>
    </form>
@endsection

@section('below')
    <a href="{{ route('login') }}">{{ __('studentmodule::auth.back_to_login') }}</a>
@endsection
