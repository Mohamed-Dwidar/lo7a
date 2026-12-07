{{-- Role create / edit fields. $role is null on create. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('adminmodule::roles.attributes.name'), 'required' => true, 'value' => $role?->name, 'wrapperClass' => 'col-md-6', 'attrs' => 'autofocus'])
    @include('layoutmodule::partials.checkbox-list', ['name' => 'permissions', 'label' => __('adminmodule::roles.permissions'),
        'options' => $permissions, 'checked' => $role ? $role->permissions->pluck('name')->all() : []])
</div>
