{{-- Extra create / edit fields. $extra is null on create. $canEditAll = super-admin: name, applies to and delivery fee are
     shown only to them; an admin with `pricing` sees those as text and edits the price and active only. --}}
<div class="row">
    @if ($canEditAll)
        @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.extras.attributes.name'), 'required' => true, 'value' => $extra?->name, 'wrapperClass' => 'col-md-6', 'attrs' => 'autofocus maxlength=255'])
        @include('layoutmodule::partials.field', ['name' => 'applies_to', 'type' => 'select', 'label' => __('messages.extras.attributes.applies_to'), 'required' => true,
            'value' => $extra?->applies_to ?? 'file', 'options' => __('messages.extras.applies_to'), 'wrapperClass' => 'col-md-6', 'hint' => __('messages.extras.applies_to_hint')])
    @else
        <dl class="col-12 row mb-3">
            <dt class="col-sm-4">{{ __('messages.extras.attributes.name') }}</dt>
            <dd class="col-sm-8">{{ $extra->name }}</dd>
            <dt class="col-sm-4">{{ __('messages.extras.attributes.applies_to') }}</dt>
            <dd class="col-sm-8">{{ __('messages.extras.applies_to.' . $extra->applies_to) }}</dd>
            <dt class="col-sm-4">{{ __('messages.extras.attributes.delivery_fee') }}</dt>
            <dd class="col-sm-8 mb-0">{{ Str::money($extra->delivery_fee) }}</dd>
        </dl>
    @endif
    @include('layoutmodule::partials.field', ['name' => 'price', 'type' => 'number', 'label' => __('messages.extras.attributes.price'), 'required' => true,
        'value' => $extra?->price, 'wrapperClass' => 'col-md-6', 'attrs' => 'step=0.01 min=0 dir=ltr' . ($canEditAll ? '' : ' autofocus')])
    @if ($canEditAll)
        @include('layoutmodule::partials.field', ['name' => 'delivery_fee', 'type' => 'number', 'label' => __('messages.extras.attributes.delivery_fee'), 'required' => true,
            'value' => $extra?->delivery_fee ?? 0, 'wrapperClass' => 'col-md-6', 'hint' => __('messages.extras.delivery_fee_hint'), 'attrs' => 'step=0.01 min=0 dir=ltr'])
    @endif
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('messages.extras.attributes.is_active'), 'checked' => $extra?->is_active ?? true,
        'hint' => __('messages.extras.active_hint')])
</div>
