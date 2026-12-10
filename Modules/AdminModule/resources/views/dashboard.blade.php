@extends('layoutmodule::admin.main')

@section('title', __('messages.admins.dashboard'))

@section('content')
    <div class="card-body text-center py-5">
        @include('layoutmodule::partials.logo', ['height' => 'min(90px, 15vw)', 'horizontal' => true, 'class' => 'mb-4'])
        <h4>{{ __('messages.admins.dashboard_welcome') }}</h4>
    </div>
@endsection
