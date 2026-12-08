@extends('layoutmodule::admin.main')

@section('title', __('messages.admins.dashboard'))

@section('content')
    <div class="card-body text-center py-5">
        <span class="brand-logo mb-3" style="--logo-h: 200px"><img src="{{ asset('assets/images/logo.png') }}" alt="{{ config('app.name') }}"></span>
        <h4>{{ __('messages.admins.dashboard_welcome') }}</h4>
    </div>
@endsection
