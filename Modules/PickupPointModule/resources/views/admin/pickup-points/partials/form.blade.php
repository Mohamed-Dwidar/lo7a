{{-- Pickup point create / edit fields. $point is null on create. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('pickup_points.attributes.name'), 'required' => true, 'value' => $point?->name, 'attrs' => 'autofocus maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'address', 'label' => __('pickup_points.attributes.address'), 'required' => true, 'value' => $point?->address, 'attrs' => 'maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'delivery_fee', 'type' => 'number', 'label' => __('pickup_points.attributes.delivery_fee'), 'required' => true, 'money' => true,
        'value' => $point?->delivery_fee ?? 0, 'hint' => __('pickup_points.delivery_fee_hint'), 'attrs' => 'step=0.01 min=0 dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'lat', 'type' => 'number', 'label' => __('pickup_points.attributes.lat'), 'value' => $point?->lat, 'wrapperClass' => 'col-md-6', 'attrs' => 'step=any dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'lng', 'type' => 'number', 'label' => __('pickup_points.attributes.lng'), 'value' => $point?->lng, 'wrapperClass' => 'col-md-6', 'attrs' => 'step=any dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'notes', 'type' => 'textarea', 'label' => __('pickup_points.attributes.notes'), 'value' => $point?->notes, 'hint' => __('pickup_points.notes_hint'), 'attrs' => 'maxlength=2000'])
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('pickup_points.attributes.is_active'), 'checked' => $point?->is_active ?? true,
        'hint' => __('pickup_points.active_hint')])
</div>
