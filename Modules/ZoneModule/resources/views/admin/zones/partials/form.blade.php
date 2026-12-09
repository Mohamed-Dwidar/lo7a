{{-- Zone create / edit fields. $zone is null on create. No delivery fee: it comes from the settings and is hidden for now. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.zones.attributes.name'), 'required' => true, 'value' => $zone?->name, 'attrs' => 'autofocus maxlength=255'])
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('messages.zones.attributes.is_active'), 'checked' => $zone?->is_active ?? true,
        'hint' => __('messages.zones.active_hint')])
</div>
