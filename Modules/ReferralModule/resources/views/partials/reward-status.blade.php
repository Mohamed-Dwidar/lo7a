{{-- a referral reward's status as a badge: @include('referralmodule::partials.reward-status', ['status' => 'pending']) --}}
<span @class([
    'badge',
    'bg-light-warning' => $status === 'pending',
    'bg-light-primary' => $status === 'approved',
    'bg-light-success' => $status === 'paid',
    'bg-light-secondary' => $status === 'cancelled',
])>{{ __('messages.referrals.reward_statuses.' . $status) }}</span>
