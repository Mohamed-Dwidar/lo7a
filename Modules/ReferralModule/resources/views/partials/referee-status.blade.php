{{-- a referred student's status: @include('referralmodule::partials.referee-status', ['status' => 'registered|ordered|rewarded']) --}}
<span @class([
    'badge',
    'bg-light-secondary' => $status === 'registered',
    'bg-light-primary' => $status === 'ordered',
    'bg-light-success' => $status === 'rewarded',
])>{{ __('referrals.referee_statuses.' . $status) }}</span>
