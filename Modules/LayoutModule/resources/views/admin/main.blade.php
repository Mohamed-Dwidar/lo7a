{{-- Admin layout: @extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main') --}}
@extends('layoutmodule::main')

@php($authUser = Auth::user())

@section('header')
    @include('layoutmodule::header', [
        'userName' => $authUser->displayName(),
        'userSubtitle' => $authUser->email,
        'logoutUrl' => route('admin.logout'),
    ])
@endsection

@section('sidebar')
    @include('layoutmodule::sidebar', ['homeUrl' => route('admin.dashboard'), 'menu' => 'layoutmodule::admin.sidebar'])
@endsection
