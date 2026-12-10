@extends('layoutmodule::admin.main')

{{--
    One student for the admins: the status badge next to the name, the top card (active switch, order totals), then Details | Default address | Referrals,
    the orders (the admin orders table, only with the `orders` permission) and the coupons used. Links to other screens show only
    with their permission. .order-page turns the layout's own card into a plain box (custom.css).
--}}
@section('title', $student->name)

@section('title_extra')
    @include('layoutmodule::partials.status-badge', ['status' => $student->status])
@endsection

@section('actions')
    <a href="{{ route('admin.students.index') }}" class="btn btn-light-secondary"><i class="ti ti-arrow-left"></i> {{ __('messages.students.title') }}</a>
    <form method="POST" action="{{ route('admin.students.password_link', $student->id) }}" class="d-inline" data-ajax
        data-confirm="{{ __('messages.students.confirm_link', ['email' => $student->user->email]) }}"
        data-confirm-title="{{ __('messages.students.confirm_link_title') }}"
        data-confirm-button="{{ __('messages.auth.send_link') }}"
        data-confirm-variant="success">
        @csrf
        <button type="submit" class="btn btn-light-secondary"><i class="ti ti-mail"></i> {{ __('messages.students.send_link') }}</button>
    </form>
    <a href="{{ route('admin.students.edit', $student->id) }}" data-modal class="btn btn-primary"><i class="ti ti-pencil"></i> {{ __('messages.ui.edit') }}</a>
    @if ($canDelete)
        @include('studentmodule::admin.students.partials.delete-form', ['student' => $student])
    @endif
@endsection

@section('content')
    @php($phone = (string) $student->phone)
    <div class="order-page">
        <section class="card">
            <div class="card-body order-head">
                @include('studentmodule::admin.students.partials.active-toggle', ['student' => $student])
                @unless ($canDelete)
                    <span class="text-muted small"><i class="ti ti-info-circle" aria-hidden="true"></i> {{ __('messages.students.in_use') }}</span>
                @endunless
            </div>
            <div class="order-overview order-overview--stats">
                @foreach (['orders', 'paid', 'due', 'refund'] as $name)
                    <div class="order-overview__item">
                        <span class="order-overview__label">{{ __('messages.students.attributes.' . $name) }}</span>
                        <span @class(['order-overview__value', 'is-due' => $name === 'due' && $totals['due'] > 0, 'is-refund' => $name === 'refund' && $totals['refund'] > 0,
                            'is-zero' => in_array($name, ['due', 'refund'], true) && $totals[$name] <= 0])>{{ $name === 'orders' ? $totals['orders'] : Str::money($totals[$name]) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <section class="card order-section h-100">
                    <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.students.details') }}</h3></div>
                    <div class="card-body">
                        <dl class="order-facts">
                            <dt>{{ __('messages.auth.attributes.phone') }}</dt>
                            <dd><span dir="ltr">{{ $phone !== '' ? $phone : '—' }}</span></dd>
                            <dt>{{ __('messages.auth.attributes.email') }}</dt>
                            <dd><a href="mailto:{{ $student->user->email }}" dir="ltr">{{ $student->user->email }}</a></dd>
                            <dt>{{ __('messages.auth.attributes.pickup_point_id') }}</dt>
                            <dd>{{ $student->pickupPoint?->name ?? __('messages.account.not_set') }}</dd>
                            <dt>{{ __('messages.students.attributes.registered') }}</dt>
                            <dd>{{ Str::date($student->created_at) }}</dd>
                            <dt>{{ __('messages.students.attributes.referral_code') }}</dt>
                            <dd><span dir="ltr">{{ $student->referral_code }}</span></dd>
                        </dl>
                        @if ($phone !== '')
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <a href="tel:{{ $phone }}" class="btn btn-sm btn-light-secondary"><i class="ti ti-phone"></i> {{ __('messages.orders.admin.call') }}</a>
                                <a href="https://wa.me/{{ $student->whatsappNumber() }}" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp"><i class="ti ti-brand-whatsapp"></i> {{ __('messages.orders.admin.whatsapp') }}</a>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <section class="card order-section h-100">
                    <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.account.default_address') }}</h3></div>
                    <div class="card-body">
                        @if ($address)
                            @include('layoutmodule::partials.address', ['address' => $address, 'zone' => $address->zone?->name, 'label' => $address->label])
                        @else
                            <p class="text-muted mb-0">{{ __('messages.students.no_address') }}</p>
                        @endif
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-4">
                <section class="card order-section h-100">
                    <div class="order-section__head">
                        <h3 class="order-section__title">{{ __('messages.ui.menu.referrals') }}</h3>
                        @can('referrals')
                            <a href="{{ route('admin.referrals.show', $student->id) }}" class="btn btn-sm btn-light-secondary"><i class="ti ti-gift"></i> {{ __('messages.students.referral_page') }}</a>
                        @endcan
                    </div>
                    <div class="card-body">
                        <dl class="order-facts">
                            <dt>{{ __('messages.students.attributes.referred_by') }}</dt>
                            <dd>
                                @if ($student->referrer && ! $student->referrer->trashed())
                                    <a href="{{ route('admin.students.show', $student->referrer->id) }}">{{ $student->referrer->name }}</a>
                                @else
                                    {{ $student->referrer?->name ?? '—' }}
                                @endif
                            </dd>
                            <dt>{{ __('messages.students.attributes.balance') }}</dt>
                            <dd class="fw-semibold">{{ Str::money($student->balance) }}</dd>
                            <dt>{{ __('messages.students.attributes.referrals') }}</dt>
                            <dd>{{ $referrals->count() }}</dd>
                        </dl>
                        @if ($referrals->isNotEmpty())
                            <ul class="list-unstyled student-referrals mt-3 mb-0">
                                @foreach ($referrals as $referral)
                                    <li class="d-flex flex-wrap justify-content-between gap-2 py-2 border-top">
                                        <a href="{{ route('admin.students.show', $referral->id) }}">{{ $referral->name }}</a>
                                        <span class="text-muted small">{{ Str::date($referral->created_at) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        @can('orders')
            <section class="card order-section">
                <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.students.attributes.orders') }}</h3></div>
                <div class="card-body">
                    @include('ordermodule::admin.orders.partials.table', [
                        'url' => route('admin.orders.data', ['student_id' => $student->id]), 'order' => '[[0, "desc"]]', 'showStudent' => false,
                    ])
                </div>
            </section>
        @endcan

        <section class="card order-section">
            <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.students.coupons_used') }}</h3></div>
            <div class="card-body">
                @if ($couponUses->isEmpty())
                    <p class="text-muted mb-0">{{ __('messages.students.no_coupons') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('messages.coupons.attributes.code') }}</th>
                                    <th>{{ __('messages.coupons.usage_attributes.order') }}</th>
                                    <th>{{ __('messages.coupons.usage_attributes.discount') }}</th>
                                    <th>{{ __('messages.coupons.usage_attributes.date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($couponUses as $use)
                                    <tr>
                                        <td dir="ltr" class="text-start">
                                            @if (! $use->coupon_deleted_at && Gate::allows('coupons'))
                                                <a href="{{ route('admin.coupons.show', $use->coupon_id) }}">{{ $use->code }}</a>
                                            @else
                                                {{ $use->code }}
                                            @endif
                                        </td>
                                        <td dir="ltr" class="text-start">
                                            @if ($use->order_id && Gate::allows('orders'))
                                                <a href="{{ route('admin.orders.show', $use->order_id) }}">{{ $use->order_code }}</a>
                                            @else
                                                {{ $use->order_code ?? '—' }}
                                            @endif
                                        </td>
                                        <td>{{ Str::money($use->discount) }}</td>
                                        <td>{{ Str::date($use->created_at) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection

@can('orders')
    @include('layoutmodule::partials.datatable-assets')
@endcan
