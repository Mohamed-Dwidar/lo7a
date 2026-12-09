{{-- Pickup point create / edit fields. $point is null on create. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.pickup_points.attributes.name'), 'required' => true, 'value' => $point?->name, 'wrapperClass' => 'col-md-6', 'attrs' => 'autofocus maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'address', 'label' => __('messages.pickup_points.attributes.address'), 'required' => true, 'value' => $point?->address, 'wrapperClass' => 'col-md-6', 'attrs' => 'maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'delivery_fee', 'type' => 'number', 'label' => __('messages.pickup_points.attributes.delivery_fee'), 'required' => true,
        'value' => $point?->delivery_fee ?? 0, 'wrapperClass' => 'col-md-6', 'hint' => __('messages.pickup_points.delivery_fee_hint'), 'attrs' => 'step=0.01 min=0 dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'notes', 'type' => 'textarea', 'label' => __('messages.pickup_points.attributes.notes'), 'value' => $point?->notes, 'hint' => __('messages.pickup_points.notes_hint'), 'attrs' => 'maxlength=2000'])
    @include('layoutmodule::partials.field', ['name' => 'lat', 'type' => 'number', 'label' => __('messages.pickup_points.attributes.lat'), 'value' => $point?->lat, 'wrapperClass' => 'col-6', 'attrs' => 'step=any dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'lng', 'type' => 'number', 'label' => __('messages.pickup_points.attributes.lng'), 'value' => $point?->lng, 'wrapperClass' => 'col-6', 'attrs' => 'step=any dir=ltr'])
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('messages.pickup_points.attributes.is_active'), 'checked' => $point?->is_active ?? true,
        'hint' => __('messages.pickup_points.active_hint')])
</div>
