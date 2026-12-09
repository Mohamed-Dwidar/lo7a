@extends('layoutmodule::student.main')

@section('title', __('messages.account.profile_title'))

@section('content')
    @php($referralLink = route('register', ['ref' => $student->referral_code]))
    {{-- desktop: details | invite friends (same height), then address | balance; phones keep details, address, invite, balance --}}
    <div class="row g-3">
        <div class="col-12 col-lg-7 order-1">
            <div class="st-panel h-100">
                <div class="st-panel__header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="st-panel__title"><i class="ti ti-id"></i> {{ __('messages.account.details') }}</h2>
                    <a href="{{ route('account.profile.edit') }}" class="btn btn-outline-dark"><i class="ti ti-pencil"></i> {{ __('messages.account.edit_profile') }}</a>
                </div>
                <div class="st-panel__body">
                    <dl class="st-details">
                        <dt>{{ __('messages.auth.attributes.name') }}</dt>
                        <dd>{{ $student->name }}</dd>
                        <dt>{{ __('messages.auth.attributes.phone') }}</dt>
                        <dd dir="ltr">{{ $student->phone ?: '—' }}</dd>
                        <dt>{{ __('messages.auth.attributes.email') }}</dt>
                        <dd dir="ltr" class="text-break">{{ $student->user->email }}</dd>
                        <dt>{{ __('messages.auth.attributes.pickup_point_id') }}</dt>
                        <dd>
                            @if ($student->pickupPoint)
                                {{ $student->pickupPoint->name }} <span class="text-muted">· {{ $student->pickupPoint->address }}</span>
                            @else
                                <span class="text-muted">{{ __('messages.account.not_set') }}</span>
                            @endif
                        </dd>
                    </dl>
                </div>
        </div>
        </div>

        <div class="col-12 col-lg-5 order-3 order-lg-2">
            <div class="st-panel h-100">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-gift"></i> {{ __('messages.account.referral_title') }}</h2>
                </div>
                <div class="st-panel__body">
                    <p class="text-muted small mb-2">{{ __('messages.account.referral_help') }}</p>
                    <div class="text-muted small">{{ __('messages.account.referral_code') }}</div>
                    <div class="st-code mb-3" dir="ltr">{{ $student->referral_code }}</div>
                    <label class="form-label small text-muted mb-1" for="referral-link">{{ __('messages.account.referral_link') }}</label>
                    <div class="input-group">
                        <input type="text" id="referral-link" class="form-control" dir="ltr" readonly value="{{ $referralLink }}" onclick="this.select()">
                        <button type="button" class="btn btn-dark" data-copy="#referral-link"><i class="ti ti-copy"></i> {{ __('messages.account.copy') }}</button>
                    </div>
                    @if (Route::has('account.referrals.index'))
                        <a href="{{ route('account.referrals.index') }}" class="btn btn-outline-dark mt-2"><i class="ti ti-gift"></i> {{ __('messages.referrals.my_title') }}</a>
                    @endif
                </div>
        </div>
        </div>

        <div class="col-12 col-lg-7 order-2 order-lg-3">
            {{-- the default delivery address (edited on account.address.edit) --}}
            <div class="st-panel">
                <div class="st-panel__header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="st-panel__title"><i class="ti ti-map-pin"></i> {{ __('messages.account.default_address') }}</h2>
                    @if ($address)
                        <a href="{{ route('account.address.edit') }}" class="btn btn-outline-dark"><i class="ti ti-pencil"></i> {{ __('messages.account.edit_address') }}</a>
                    @endif
                </div>
                <div class="st-panel__body">
                    @if ($address)
                        {{-- one block like a written address: street, building / floor / apartment, then the zone, then the landmark --}}
                        @php($line = collect([
                            $address->street,
                            filled($address->building) ? __('messages.account.address_line.building', ['value' => $address->building]) : null,
                            filled($address->floor) ? __('messages.account.address_line.floor', ['value' => $address->floor]) : null,
                            filled($address->apartment) ? __('messages.account.address_line.apartment', ['value' => $address->apartment]) : null,
                        ])->filter()->implode(__('messages.account.address_line.separator')))
                        <address class="st-address mb-0">
                            @if (filled($address->label))
                                <span class="st-address__label">{{ $address->label }}</span>
                            @endif
                            <div class="st-address__line text-break">{{ $line }}</div>
                            @if ($address->zone)
                                <div class="st-address__area">{{ $address->zone->name }}</div>
                            @endif
                            @if (filled($address->landmark))
                                <div class="st-address__landmark text-break"><i class="ti ti-flag"></i> {{ $address->landmark }}</div>
                            @endif
                        </address>
                    @else
                        <p class="text-muted mb-3">{{ __('messages.account.no_address') }}</p>
                        <a href="{{ route('account.address.edit') }}" class="btn btn-dark"><i class="ti ti-plus"></i> {{ __('messages.account.add_address') }}</a>
                    @endif
                </div>
        </div>
        </div>

        <div class="col-12 col-lg-5 order-4">
            <div class="st-panel">
                <div class="st-panel__body d-flex align-items-center gap-3">
                    <i class="ti ti-wallet st-stat__icon"></i>
                    <div>
                        <div class="text-muted small">{{ __('messages.account.balance') }}</div>
                        <div class="st-stat__value">{{ number_format((float) $student->balance, 2) }} <span class="fs-6 fw-normal">{{ __('messages.account.currency') }}</span></div>
                    </div>
                </div>
        </div>
        </div>
    </div>
@endsection
