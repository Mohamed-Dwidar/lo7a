{{-- a coupon's computed status: @include('couponmodule::admin.coupons.partials.status', ['status' => 'active']) (CouponService::status()) --}}
<span @class([
    'badge',
    'bg-light-success' => $status === 'active',
    'bg-light-primary' => $status === 'scheduled',
    'bg-light-warning' => $status === 'used_up',
    'bg-light-danger' => $status === 'expired',
    'bg-light-secondary' => $status === 'off',
])>{{ __('messages.coupons.statuses.' . $status) }}</span>
