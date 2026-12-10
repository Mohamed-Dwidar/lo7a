@extends('layoutmodule::admin.main')

{{-- My account of the logged in admin ($user, $admin): Profile | Password, then Order alerts (can:orders). Each card saves alone (ajax). --}}
@section('title', __('ui.my_account'))

@section('content')
    <div class="order-page">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="order-section__head"><h5 class="order-section__title">{{ __('admin_account.profile') }}</h5></div>
                    <form method="POST" action="{{ route('admin.account.profile') }}" data-ajax class="card-body">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('admins.attributes.name'), 'required' => true, 'value' => $admin->name, 'attrs' => 'autocomplete=name'])
                            @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('admins.attributes.phone'), 'value' => $admin->phone, 'attrs' => 'dir=ltr autocomplete=tel'])
                            @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('admins.attributes.email'), 'required' => true, 'value' => $user->email, 'attrs' => 'dir=ltr autocomplete=username'])
                            @include('layoutmodule::partials.field', ['name' => 'email_password', 'type' => 'password', 'label' => __('admin_account.attributes.current_password'),
                                'hint' => __('admin_account.email_password_hint'), 'attrs' => 'autocomplete=current-password'])
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('ui.save') }}</button>
                    </form>
                </section>
            </div>
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="order-section__head"><h5 class="order-section__title">{{ __('admin_account.password') }}</h5></div>
                    <form method="POST" action="{{ route('admin.account.password') }}" data-ajax class="card-body">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            @include('layoutmodule::partials.field', ['name' => 'current_password', 'type' => 'password', 'label' => __('admin_account.attributes.current_password'), 'required' => true, 'attrs' => 'autocomplete=current-password'])
                            @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('admin_account.attributes.password'), 'required' => true,
                                'hint' => __('admin_account.password_hint'), 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password minlength=8'])
                            @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('admin_account.attributes.password_confirmation'), 'required' => true,
                                'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('admin_account.change_password') }}</button>
                    </form>
                </section>
            </div>
        </div>

        @can('orders')
            @include('ordermodule::admin.orders.partials.alert-card')
        @endcan
    </div>
@endsection
