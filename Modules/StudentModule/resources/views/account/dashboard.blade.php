@extends('layoutmodule::account.main')

@section('title', __('studentmodule::account.dashboard'))

@section('content')
    <div class="card-body">
        <h4 class="mb-2">{{ __('studentmodule::account.welcome', ['name' => $student->name]) }}</h4>
        <p class="text-muted">{{ __('studentmodule::account.placeholder') }}</p>

        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted mb-1">{{ __('studentmodule::account.referral_code') }}</div>
                    <h4 class="mb-2" dir="ltr">{{ $student->referral_code }}</h4>
                    <div class="text-muted small mb-1">{{ __('studentmodule::account.referral_link') }}</div>
                    <input type="text" class="form-control" dir="ltr" readonly value="{{ route('register', ['ref' => $student->referral_code]) }}" onclick="this.select()">
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted mb-1">{{ __('studentmodule::account.balance') }}</div>
                    <h4 class="mb-0">{{ number_format((float) $student->balance, 2) }} {{ __('studentmodule::account.currency') }}</h4>
                </div>
            </div>
        </div>
    </div>
@endsection
