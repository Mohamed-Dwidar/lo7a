{{-- Coupon create / edit fields. $coupon is null on create. $locked: the fields that can't change any more (code, type, value
     once the coupon has uses): shown as text. Rows: Code + Generate · Type + Value + Max · Min order + Usage limit + Per student
     · Starts + Expires · Notes · First order only + Active. --}}
@php
    $isLocked = in_array('code', $locked, true);
    $type = $isLocked ? $coupon->type : old('type', $coupon?->type ?? 'percent');
    $percentOnly = $isLocked ? '' : 'data-show-if="type=percent"';
@endphp
<div class="row">
    @if ($isLocked)
        <div class="col-12">
            <div class="alert alert-info py-2">{{ __('messages.coupons.locked_hint') }}</div>
        </div>
        <dl class="col-12 row mb-3">
            <dt class="col-sm-4">{{ __('messages.coupons.attributes.code') }}</dt>
            <dd class="col-sm-8" dir="ltr">{{ $coupon->code }}</dd>
            <dt class="col-sm-4">{{ __('messages.coupons.attributes.discount') }}</dt>
            <dd class="col-sm-8 mb-0">{{ $discountText }}</dd>
        </dl>
    @else
        {{-- the code with its Generate button (custom.js data-generate-code) --}}
        <div data-field="code" class="col-12 mb-3">
            <label for="field-code" class="{{ config('layoutmodule.form.label') }}">{{ __('messages.coupons.attributes.code') }} <span class="text-danger">*</span></label>
            <div class="input-group coupon-code">
                <input type="text" name="code" id="field-code" class="{{ config('layoutmodule.form.input') }} text-uppercase" value="{{ old('code', $coupon?->code) }}"
                    required maxlength="30" dir="ltr" autocomplete="off" autofocus data-no-spaces>
                <button type="button" class="btn btn-outline-secondary" data-generate-code="#field-code" data-length="5"><i class="ti ti-refresh"></i> {{ __('messages.coupons.generate') }}</button>
            </div>
            <div class="{{ config('layoutmodule.form.hint') }}">{{ __('messages.coupons.code_hint') }}</div>
        </div>

        {{-- what the discount is --}}
        @include('layoutmodule::partials.field', ['name' => 'type', 'type' => 'select', 'label' => __('messages.coupons.attributes.type'), 'required' => true,
            'value' => $type, 'options' => __('messages.coupons.types'), 'wrapperClass' => 'col-md-4'])
        @include('layoutmodule::partials.field', ['name' => 'value', 'type' => 'number', 'label' => __('messages.coupons.attributes.value'), 'required' => true,
            'value' => $coupon?->value, 'wrapperClass' => 'col-md-4', 'attrs' => 'step=0.01 min=0.01 dir=ltr',
            'addon' => [__('messages.ui.units.percent') => 'data-show-if="type=percent"', __('messages.ui.currency') => 'data-show-if="type=fixed"']])
    @endif
    @if ($type === 'percent' || ! $isLocked)
        @include('layoutmodule::partials.field', ['name' => 'max_discount', 'type' => 'number', 'label' => __('messages.coupons.attributes.max_discount'), 'money' => true,
            'value' => $coupon?->max_discount, 'wrapperClass' => 'col-md-4', 'wrapperAttrs' => $percentOnly, 'hint' => __('messages.coupons.no_cap_hint'), 'attrs' => 'step=0.01 min=0.01 dir=ltr'])
    @endif

    {{-- when it can be used --}}
    @include('layoutmodule::partials.field', ['name' => 'min_order_amount', 'type' => 'number', 'label' => __('messages.coupons.attributes.min_order_amount'), 'money' => true,
        'value' => $coupon?->min_order_amount, 'wrapperClass' => 'col-md-4', 'hint' => __('messages.coupons.min_order_hint'), 'attrs' => 'step=0.01 min=0 dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'usage_limit', 'type' => 'number', 'label' => __('messages.coupons.attributes.usage_limit'),
        'value' => $coupon?->usage_limit, 'wrapperClass' => 'col-md-4', 'hint' => __('messages.coupons.unlimited_hint'), 'attrs' => 'step=1 min=1 dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'per_student_limit', 'type' => 'number', 'label' => __('messages.coupons.attributes.per_student_limit'),
        'value' => $coupon ? $coupon->per_student_limit : 1, 'wrapperClass' => 'col-md-4', 'hint' => __('messages.coupons.unlimited_hint'), 'attrs' => 'step=1 min=1 dir=ltr'])

    @include('layoutmodule::partials.field', ['name' => 'starts_at', 'type' => 'date', 'label' => __('messages.coupons.attributes.starts_at'),
        'value' => $coupon?->starts_at?->format('Y-m-d'), 'wrapperClass' => 'col-md-6', 'attrs' => 'dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'expires_at', 'type' => 'date', 'label' => __('messages.coupons.attributes.expires_at'),
        'value' => $coupon?->expires_at?->format('Y-m-d'), 'wrapperClass' => 'col-md-6', 'hint' => __('messages.coupons.expires_hint'), 'attrs' => 'dir=ltr'])

    @include('layoutmodule::partials.field', ['name' => 'notes', 'type' => 'textarea', 'label' => __('messages.coupons.attributes.notes'),
        'value' => $coupon?->notes, 'hint' => __('messages.coupons.notes_hint'), 'attrs' => 'maxlength=1000'])

    @include('layoutmodule::partials.checkbox', ['name' => 'first_order_only', 'label' => __('messages.coupons.attributes.first_order_only'),
        'checked' => $coupon?->first_order_only ?? false, 'wrapperClass' => 'col-md-6'])
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('messages.coupons.attributes.is_active'),
        'checked' => $coupon?->is_active ?? true, 'wrapperClass' => 'col-md-6'])
</div>
