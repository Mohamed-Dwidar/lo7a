@extends('layoutmodule::student.main')

{{--
    New order: 4 numbered sections (upload, specs per file, delivery, payment) + the side column (desktop: the sticky summary
    = selections, totals, coupon, Confirm; phones: the summary after the sections and a fixed bottom bar with the total +
    Confirm). Prices come only from account.orders.quote (never computed
    in the browser). Confirm stays disabled until the form is complete; data-missing says what is missing.
    public/assets/js/orders.js runs the page; its data is #order-config.
--}}
@section('title', __('messages.orders.new_title'))

@php
    $config = [
        'urls' => [
            'upload' => route('account.orders.uploads.store'),
            'uploadDelete' => route('account.orders.uploads.destroy', ['uuid' => '__UUID__']),
            'quote' => route('account.orders.quote'),
            'pdfjs' => asset('assets/vendor/pdfjs/pdf.min.js'),
            'pdfjsWorker' => asset('assets/vendor/pdfjs/pdf.worker.min.js'),
        ],
        'options' => $options,
        'maxFileMb' => $maxFileMb,
        'maxFiles' => $maxFiles,
        'earliest' => $earliest->format('Y-m-d H:i'),
        'locale' => str_replace('_', '-', app()->getLocale()),
        'currency' => __('messages.ui.currency'),
        'texts' => [
            'uploading' => __('messages.orders.upload.uploading'),
            'counting' => __('messages.orders.upload.counting'),
            'remove' => __('messages.orders.upload.remove'),
            'removed' => __('messages.orders.upload.removed'),
            'type' => __('messages.orders.upload.type'),
            'size' => __('messages.orders.upload.size', ['max' => $maxFileMb]),
            'failed' => __('messages.orders.upload.failed'),
            'tooManyFiles' => __('messages.orders.upload.too_many_files', ['max' => $maxFiles]),
            'applied' => __('messages.orders.specs.applied'),
            'select' => __('messages.ui.select'),
            'lineBoards' => __('messages.orders.line_boards'),
            'pages' => __('messages.orders.pages_count'),
            'copies' => __('messages.orders.copies_count'),
            'boards' => __('messages.orders.boards_count'),
            'files' => __('messages.orders.files_count'),
            'money' => __('messages.ui.money'),
            'perBoard' => __('messages.orders.specs.per_board'),
            'summary' => __('messages.orders.summary'),
            'specsTitle' => __('messages.orders.sections.specs'),
            'pickupAt' => __('messages.orders.show.pickup_at'),
            'free' => __('messages.orders.delivery.free'),
            'couponApplied' => __('messages.orders.coupon.applied'),
            'checkData' => __('messages.js.check_data'),
            'connection' => __('messages.js.connection'),
        ],
    ];
    $defaultDestination = old('destination_type', $points->contains('id', $student->pickup_point_id) ? 'pickup_point' : ($address ? 'address' : 'pickup_point'));
    $paymentOptions = [];
    foreach (['cash' => 'ti-cash', 'instapay' => 'ti-building-bank', 'wallet' => 'ti-wallet'] as $method => $icon) {
        $subtitle = __('messages.orders.payment_hints.' . $method);
        if ($method === 'instapay' && $payment['instapay_number']) {
            $subtitle = $payment['instapay_number'] . ($payment['instapay_name'] ? ' · ' . $payment['instapay_name'] : '');
        } elseif ($method === 'wallet' && $payment['wallet_number']) {
            $subtitle = $payment['wallet_number'];
        }
        $paymentOptions[$method] = ['title' => __('messages.orders.payment_methods.' . $method), 'subtitle' => $subtitle, 'icon' => $icon];
    }
    // every point shows its delivery fee at the card's end ("Free" when 0)
    $pointOptions = $points->mapWithKeys(fn ($point) => [$point->id => [
        'title' => $point->name,
        'subtitle' => $point->address,
        'aside' => (float) $point->delivery_fee > 0 ? Str::money($point->delivery_fee) : __('messages.orders.delivery.free'),
        'icon' => 'ti-building',
    ]])->all();
    // times: value "HH:MM", label "1:30 PM"
    $timeOptions = collect($timeSlots)->mapWithKeys(fn ($slot) => [$slot => \Illuminate\Support\Carbon::createFromFormat('H:i', $slot)
        ->locale(app()->getLocale())->translatedFormat(__('messages.ui.formats.time'))])->all();
    $firstDate = $firstSlot->format('Y-m-d');
    $field = fn ($name) => 'address[' . $name . ']';
@endphp

@section('content')
    <form id="order-form" method="POST" action="{{ route('account.orders.store') }}" novalidate>
        @csrf
        <script type="application/json" id="order-config">@json($config)</script>
        <div data-form-errors></div>

        <div class="row g-3">
            <div class="col-12 col-lg-8">
                {{-- 1. Upload --}}
                <section class="st-panel order-step mb-3">
                    <div class="st-panel__header">
                        <h2 class="st-panel__title"><span class="order-step__num">1</span> {{ __('messages.orders.sections.upload') }}</h2>
                    </div>
                    <div class="st-panel__body" data-field="files">
                        <label class="order-drop" for="order-file-input" data-dropzone>
                            <i class="ti ti-cloud-upload order-drop__icon" aria-hidden="true"></i>
                            <span class="order-drop__text">
                                <span class="order-drop__title">{{ __('messages.orders.upload.drop') }}</span>
                                <span class="order-drop__hint">{{ __('messages.orders.upload.types', ['max' => $maxFileMb]) }}</span>
                            </span>
                            <span class="btn btn-dark order-drop__button"><i class="ti ti-file-plus"></i> {{ __('messages.orders.upload.choose') }}</span>
                        </label>
                        <input type="file" id="order-file-input" class="visually-hidden" multiple accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        <ul class="order-uploads" data-upload-list></ul>
                    </div>
                </section>

                {{-- 2. Specs per file + order extras --}}
                <section class="st-panel order-step mb-3">
                    <div class="st-panel__header">
                        <h2 class="st-panel__title"><span class="order-step__num">2</span> {{ __('messages.orders.sections.specs') }}
                            <span class="order-step__count" data-specs-count hidden></span></h2>
                    </div>
                    <div class="st-panel__body">
                        @if (empty($options['prices']))
                            <div class="alert alert-warning">{{ __('messages.orders.specs.no_options') }}</div>
                        @endif
                        <p class="text-muted mb-0" data-specs-empty>{{ __('messages.orders.specs.none') }}</p>
                        <div class="order-files" data-spec-list></div>

                        @if (!empty($options['order_extras']))
                            <div class="order-extras" data-field="order_extras">
                                <div class="form-label">{{ __('messages.orders.specs.order_extras') }}</div>
                                @foreach ($options['order_extras'] as $extra)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="order_extras[]" value="{{ $extra['id'] }}" id="order-extra-{{ $extra['id'] }}">
                                        <label class="form-check-label" for="order-extra-{{ $extra['id'] }}">{{ $extra['name'] }}
                                            <span class="text-muted">({{ __('messages.orders.specs.once', ['price' => Str::money($extra['price'])]) }})</span></label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                {{-- 3. Delivery --}}
                <section class="st-panel order-step mb-3">
                    <div class="st-panel__header">
                        <h2 class="st-panel__title"><span class="order-step__num">3</span> {{ __('messages.orders.sections.delivery') }}</h2>
                    </div>
                    <div class="st-panel__body">
                        <div class="row">
                            @include('layoutmodule::partials.choice-cards', ['name' => 'destination_type', 'label' => __('messages.orders.attributes.destination'), 'required' => true,
                                'value' => $defaultDestination, 'options' => [
                                    'pickup_point' => ['title' => __('messages.orders.destinations.pickup_point'), 'icon' => 'ti-building'],
                                    'address' => ['title' => __('messages.orders.destinations.address'), 'icon' => 'ti-truck-delivery'],
                                ]])

                            <div class="col-12" data-destination-panel="pickup_point">
                                <div class="row">
                                    @include('layoutmodule::partials.choice-cards', ['name' => 'pickup_point_id', 'label' => __('messages.orders.attributes.pickup_point'), 'required' => true,
                                        'value' => old('pickup_point_id', $student->pickup_point_id), 'options' => $pointOptions, 'empty' => __('messages.orders.delivery.no_points')])
                                </div>
                            </div>

                            <div class="col-12" data-destination-panel="address">
                                <div class="row">
                                    @include('layoutmodule::partials.field', ['name' => $field('label'), 'label' => __('messages.account.address_attributes.label'), 'value' => $address?->label,
                                        'hint' => __('messages.account.address_label_hint'), 'attrs' => 'maxlength=100'])
                                    @include('layoutmodule::partials.field', ['name' => $field('zone_id'), 'type' => 'select', 'label' => __('messages.account.address_attributes.zone_id'), 'required' => true,
                                        'value' => $address?->zone_id, 'options' => $zones, 'placeholder' => __('messages.account.zone_placeholder'), 'wrapperClass' => 'col-md-6'])
                                    @include('layoutmodule::partials.field', ['name' => $field('street'), 'label' => __('messages.account.address_attributes.street'), 'required' => true,
                                        'value' => $address?->street, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=address-line1 maxlength=255'])
                                    @include('layoutmodule::partials.field', ['name' => $field('building'), 'label' => __('messages.account.address_attributes.building'), 'value' => $address?->building, 'wrapperClass' => 'col-md-4', 'attrs' => 'maxlength=100'])
                                    @include('layoutmodule::partials.field', ['name' => $field('floor'), 'label' => __('messages.account.address_attributes.floor'), 'value' => $address?->floor, 'wrapperClass' => 'col-md-4', 'attrs' => 'maxlength=50'])
                                    @include('layoutmodule::partials.field', ['name' => $field('apartment'), 'label' => __('messages.account.address_attributes.apartment'), 'value' => $address?->apartment, 'wrapperClass' => 'col-md-4', 'attrs' => 'maxlength=50'])
                                    @include('layoutmodule::partials.field', ['name' => $field('landmark'), 'label' => __('messages.account.address_attributes.landmark'), 'value' => $address?->landmark,
                                        'hint' => __('messages.account.address_landmark_hint'), 'attrs' => 'maxlength=255'])
                                </div>
                            </div>

                            {{-- the nearest allowed slot is preselected; the date's hint is the human date (orders.js keeps it in step) --}}
                            @include('layoutmodule::partials.field', ['name' => 'delivery_date', 'type' => 'date', 'label' => __('messages.orders.attributes.delivery_date'), 'required' => true,
                                'value' => $firstDate, 'wrapperClass' => 'col-md-6', 'hint' => Str::shortDate($firstSlot),
                                'attrs' => 'min=' . $firstDate . ' max=' . $latest->format('Y-m-d')])
                            @include('layoutmodule::partials.field', ['name' => 'delivery_time', 'type' => 'select', 'label' => __('messages.orders.attributes.delivery_time'), 'required' => true,
                                'value' => $firstSlot->format('H:i'), 'options' => $timeOptions, 'placeholder' => __('messages.ui.select'), 'wrapperClass' => 'col-md-6',
                                'hint' => __('messages.orders.delivery.lead_hint', ['hours' => $leadHours])])
                            @include('layoutmodule::partials.field', ['name' => 'recipient_name', 'label' => __('messages.orders.attributes.recipient_name'), 'required' => true,
                                'value' => $student->name, 'wrapperClass' => 'col-md-6', 'attrs' => 'maxlength=255 autocomplete=name', 'hint' => __('messages.orders.delivery.recipient_hint')])
                            @include('layoutmodule::partials.field', ['name' => 'recipient_phone', 'type' => 'tel', 'label' => __('messages.orders.attributes.recipient_phone'), 'required' => true,
                                'value' => $student->phone, 'wrapperClass' => 'col-md-6', 'attrs' => 'dir=ltr inputmode=tel maxlength=20 autocomplete=tel'])
                            @include('layoutmodule::partials.field', ['name' => 'notes', 'type' => 'textarea', 'label' => __('messages.orders.attributes.notes'), 'rows' => 3, 'attrs' => 'maxlength=1000'])
                        </div>
                    </div>
                </section>

                {{-- 4. Payment --}}
                <section class="st-panel order-step mb-3">
                    <div class="st-panel__header">
                        <h2 class="st-panel__title"><span class="order-step__num">4</span> {{ __('messages.orders.sections.payment') }}</h2>
                    </div>
                    <div class="st-panel__body">
                        <div class="row">
                            @include('layoutmodule::partials.choice-cards', ['name' => 'payment_method', 'label' => __('messages.orders.attributes.payment_method'), 'required' => true,
                                'value' => old('payment_method', 'cash'), 'options' => $paymentOptions, 'columns' => 'col-12 col-md-4'])
                        </div>
                    </div>
                </section>
            </div>

            {{-- side column: the summary (sticky on desktop); on phones it sits after the sections --}}
            <div class="col-12 col-lg-4">
                <div class="order-side">
                    <aside class="st-panel order-summary" id="order-summary">
                        <div class="st-panel__header">
                            <h2 class="st-panel__title"><i class="ti ti-receipt"></i> {{ __('messages.orders.summary.title') }}</h2>
                        </div>
                        <div class="st-panel__body">
                            {{-- the choices so far (orders.js fills them from the form) --}}
                            <dl class="order-picks">
                                <div><dt>{{ __('messages.orders.summary.where') }}</dt><dd data-pick="destination"></dd></div>
                                <div><dt>{{ __('messages.orders.summary.when') }}</dt><dd data-pick="when"></dd></div>
                                <div><dt>{{ __('messages.orders.summary.payment') }}</dt><dd data-pick="payment"></dd></div>
                            </dl>

                            <div data-summary-rows class="order-totals-wrap">
                                <p class="text-muted small mb-0">{{ __('messages.orders.specs.none') }}</p>
                            </div>
                            <div class="order-summary__messages" data-summary-messages></div>

                            <div class="order-coupon" data-field="coupon_code">
                                <input type="hidden" name="coupon_code" value="" data-coupon-value>
                                <div class="input-group" data-coupon-entry>
                                    <input type="text" class="form-control order-coupon__input" placeholder="{{ __('messages.orders.coupon.placeholder') }}" maxlength="30" dir="ltr"
                                        data-coupon-input aria-label="{{ __('messages.orders.coupon.placeholder') }}" data-no-spaces>
                                    <button type="button" class="btn btn-outline-dark" data-coupon-apply>{{ __('messages.orders.coupon.apply') }}</button>
                                </div>
                                <div class="order-coupon__applied" data-coupon-applied hidden>
                                    <span><i class="ti ti-discount-check"></i> <span data-coupon-label></span></span>
                                    <button type="button" class="btn btn-link btn-sm text-danger p-0" data-coupon-remove>{{ __('messages.orders.coupon.remove') }}</button>
                                </div>
                                <div class="invalid-feedback d-block" data-coupon-error hidden></div>
                            </div>

                            <div class="d-none d-lg-block">
                                <button type="submit" class="btn btn-primary btn-lg w-100" data-submit disabled>
                                    <i class="ti ti-check"></i> {{ __('messages.orders.summary.confirm') }}
                                </button>
                                <p class="order-missing" data-missing role="status"></p>
                            </div>
                        </div>
                    </aside>

                </div>
            </div>
        </div>

        {{-- phones / tablets: fixed bottom bar --}}
        <div class="order-bar d-lg-none" data-order-bar>
            <div class="order-bar__details" data-bar-details hidden>
                <div data-summary-rows class="order-totals-wrap"></div>
            </div>
            <p class="order-missing order-bar__missing" data-missing role="status"></p>
            <div class="order-bar__main">
                <button type="button" class="order-bar__total" data-bar-toggle aria-expanded="false">
                    <span class="order-bar__label">{{ __('messages.orders.summary.total') }} <i class="ti ti-chevron-up"></i></span>
                    <span class="order-bar__amount" data-total>{{ Str::money(0) }}</span>
                </button>
                <button type="submit" class="btn btn-primary" data-submit disabled><i class="ti ti-check"></i> {{ __('messages.orders.summary.confirm') }}</button>
            </div>
        </div>
    </form>

    {{-- one file's specs (orders.js clones it per upload; __KEY__ = the file's key in files[...]) --}}
    <template id="order-file-template">
        <div class="order-file" data-file-key="__KEY__">
            <input type="hidden" name="files[__KEY__][uuid]" data-file-uuid>
            <div class="order-file__head">
                <div class="order-file__name"><i class="ti ti-file-type-pdf" data-file-icon aria-hidden="true"></i> <span data-file-name></span></div>
                <div class="order-file__actions">
                    <button type="button" class="btn btn-outline-dark btn-sm" data-apply-all hidden><i class="ti ti-copy"></i> {{ __('messages.orders.specs.apply_all') }}</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-file-remove aria-label="{{ __('messages.orders.upload.remove') }}"><i class="ti ti-trash"></i></button>
                </div>
            </div>
            {{-- one row from 768px: type, size, B&W | Color (only the available ones), copies --}}
            <div class="row g-2 g-md-3 order-file__specs" data-field="files.__KEY__.uuid">
                <div class="col-12 col-md" data-field="files.__KEY__.paper_type_id">
                    <label class="form-label" for="type-__KEY__">{{ __('messages.orders.attributes.paper_type') }} <span class="text-danger">*</span></label>
                    <select class="form-select" id="type-__KEY__" name="files[__KEY__][paper_type_id]" data-spec="paper_type_id"></select>
                </div>
                <div class="col-12 col-md" data-field="files.__KEY__.paper_size_id">
                    <label class="form-label" for="size-__KEY__">{{ __('messages.orders.attributes.paper_size') }} <span class="text-danger">*</span></label>
                    <select class="form-select" id="size-__KEY__" name="files[__KEY__][paper_size_id]" data-spec="paper_size_id"></select>
                </div>
                <div class="col-auto" data-field="files.__KEY__.color_mode">
                    <div class="form-label" id="color-label-__KEY__">{{ __('messages.orders.attributes.color_mode') }} <span class="text-danger">*</span></div>
                    <div class="btn-group order-seg" role="radiogroup" aria-labelledby="color-label-__KEY__">
                        @foreach (['bw', 'color'] as $mode)
                            <input type="radio" class="btn-check" name="files[__KEY__][color_mode]" id="color-__KEY__-{{ $mode }}" value="{{ $mode }}" autocomplete="off" data-color-mode>
                            <label class="btn btn-outline-dark" for="color-__KEY__-{{ $mode }}">{{ __('messages.orders.color_modes.' . $mode) }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-auto order-file__copies" data-field="files.__KEY__.copies">
                    <label class="form-label" for="copies-__KEY__">{{ __('messages.orders.attributes.copies') }} <span class="text-danger">*</span></label>
                    <div class="field-number"><input type="number" class="form-control" id="copies-__KEY__" name="files[__KEY__][copies]" value="1" min="1" max="500" step="1" inputmode="numeric" data-spec="copies"></div>
                </div>
            </div>
            {{-- bottom row: the file extras at the start; pages × copies = boards · price / board and the line total at the end --}}
            <div class="order-file__foot">
                @if (!empty($options['file_extras']))
                    <div class="order-file__extras" data-field="files.__KEY__.extras">
                        @foreach ($options['file_extras'] as $extra)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="files[__KEY__][extras][]" value="{{ $extra['id'] }}" id="extra-__KEY__-{{ $extra['id'] }}" data-spec-extra>
                                <label class="form-check-label" for="extra-__KEY__-{{ $extra['id'] }}">{{ $extra['name'] }}
                                    <span class="text-muted">(+{{ __('messages.orders.specs.per_board', ['price' => Str::money($extra['price'])]) }})</span></label>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="order-file__calc">
                    <span data-file-boards></span>
                    <strong class="order-file__price" data-file-price></strong>
                </div>
            </div>
        </div>
    </template>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/orders.js') }}?v={{ filemtime(public_path('assets/js/orders.js')) }}"></script>
@endpush
