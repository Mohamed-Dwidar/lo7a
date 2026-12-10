{{-- Role create / edit fields. $role is null on create. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('roles.attributes.name'), 'required' => true, 'value' => $role?->name, 'attrs' => 'autofocus'])
    @include('layoutmodule::partials.checkbox-list', ['name' => 'permissions', 'label' => __('roles.permissions'),
        'options' => $permissions, 'checked' => $role ? $role->permissions->pluck('name')->all() : []])
</div>
