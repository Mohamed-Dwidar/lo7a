@extends('layoutmodule::admin.main')

{{-- One coupon: summary (uses, total discount, last used), its settings and every use. --}}
@section('title', __('coupons.show_title', ['code' => $coupon->code]))

@section('actions')
    <a href="{{ route('admin.coupons.index') }}" class="btn btn-light-secondary"><i class="ti ti-arrow-left"></i> {{ __('coupons.title') }}</a>
    <a href="{{ route('admin.coupons.edit', $coupon->id) }}" data-modal class="btn btn-primary"><i class="ti ti-pencil"></i> {{ __('ui.edit') }}</a>
    @include('couponmodule::admin.coupons.partials.delete-form', ['coupon' => $coupon])
@endsection

@section('content')
    <div class="card-body">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('coupons.attributes.status') }}</div>
                <div>@include('couponmodule::admin.coupons.partials.status', ['status' => $status])</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('coupons.attributes.uses') }}</div>
                <div class="fw-semibold">{{ $usesText }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('coupons.attributes.total_discount') }}</div>
                <div class="fw-semibold text-primary">{{ Str::money($coupon->usages_sum_discount ?? 0) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">{{ __('coupons.attributes.last_used') }}</div>
                <div class="fw-semibold">{{ $usages->first()?->created_at?->format('Y-m-d H:i') ?? '—' }}</div>
            </div>
        </div>
    </div>

    <div class="card-body border-top">
        <dl class="row mb-0">
            <dt class="col-sm-4 col-lg-3">{{ __('coupons.attributes.discount') }}</dt>
            <dd class="col-sm-8 col-lg-9">{{ $discountText }}</dd>
            <dt class="col-sm-4 col-lg-3">{{ __('coupons.attributes.valid') }}</dt>
            <dd class="col-sm-8 col-lg-9">{{ $datesText }}</dd>
            <dt class="col-sm-4 col-lg-3">{{ __('coupons.attributes.min_order_amount') }}</dt>
            <dd class="col-sm-8 col-lg-9">{{ $coupon->min_order_amount !== null ? Str::money($coupon->min_order_amount) : __('coupons.none') }}</dd>
            <dt class="col-sm-4 col-lg-3">{{ __('coupons.attributes.per_student_limit') }}</dt>
            <dd class="col-sm-8 col-lg-9">{{ $coupon->per_student_limit ?? __('coupons.unlimited') }}</dd>
            <dt class="col-sm-4 col-lg-3">{{ __('coupons.attributes.first_order_only') }}</dt>
            <dd class="col-sm-8 col-lg-9">{{ $coupon->first_order_only ? __('ui.yes') : __('coupons.no') }}</dd>
            <dt class="col-sm-4 col-lg-3">{{ __('coupons.attributes.notes') }}</dt>
            <dd class="col-sm-8 col-lg-9 mb-0 text-wrap">{{ $coupon->notes ?: '—' }}</dd>
        </dl>
    </div>

    <div class="card-body border-top">
        <h5 class="mb-3">{{ __('coupons.usages_title') }}</h5>
        @if ($usages->isEmpty())
            <p class="text-muted mb-0">{{ __('coupons.usages_empty') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('coupons.usage_attributes.student') }}</th>
                            <th>{{ __('coupons.usage_attributes.order') }}</th>
                            <th>{{ __('coupons.usage_attributes.base_amount') }}</th>
                            <th>{{ __('coupons.usage_attributes.discount') }}</th>
                            <th>{{ __('coupons.usage_attributes.date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usages as $usage)
                            <tr>
                                <td>
                                    {{ $usage->student?->name ?? '—' }}
                                    @if ($usage->student?->phone)
                                        <div class="text-muted small" dir="ltr">{{ $usage->student->phone }}</div>
                                    @endif
                                </td>
                                <td>{{ $usage->order_id ? '#' . $usage->order_id : '—' }}</td>
                                <td>{{ Str::money($usage->base_amount) }}</td>
                                <td class="fw-semibold">{{ Str::money($usage->discount) }}</td>
                                <td>{{ $usage->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
