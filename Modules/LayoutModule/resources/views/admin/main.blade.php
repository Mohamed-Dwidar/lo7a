{{-- Admin layout: @extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main') --}}
@extends('layoutmodule::main')

@php($authUser = Auth::user())

@section('header')
    @include('layoutmodule::header', [
        'userName' => $authUser->displayName(),
        'userSubtitle' => $authUser->email,
        'logoutUrl' => route('admin.logout'),
        'accountUrl' => route('admin.account'),
    ])
@endsection

{{-- new-order alerts: the poll, the banner (the switches are on My account) and the badge of the Orders menu item --}}
@can('orders')
    @section('banner')
        @include('ordermodule::admin.orders.partials.alert-banner')
    @endsection
    @push('scripts')
        @include('ordermodule::admin.orders.partials.alert-script')
    @endpush
@endcan

@section('sidebar')
    @include('layoutmodule::sidebar', ['homeUrl' => route('admin.dashboard'), 'menu' => 'layoutmodule::admin.sidebar'])
@endsection
