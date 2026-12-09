@extends('layoutmodule::student.main')

{{--
    One order of the student: status badge next to the code (title), light summary card (date and time, delivery, total,
    payment status), tracker (or the cancelled / not collected message), files with their specs and prices, order extras,
    delivery, totals (one Delivery line), payment (+ InstaPay / wallet details while unpaid), WhatsApp link (header, message
    "Order <code>"), Cancel right after the Payment box (only while files_received).
    Everything comes from the order's snapshots, never from live prices.
--}}
@section('title', __('messages.orders.show_title', ['code' => $order->code]))

@section('title_extra')
    @include('ordermodule::partials.status-badge', ['status' => $order->orderStatus])
@endsection

@section('actions')
    @if ($whatsapp)
        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('messages.orders.whatsapp_text', ['code' => $order->code])) }}" target="_blank" rel="noopener"
            class="btn btn-whatsapp"><i class="ti ti-brand-whatsapp"></i> {{ __('messages.orders.whatsapp') }}</a>
    @endif
@endsection

@section('content')
    @php
        $boards = $order->boards();
        $money = fn ($value) => Str::money($value);
        $deliveryExtras = $order->deliveryExtras();
        // payment instructions (#payment): unpaid InstaPay / wallet with a number set, while the order can still be paid
        // (hidden once it is not collected or cancelled; a delivered unpaid order still shows them)
        $payNumber = $order->payment_method === 'instapay' ? $payment['instapay_number'] : ($order->payment_method === 'wallet' ? $payment['wallet_number'] : null);
        $showPayBox = $payNumber && $order->payment_status === 'unpaid'
            && !$order->orderStatus->hasKey(\Modules\OrderModule\app\Models\OrderStatus::NOT_COLLECTED, \Modules\OrderModule\app\Models\OrderStatus::CANCELLED);
        // "Pay now" in the summary card: only while the order isn't finished (files received, printing, out for delivery)
        $showPayNow = $showPayBox && !$order->orderStatus->is_final;
    @endphp

    {{-- summary card: date and time (most prominent), delivery, total, payment status; 4 columns, 2 x 2 on phones --}}
    <div class="st-panel order-overview mb-3">
        <div class="order-overview__item order-overview__item--main">
            <span class="order-overview__label">{{ __('messages.orders.show.time') }}</span>
            <span class="order-overview__value">{{ Str::dateTime($order->delivery_at) }}</span>
        </div>
        <div class="order-overview__item">
            <span class="order-overview__label">{{ __('messages.orders.attributes.destination') }}</span>
            <span class="order-overview__value">@include('ordermodule::account.partials.destination', ['order' => $order])</span>
        </div>
        <div class="order-overview__item">
            <span class="order-overview__label">{{ __('messages.orders.attributes.total') }}</span>
            <span class="order-overview__value">{{ $money($order->total) }}</span>
        </div>
        <div class="order-overview__item">
            <span class="order-overview__label">{{ __('messages.orders.show.payment') }}</span>
            <span class="order-overview__value order-overview__pay">
                @include('ordermodule::account.partials.payment-badge', ['order' => $order])
                @if ($showPayNow)
                    <a href="#payment" class="btn order-pay-now" data-pay-now>{{ __('messages.orders.show.pay_now') }}</a>
                @endif
            </span>
        </div>
    </div>

    <div class="st-panel mb-3">
        <div class="st-panel__body">
            <div class="order-placed">{{ __('messages.orders.show.placed_on', ['date' => Str::dateTime($order->created_at)]) }}</div>
            @include('ordermodule::account.partials.tracker', ['order' => $order, 'steps' => $trackerSteps, 'whatsapp' => $whatsapp])
            @if ($order->needs_page_review && $order->status !== \Modules\OrderModule\app\Models\OrderStatus::CANCELLED)
                <div class="alert alert-warning mt-3 mb-0"><i class="ti ti-info-circle"></i> {{ __('messages.orders.page_review') }}</div>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="st-panel mb-3">
                <div class="st-panel__header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="st-panel__title"><i class="ti ti-files"></i> {{ __('messages.orders.show.files') }}</h2>
                    <span class="text-muted small">{{ trans_choice('messages.orders.boards_count', $boards, ['count' => $boards]) }}</span>
                </div>
                <div class="st-panel__body p-0">
                    <ul class="order-lines">
                        @foreach ($order->files as $file)
                            <li class="order-line">
                                <div class="order-line__main">
                                    <div class="order-line__name">
                                        <i class="ti {{ $file->iconClass() }}" aria-hidden="true"></i> {{ $file->original_name }}
                                        <a href="{{ route('account.orders.files.download', [$order->id, $file->id]) }}" class="btn btn-outline-dark order-line__download"
                                            title="{{ __('messages.orders.show.download') }}" aria-label="{{ __('messages.orders.show.download') }}: {{ $file->original_name }}"><i class="ti ti-download"></i></a>
                                    </div>
                                    <div class="order-line__specs">
                                        {{ $file->paper_type_name }} · {{ $file->paper_size_name }} · {{ __('messages.orders.color_modes.' . $file->color_mode) }}
                                    </div>
                                    <div class="order-line__meta">
                                        {{ __('messages.orders.line_boards', [
                                            'pages' => trans_choice('messages.orders.pages_count', $file->pages, ['count' => $file->pages]),
                                            'copies' => trans_choice('messages.orders.copies_count', $file->copies, ['count' => $file->copies]),
                                            'boards' => trans_choice('messages.orders.boards_count', $file->boards(), ['count' => $file->boards()]),
                                        ]) }}
                                        · {{ __('messages.orders.specs.per_board', ['price' => $money($file->unit_price)]) }}
                                    </div>
                                    @foreach ($file->extras as $extra)
                                        <div class="order-line__extra">+ {{ $extra->name }} ({{ $extra->quantity }} × {{ $money($extra->price) }}) = {{ $money($extra->total) }}</div>
                                    @endforeach
                                </div>
                                <div class="order-line__total">{{ $money($file->line_total) }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            @if ($order->orderExtras->isNotEmpty())
                <div class="st-panel mb-3">
                    <div class="st-panel__header">
                        <h2 class="st-panel__title"><i class="ti ti-sparkles"></i> {{ __('messages.orders.show.extras') }}</h2>
                    </div>
                    <div class="st-panel__body p-0">
                        <ul class="order-lines">
                            @foreach ($order->orderExtras as $extra)
                                <li class="order-line">
                                    <div class="order-line__main"><div class="order-line__name">{{ $extra->name }}</div></div>
                                    <div class="order-line__total">{{ $money($extra->total) }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="st-panel">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-truck-delivery"></i> {{ __('messages.orders.show.delivery') }}</h2>
                </div>
                <div class="st-panel__body">
                    <dl class="st-details">
                        <dt>{{ $order->destination_type === 'pickup_point' ? __('messages.orders.show.pickup_point') : __('messages.orders.show.address') }}</dt>
                        <dd>
                            @if ($order->destination_type === 'pickup_point')
                                {{ $order->pickup_point_name }}
                            @else
                                @if ($order->label)<span class="st-address__label">{{ $order->label }}</span>@endif
                                <div>{{ collect([$order->street, $order->building ? __('messages.account.address_line.building', ['value' => $order->building]) : null,
                                    $order->floor ? __('messages.account.address_line.floor', ['value' => $order->floor]) : null,
                                    $order->apartment ? __('messages.account.address_line.apartment', ['value' => $order->apartment]) : null])->filter()->implode(', ') }}</div>
                                <div class="fw-semibold">{{ $order->zone_name }}</div>
                                @if ($order->landmark)<div class="text-muted small">{{ $order->landmark }}</div>@endif
                            @endif
                        </dd>
                        <dt>{{ __('messages.orders.show.time') }}</dt>
                        <dd class="fw-bold">{{ Str::dateTime($order->delivery_at) }}</dd>
                        <dt>{{ __('messages.orders.show.recipient') }}</dt>
                        <dd>{{ $order->recipient_name }} · <span dir="ltr">{{ $order->recipient_phone }}</span></dd>
                        @if ($order->notes)
                            <dt>{{ __('messages.orders.show.notes') }}</dt>
                            <dd class="text-wrap">{{ $order->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="st-panel mb-3">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-receipt"></i> {{ __('messages.orders.show.totals') }}</h2>
                </div>
                <div class="st-panel__body">
                    <dl class="order-totals">
                        <div><dt>{{ __('messages.orders.summary.printing') }}</dt><dd>{{ $money($order->print_subtotal) }}</dd></div>
                        @if ((float) $order->extras_subtotal > 0)
                            <div><dt>{{ __('messages.orders.summary.extras') }}</dt><dd>{{ $money($order->extras_subtotal) }}</dd></div>
                        @endif
                        @if ((float) $order->discount_amount > 0)
                            {{-- "Discount" with its source under it (Coupon CODE / Friend's code) --}}
                            <div class="order-totals__discount">
                                <dt>{{ __('messages.orders.summary.discount') }}
                                    <span class="order-totals__sub">{{ $order->discount_source === 'coupon' ? __('messages.orders.summary.discount_coupon', ['code' => $order->coupon_code]) : __('messages.orders.summary.discount_referral') }}</span></dt>
                                <dd>− {{ $money($order->discount_amount) }}</dd>
                            </div>
                        @endif
                        {{-- one Delivery line (destination + extras delivery), "includes <extra> handling X" under it --}}
                        <div>
                            <dt>{{ __('messages.orders.summary.delivery') }}
                                @foreach ($deliveryExtras as $name => $fee)
                                    <span class="order-totals__sub">{{ __('messages.orders.summary.delivery_includes', ['name' => $name, 'amount' => $money($fee)]) }}</span>
                                @endforeach
                            </dt>
                            <dd>{{ (float) $order->delivery_total > 0 ? $money($order->delivery_total) : __('messages.orders.delivery.free') }}</dd>
                        </div>
                        <div class="order-totals__total"><dt>{{ __('messages.orders.summary.total') }}</dt><dd>{{ $money($order->total) }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="st-panel">
                <div class="st-panel__header">
                    <h2 class="st-panel__title"><i class="ti ti-cash"></i> {{ __('messages.orders.show.payment') }}</h2>
                </div>
                <div class="st-panel__body">
                    <dl class="st-details">
                        <dt>{{ __('messages.orders.show.method') }}</dt>
                        <dd>{{ __('messages.orders.payment_methods.' . $order->payment_method) }}</dd>
                        <dt>{{ __('messages.orders.show.status') }}</dt>
                        <dd>@include('ordermodule::account.partials.payment-badge', ['order' => $order])</dd>
                    </dl>
                    {{-- payment instructions ($showPayBox, see the top) --}}
                    @if ($showPayBox)
                        @php($number = $payNumber)
                        <div class="order-pay-box mt-3" id="payment" data-pay-box>
                            <div class="small">{{ __('messages.orders.show.pay_to_' . $order->payment_method, ['amount' => $money($order->total)]) }}</div>
                            <div class="input-group my-2">
                                <input type="text" id="pay-number" class="form-control" dir="ltr" readonly value="{{ $number }}">
                                <button type="button" class="btn btn-dark" data-copy="#pay-number"><i class="ti ti-copy"></i> {{ __('messages.account.copy') }}</button>
                            </div>
                            @if ($order->payment_method === 'instapay' && $payment['instapay_name'])
                                <div class="small fw-semibold">{{ $payment['instapay_name'] }}</div>
                            @endif
                            <div class="order-pay-box__note">
                                <span class="small text-muted">{{ __('messages.orders.show.pay_note') }}</span>
                                @if ($whatsapp)
                                    <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('messages.orders.show.pay_whatsapp_text', ['code' => $order->code, 'total' => $money($order->total)])) }}"
                                        target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm order-pay-box__send"><i class="ti ti-brand-whatsapp"></i> {{ __('messages.orders.show.pay_whatsapp') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- cancel right after the Payment box (only while files_received), the column's full width --}}
            @if ($order->canBeCancelledByStudent())
                <form method="POST" action="{{ route('account.orders.cancel', $order->id) }}" class="mt-3"
                    data-confirm="{{ __('messages.orders.cancel_confirm') }}" data-confirm-button="{{ __('messages.orders.cancel_button') }}" data-confirm-variant="danger">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-x"></i> {{ __('messages.orders.cancel') }}</button>
                </form>
            @endif
        </div>
    </div>
@endsection

@if ($showPayNow)
    @push('scripts')
        <script>
            // "Pay now": smooth scroll to the payment instructions and flash their outline for 2s
            document.querySelector("[data-pay-now]").addEventListener("click", function (e) {
                var box = document.getElementById("payment");
                if (!box) return;
                e.preventDefault();
                var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
                box.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "center" });
                box.classList.remove("is-flash");
                void box.offsetWidth;   // restart the animation on a second click
                box.classList.add("is-flash");
                setTimeout(function () { box.classList.remove("is-flash"); }, 2000);
            });
        </script>
    @endpush
@endif
