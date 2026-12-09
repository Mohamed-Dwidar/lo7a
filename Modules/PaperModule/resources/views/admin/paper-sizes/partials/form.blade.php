{{-- Paper size create / edit fields. $paperSize is null on create. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.paper_sizes.attributes.name'), 'required' => true, 'value' => $paperSize?->name, 'attrs' => 'autofocus maxlength=50'])
    @include('layoutmodule::partials.field', ['name' => 'width_mm', 'type' => 'number', 'label' => __('messages.paper_sizes.attributes.width_mm'), 'value' => $paperSize?->width_mm, 'wrapperClass' => 'col-md-6', 'addon' => __('messages.ui.units.mm'), 'attrs' => 'step=1 min=1 max=10000 dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'height_mm', 'type' => 'number', 'label' => __('messages.paper_sizes.attributes.height_mm'), 'value' => $paperSize?->height_mm, 'wrapperClass' => 'col-md-6', 'addon' => __('messages.ui.units.mm'), 'attrs' => 'step=1 min=1 max=10000 dir=ltr'])
    @include('layoutmodule::partials.checkbox', ['name' => 'is_active', 'label' => __('messages.paper_sizes.attributes.is_active'), 'checked' => $paperSize?->is_active ?? true,
        'hint' => __('messages.paper_sizes.active_hint')])
</div>
