{{-- Paper type create / edit fields. $paperType is null on create. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.paper_types.attributes.name'), 'required' => true, 'value' => $paperType?->name, 'attrs' => 'autofocus maxlength=255'])
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('messages.paper_types.attributes.is_active'), 'checked' => $paperType?->is_active ?? true,
        'hint' => __('messages.paper_types.active_hint')])
</div>
