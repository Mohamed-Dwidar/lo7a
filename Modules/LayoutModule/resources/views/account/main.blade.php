{{-- Student area layout (/account) --}}
@extends('layoutmodule::main')

@php($authUser = Auth::user())

@section('header')
    @include('layoutmodule::header', [
        'userName' => $authUser->displayName(),
        'userSubtitle' => $authUser->email,
        'logoutUrl' => route('account.logout'),
    ])
@endsection

@section('sidebar')
    @include('layoutmodule::sidebar', ['homeUrl' => route('account.dashboard'), 'menu' => 'layoutmodule::account.sidebar'])
@endsection
