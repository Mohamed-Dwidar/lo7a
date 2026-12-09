@extends('layoutmodule::student.main')

@section('title', __('messages.account.address_title'))

@section('content')
    <div class="st-panel">
        <div class="st-panel__body">
            <p class="text-muted">{{ __('messages.account.address_help') }}</p>
            <form method="POST" action="{{ route('account.address.update') }}" class="row">
                @csrf
                @method('PUT')
                @include('layoutmodule::partials.field', ['name' => 'label', 'label' => __('messages.account.address_attributes.label'), 'value' => $address?->label, 'wrapperClass' => 'col-md-6',
                    'hint' => __('messages.account.address_label_hint'), 'attrs' => 'maxlength=100'])
                @include('layoutmodule::partials.field', ['name' => 'zone_id', 'type' => 'select', 'label' => __('messages.account.address_attributes.zone_id'), 'required' => true,
                    'value' => $address?->zone_id, 'options' => $zones, 'placeholder' => __('messages.account.zone_placeholder'), 'wrapperClass' => 'col-md-6',
                    'hint' => $zones ? null : __('messages.account.no_zones')])
                @include('layoutmodule::partials.field', ['name' => 'street', 'label' => __('messages.account.address_attributes.street'), 'required' => true, 'value' => $address?->street, 'attrs' => 'autocomplete=address-line1 maxlength=255'])
                @include('layoutmodule::partials.field', ['name' => 'building', 'label' => __('messages.account.address_attributes.building'), 'value' => $address?->building, 'wrapperClass' => 'col-12 col-sm-4', 'attrs' => 'maxlength=100'])
                @include('layoutmodule::partials.field', ['name' => 'floor', 'label' => __('messages.account.address_attributes.floor'), 'value' => $address?->floor, 'wrapperClass' => 'col-6 col-sm-4', 'attrs' => 'maxlength=50'])
                @include('layoutmodule::partials.field', ['name' => 'apartment', 'label' => __('messages.account.address_attributes.apartment'), 'value' => $address?->apartment, 'wrapperClass' => 'col-6 col-sm-4', 'attrs' => 'maxlength=50'])
                @include('layoutmodule::partials.field', ['name' => 'landmark', 'label' => __('messages.account.address_attributes.landmark'), 'value' => $address?->landmark,
                    'hint' => __('messages.account.address_landmark_hint'), 'attrs' => 'maxlength=255'])
                <div class="col-12">
                    @include('layoutmodule::partials.form-actions', ['cancel' => route('account.profile.show')])
                </div>
            </form>
        </div>
    </div>
@endsection
