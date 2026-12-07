{{-- Admin create / edit fields. $admin is null on create. --}}
@php($user = $admin?->user)
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('adminmodule::admins.attributes.name'), 'required' => true, 'value' => $admin?->name, 'wrapperClass' => 'col-md-6', 'attrs' => 'autofocus'])
    @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('adminmodule::admins.attributes.email'), 'required' => true, 'value' => $user?->email, 'wrapperClass' => 'col-md-6', 'attrs' => 'dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('adminmodule::admins.attributes.phone'), 'value' => $admin?->phone, 'wrapperClass' => 'col-md-6', 'attrs' => 'dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'role', 'type' => 'select', 'label' => __('adminmodule::admins.attributes.role'), 'required' => true,
        'options' => $roles, 'placeholder' => __('layoutmodule::ui.select'), 'value' => $user?->roles->first()?->name, 'wrapperClass' => 'col-md-6'])
    @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('adminmodule::admins.attributes.password'), 'required' => !$admin,
        'hint' => $admin ? __('adminmodule::admins.password_hint') : null, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
    @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('adminmodule::admins.attributes.password_confirmation'), 'required' => !$admin,
        'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
    @include('layoutmodule::partials.field', ['name' => 'status', 'type' => 'select', 'label' => __('adminmodule::admins.attributes.status'), 'required' => true,
        'options' => $statuses, 'value' => $admin?->status ?? 'active', 'wrapperClass' => 'col-md-6'])
</div>
