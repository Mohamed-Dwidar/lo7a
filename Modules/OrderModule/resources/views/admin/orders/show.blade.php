@extends('layoutmodule::admin.main')

{{--
    One order for the admins: the top card (badges, summary row, page review banner), the internal notes bar (only with notes),
    then a card per subject: Files + Log | Student, Delivery, Totals, Payment (one column below xl, the log last). Every action is a
    popup or a confirm, saved by ajax (then the page loads again). Everything comes from the order's snapshots.
    .order-page turns the layout's own card into a plain box (custom.css).
--}}
@section('title', __('messages.orders.show_title', ['code' => $order->code]))

@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-light-secondary"><i class="ti ti-arrow-left"></i> {{ __('messages.orders.admin.title') }}</a>
    @if ($order->status !== \Modules\OrderModule\app\Models\OrderStatus::CANCELLED)
        <a href="{{ route('admin.orders.cancel.edit', $order->id) }}" data-modal class="btn btn-outline-danger"><i class="ti ti-x"></i> {{ __('messages.orders.cancel') }}</a>
    @endif
@endsection

@section('content')
    @php
        $money = fn ($value) => Str::money($value);
        $student = $order->student;
        $phone = (string) $student->phone;
        $whatsapp = $student->whatsappNumber();
        // the student page, or the orders list searched by this student for an admin who can't open it
        $studentUrl = Gate::allows('students') && ! $student->trashed() ? route('admin.students.show', $student->id)
            : route('admin.orders.index', ['search' => $phone !== '' ? $phone : $student->name]);
        $boards = $order->boards();
    @endphp

    <div class="order-page">
        <section class="card">
            <div class="card-body order-head">
                @include('ordermodule::partials.status-badge', ['status' => $order->orderStatus])
                @include('ordermodule::account.partials.payment-badge', ['order' => $order])
                <span class="text-muted">{{ __('messages.orders.show.placed_on', ['date' => Str::dateTime($order->created_at)]) }}</span>
                <div class="order-head__actions">
                    <a href="{{ route('admin.orders.status.edit', $order->id) }}" data-modal class="btn btn-sm btn-primary"><i class="ti ti-refresh"></i> {{ __('messages.orders.admin.change_status') }}</a>
                    @if ($order->paymentState() === \Modules\OrderModule\app\Models\Order::PAYMENT_REFUND)
                        <a href="{{ route('admin.orders.refund.edit', $order->id) }}" data-modal class="btn btn-sm btn-dark"><i class="ti ti-receipt-refund"></i> {{ __('messages.orders.admin.mark_refunded') }}</a>
                    @endif
                    {{-- unpaid or due: Mark as paid (the whole total); fully paid or refund: Mark as unpaid --}}
                    <form method="POST" action="{{ route('admin.orders.payment', $order->id) }}" data-ajax
                        data-confirm="{{ $order->isPaid() ? __('messages.orders.admin.confirm_unpaid', ['code' => $order->code])
                            : __($order->paid_amount === null ? 'messages.orders.admin.confirm_paid' : 'messages.orders.admin.confirm_due', ['code' => $order->code, 'amount' => $money($order->amountDue())]) }}"
                        data-confirm-button="{{ $order->isPaid() ? __('messages.orders.admin.mark_unpaid') : __('messages.orders.admin.mark_paid') }}"
                        data-confirm-variant="{{ $order->isPaid() ? 'warning' : 'success' }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="paid" value="{{ $order->isPaid() ? 0 : 1 }}">
                        <button type="submit" @class(['btn btn-sm', 'btn-green' => ! $order->isPaid(), 'btn-light-secondary' => $order->isPaid()])><i class="ti ti-cash"></i> {{ $order->isPaid() ? __('messages.orders.admin.mark_unpaid') : __('messages.orders.admin.mark_paid') }}</button>
                    </form>
                </div>
            </div>

            {{-- the student page's summary card, with the boards (the payment status is the badge above) --}}
            <div class="order-overview order-overview--admin">
                <div class="order-overview__item order-overview__item--main">
                    <span class="order-overview__label">{{ __('messages.orders.admin.delivery_time') }}</span>
                    <span class="order-overview__value">{{ Str::dateTime($order->delivery_at) }}</span>
                </div>
                <div class="order-overview__item">
                    <span class="order-overview__label">{{ __('messages.orders.admin.delivery_address') }}</span>
                    <span class="order-overview__value">@include('ordermodule::account.partials.destination', ['order' => $order])</span>
                </div>
                <div class="order-overview__item">
                    <span class="order-overview__label">{{ __('messages.orders.summary.boards') }}</span>
                    <span class="order-overview__value">{{ $boards }}</span>
                </div>
                <div class="order-overview__item">
                    <span class="order-overview__label">{{ __('messages.orders.attributes.total') }}</span>
                    <span class="order-overview__value">{{ $money($order->total) }}</span>
                </div>
                <div class="order-overview__item">
                    <span class="order-overview__label">{{ __('messages.orders.show.payment') }}</span>
                    <span class="order-overview__value">{{ __('messages.orders.payment_methods.' . $order->payment_method) }}</span>
                </div>
            </div>

            @if ($order->needs_page_review)
                <div class="card-body border-top">
                    <div class="alert alert-warning mb-0" role="status"><i class="ti ti-flag-3"></i> {{ __('messages.orders.admin.review_banner') }}</div>
                </div>
            @endif
        </section>

        @if ($order->admin_notes)
            <div class="order-note-bar" role="note">
                <i class="ti ti-note" aria-hidden="true"></i>
                <div class="order-note-bar__body">
                    <div class="order-note-bar__title">{{ __('messages.orders.admin.attributes.admin_notes') }}</div>
                    <div class="order-text">{{ $order->admin_notes }}</div>
                </div>
                <a href="{{ route('admin.orders.notes.edit', $order->id) }}" data-modal class="btn btn-sm btn-light-secondary" aria-label="{{ __('messages.orders.admin.edit_notes') }}"><i class="ti ti-pencil"></i> {{ __('messages.ui.edit') }}</a>
            </div>
        @endif

        <div class="order-columns">
            <section class="card order-section order-columns__files">
                <div class="order-section__head">
                    <h3 class="order-section__title">{{ __('messages.orders.show.files') }}
                        <span class="text-muted small fw-normal">· {{ trans_choice('messages.orders.boards_count', $boards, ['count' => $boards]) }}
                            · <span data-counter="printed">{{ $printed }}</span> / {{ $order->files->count() }} {{ __('messages.orders.admin.printed_progress') }}</span></h3>
                    @if ($hasFiles)
                        <a href="{{ route('admin.orders.zip', $order->id) }}" class="btn btn-sm btn-light-secondary"><i class="ti ti-file-zip"></i> {{ __('messages.orders.admin.download_all') }}</a>
                    @endif
                </div>
                <div class="card-body">
                    <ul class="order-lines">
                        @foreach ($order->files as $file)
                            @include('ordermodule::admin.orders.partials.file', ['order' => $order, 'file' => $file])
                        @endforeach
                        @foreach ($order->orderExtras as $extra)
                            <li class="admin-file">
                                <div class="admin-file__main"><div class="order-line__name"><i class="ti ti-stars" aria-hidden="true"></i> {{ $extra->name }}</div></div>
                                <div class="order-line__total">{{ $money($extra->total) }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <div class="order-columns__side">
                <section class="card order-section">
                    <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.orders.admin.attributes.student') }}</h3></div>
                    <div class="card-body">
                        <div class="fw-semibold">{{ $student->name }}</div>
                        @if ($phone !== '')
                            <div dir="ltr" class="text-start">{{ $phone }}</div>
                        @endif
                        @if ($student->user?->email)
                            <div class="order-text"><a href="mailto:{{ $student->user->email }}">{{ $student->user->email }}</a></div>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @if ($phone !== '')
                                <a href="tel:{{ $phone }}" class="btn btn-sm btn-light-secondary"><i class="ti ti-phone"></i> {{ __('messages.orders.admin.call') }}</a>
                                <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('messages.orders.whatsapp_text', ['code' => $order->code])) }}" target="_blank" rel="noopener"
                                    class="btn btn-sm btn-whatsapp"><i class="ti ti-brand-whatsapp"></i> {{ __('messages.orders.admin.whatsapp') }}</a>
                            @endif
                            <a href="{{ $studentUrl }}" class="btn btn-sm btn-light-secondary"><i class="ti ti-list"></i> {{ __('messages.orders.admin.student_orders') }}</a>
                        </div>
                    </div>
                </section>

                <section class="card order-section">
                    <div class="order-section__head">
                        <h3 class="order-section__title">{{ __('messages.orders.show.delivery') }}</h3>
                        <a href="{{ route('admin.orders.delivery.edit', $order->id) }}" data-modal class="btn btn-sm btn-light-secondary"><i class="ti ti-pencil"></i> {{ __('messages.orders.admin.edit_delivery') }}</a>
                    </div>
                    <div class="card-body">
                        <dl class="order-facts">
                            <dt>{{ __('messages.orders.show.time') }}</dt>
                            <dd class="fw-bold">{{ Str::dateTime($order->delivery_at) }}</dd>
                            @if ($order->destination_type === 'pickup_point')
                                <dt>{{ __('messages.orders.show.pickup_point') }}</dt>
                                <dd>{{ $order->pickup_point_name }}</dd>
                            @else
                                <dt>{{ __('messages.orders.show.address') }}</dt>
                                <dd>@include('layoutmodule::partials.address', ['address' => $order, 'zone' => $order->zone_name])</dd>
                            @endif
                            <dt>{{ __('messages.orders.show.recipient') }}</dt>
                            <dd>{{ $order->recipient_name }}<br><a href="tel:{{ $order->recipient_phone }}" dir="ltr">{{ $order->recipient_phone }}</a></dd>
                            @if ($order->notes)
                                <dt>{{ __('messages.orders.admin.student_notes') }}</dt>
                                <dd class="order-text">{{ $order->notes }}</dd>
                            @endif
                        </dl>
                    </div>
                </section>

                <section class="card order-section">
                    <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.orders.show.totals') }}</h3></div>
                    <div class="card-body">
                        <dl class="order-totals">
                            <div><dt>{{ __('messages.orders.summary.printing') }}</dt><dd>{{ $money($order->print_subtotal) }}</dd></div>
                            @if ((float) $order->extras_subtotal > 0)
                                <div><dt>{{ __('messages.orders.summary.extras') }}</dt><dd>{{ $money($order->extras_subtotal) }}</dd></div>
                            @endif
                            @if ((float) $order->discount_amount > 0)
                                <div class="order-totals__discount">
                                    <dt>{{ __('messages.orders.summary.discount') }}
                                        <span class="order-totals__sub">{{ $order->discount_source === 'coupon' ? __('messages.orders.summary.discount_coupon', ['code' => $order->coupon_code]) : __('messages.orders.summary.discount_referral') }}</span></dt>
                                    <dd>− {{ $money($order->discount_amount) }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt>{{ __('messages.orders.summary.delivery') }}
                                    @foreach ($order->deliveryExtras() as $name => $fee)
                                        <span class="order-totals__sub">{{ __('messages.orders.summary.delivery_includes', ['name' => $name, 'amount' => $money($fee)]) }}</span>
                                    @endforeach
                                </dt>
                                <dd>{{ (float) $order->delivery_total > 0 ? $money($order->delivery_total) : __('messages.orders.delivery.free') }}</dd>
                            </div>
                            <div class="order-totals__total"><dt>{{ __('messages.orders.summary.total') }}</dt><dd>{{ $money($order->total) }}</dd></div>
                        </dl>
                    </div>
                </section>

                <section class="card order-section">
                    <div class="order-section__head"><h3 class="order-section__title">{{ __('messages.orders.show.payment') }}</h3></div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span>{{ __('messages.orders.payment_methods.' . $order->payment_method) }}</span>
                            @include('ordermodule::account.partials.payment-badge', ['order' => $order])
                        </div>
                    </div>
                </section>
            </div>

            <section class="card order-section order-columns__log">
                <div class="order-section__head">
                    <h3 class="order-section__title">{{ __('messages.orders.admin.log') }}</h3>
                    @unless ($order->admin_notes)
                        <a href="{{ route('admin.orders.notes.edit', $order->id) }}" data-modal class="btn btn-sm btn-light-secondary"><i class="ti ti-plus"></i> {{ __('messages.orders.admin.add_note') }}</a>
                    @endunless
                </div>
                <div class="card-body">
                    @include('ordermodule::admin.orders.partials.log', ['logs' => $order->statusLogs])
                </div>
            </section>
        </div>
    </div>
@endsection
