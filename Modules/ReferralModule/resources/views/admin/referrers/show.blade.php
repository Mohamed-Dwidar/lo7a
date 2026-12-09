@extends('layoutmodule::admin.main')

{{-- One referrer: totals, the students he referred, his rewards and payouts; "Pay out" opens the popup. --}}
@section('title', __('messages.referrals.referrer_title', ['name' => $student->name]))

@section('actions')
    <a href="{{ route('admin.referrals.index') }}" class="btn btn-light-secondary"><i class="ti ti-arrow-left"></i> {{ __('messages.referrals.referrers_title') }}</a>
    @if ((float) $student->balance > 0)
        <a href="{{ route('admin.referrals.payout.create', $student->id) }}" data-modal class="btn btn-primary"><i class="ti ti-cash"></i> {{ __('messages.referrals.pay_out') }}</a>
    @endif
@endsection

@section('content')
    <div class="card-body">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('messages.referrals.attributes.phone') }}</div>
                <div class="fw-semibold" dir="ltr">{{ $student->phone ?: '—' }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('messages.referrals.attributes.code') }}</div>
                <div class="fw-semibold" dir="ltr">{{ $student->referral_code }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('messages.referrals.attributes.referrals_count') }}</div>
                <div class="fw-semibold">{{ $referred->count() }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('messages.referrals.attributes.balance') }}</div>
                <div class="fw-semibold text-primary">{{ Str::money($student->balance) }}</div>
            </div>
        </div>
        @if ($student->trashed())
            <div class="alert alert-warning mt-3 mb-0">{{ __('messages.referrals.deleted_student') }}</div>
        @endif
    </div>

    <div class="card-body border-top">
        <h5 class="mb-3">{{ __('messages.referrals.referred_title') }}</h5>
        @include('referralmodule::partials.referred-table', ['referred' => $referred])
    </div>

    <div class="card-body border-top">
        <h5 class="mb-3">{{ __('messages.referrals.rewards_title') }}</h5>
        @include('referralmodule::partials.rewards-table', ['rewards' => $rewards, 'admin' => true])
    </div>

    <div class="card-body border-top">
        <h5 class="mb-3">{{ __('messages.referrals.payouts_title') }}</h5>
        @include('referralmodule::partials.payouts-table', ['payouts' => $payouts, 'admin' => true])
    </div>
@endsection
