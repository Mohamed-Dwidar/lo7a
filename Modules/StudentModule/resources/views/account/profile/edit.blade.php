@extends('layoutmodule::student.main')

@section('title', __('messages.account.edit_profile'))

@section('content')
    <div class="st-panel">
        <div class="st-panel__body">
            <form method="POST" action="{{ route('account.profile.update') }}" class="row">
                @csrf
                @method('PUT')
                @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.auth.attributes.name'), 'required' => true, 'value' => $student->name, 'attrs' => 'autocomplete=name maxlength=255'])
                @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('messages.auth.attributes.email'), 'required' => true, 'value' => $student->user->email, 'attrs' => 'dir=ltr autocomplete=email maxlength=255'])
                @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('messages.auth.attributes.phone'), 'required' => true, 'value' => $student->phone,
                    'hint' => __('messages.account.phone_hint'), 'attrs' => 'dir=ltr autocomplete=tel inputmode=numeric placeholder=01xxxxxxxxx maxlength=13'])
                @include('studentmodule::partials.college', ['student' => $student])
                <div class="col-12">
                    @include('layoutmodule::partials.form-actions', ['cancel' => route('account.profile.show')])
                </div>
            </form>
        </div>
    </div>
@endsection
