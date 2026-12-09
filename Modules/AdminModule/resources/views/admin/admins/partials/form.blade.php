{{-- Admin create / edit fields. $admin is null on create. Rows by meaning (01-overview "Forms"): name, email, phone, password pair, role + status. --}}
@php($user = $admin?->user)
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.admins.attributes.name'), 'required' => true, 'value' => $admin?->name, 'attrs' => 'autofocus'])
    @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('messages.admins.attributes.email'), 'required' => true, 'value' => $user?->email, 'attrs' => 'dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('messages.admins.attributes.phone'), 'value' => $admin?->phone, 'attrs' => 'dir=ltr'])
    @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('messages.admins.attributes.password'), 'required' => !$admin,
        'hint' => $admin ? __('messages.admins.password_hint') : null, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
    @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('messages.admins.attributes.password_confirmation'), 'required' => !$admin,
        'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
    @include('layoutmodule::partials.field', ['name' => 'role', 'type' => 'select', 'label' => __('messages.admins.attributes.role'), 'required' => true,
        'options' => $roles, 'placeholder' => __('messages.ui.select'), 'value' => $user?->roles->first()?->name, 'wrapperClass' => 'col-md-6'])
    @include('layoutmodule::partials.field', ['name' => 'status', 'type' => 'select', 'label' => __('messages.admins.attributes.status'), 'required' => true,
        'options' => $statuses, 'value' => $admin?->status ?? 'active', 'wrapperClass' => 'col-md-6', 'narrow' => true])
</div>
