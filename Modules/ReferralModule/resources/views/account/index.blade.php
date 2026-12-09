@extends('layoutmodule::student.main')

{{-- The student's referrals: code + link (copy / WhatsApp), how it works (from the settings), referred students, rewards, payouts, balance. --}}
@section('title', __('messages.referrals.my_title'))

@section('content')
    @php
        $link = route('register', ['ref' => $student->referral_code]);
        $whatsapp = 'https://wa.me/?text=' . rawurlencode(__('messages.referrals.share_text', ['code' => $student->referral_code, 'link' => $link]));
        // a percent | fixed value as "10%" or "50.00 EGP"
        $rate = fn ($type, $value) => $type === 'fixed' ? Str::money($value) : rtrim(rtrim(number_format((float) $value, 2), '0'), '.') . '%';
        $steps = [__('messages.referrals.how.share')];
        if ($settings['referee_discount_value'] > 0) {
            $amount = $rate($settings['referee_discount_type'], $settings['referee_discount_value']);
            $steps[] = $settings['referee_discount_type'] === 'percent' && $settings['referee_discount_max'] !== null
                ? __('messages.referrals.how.referee_capped', ['amount' => $amount, 'max' => Str::money($settings['referee_discount_max'])])
                : __('messages.referrals.how.referee', ['amount' => $amount]);
        }
        if ($settings['referrer_reward_value'] > 0) {
            $key = 'referrer' . ($settings['referrer_reward_type'] === 'fixed' ? '_fixed' : '')
                . ($settings['referrer_min_order_amount'] !== null && $settings['referrer_min_order_amount'] > 0 ? '_min' : '');
            $steps[] = __('messages.referrals.how.' . $key, ['amount' => $rate($settings['referrer_reward_type'], $settings['referrer_reward_value']),
                'min' => Str::money($settings['referrer_min_order_amount'])]);
        }
        $steps[] = __('messages.referrals.how.payout');
        if ($settings['balance_usable_on_orders']) {
            $steps[] = __('messages.referrals.how.balance_on_orders');
        }
    @endphp

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="st-panel h-100">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-gift"></i> {{ __('messages.account.referral_title') }}</h2>
                </div>
                <div class="st-panel__body">
                    <div class="text-muted small">{{ __('messages.account.referral_code') }}</div>
                    <div class="st-code mb-3" dir="ltr">{{ $student->referral_code }}</div>
                    <label class="form-label small text-muted mb-1" for="referral-link">{{ __('messages.account.referral_link') }}</label>
                    <div class="input-group mb-2">
                        <input type="text" id="referral-link" class="form-control" dir="ltr" readonly value="{{ $link }}" onclick="this.select()">
                        <button type="button" class="btn btn-dark" data-copy="#referral-link"><i class="ti ti-copy"></i> {{ __('messages.account.copy') }}</button>
                    </div>
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-outline-dark"><i class="ti ti-brand-whatsapp"></i> {{ __('messages.referrals.share_whatsapp') }}</a>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="st-panel h-100">
                <div class="st-panel__body d-flex align-items-center gap-3">
                    <i class="ti ti-wallet st-stat__icon"></i>
                    <div>
                        <div class="text-muted small">{{ __('messages.account.balance') }}</div>
                        <div class="st-stat__value">{{ Str::money($student->balance) }}</div>
                        <div class="text-muted small">{{ __('messages.referrals.balance_help') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="st-panel">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-info-circle"></i> {{ __('messages.referrals.how_title') }}</h2>
                </div>
                <div class="st-panel__body">
                    @unless ($settings['enabled'])
                        <div class="alert alert-warning">{{ __('messages.referrals.paused') }}</div>
                    @endunless
                    <ol class="mb-0 ps-3">
                        @foreach ($steps as $step)
                            <li class="mb-1">{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="st-panel">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-users"></i> {{ __('messages.referrals.referred_title') }}</h2>
                </div>
                <div class="st-panel__body">
                    @include('referralmodule::partials.referred-table', ['referred' => $referred])
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="st-panel">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-coin"></i> {{ __('messages.referrals.rewards_title') }}</h2>
                </div>
                <div class="st-panel__body">
                    @include('referralmodule::partials.rewards-table', ['rewards' => $rewards])
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="st-panel">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-cash"></i> {{ __('messages.referrals.payouts_title') }}</h2>
                </div>
                <div class="st-panel__body">
                    @include('referralmodule::partials.payouts-table', ['payouts' => $payouts])
                </div>
            </div>
        </div>
    </div>
@endsection
