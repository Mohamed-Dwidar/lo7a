@extends('layoutmodule::student.main')

@section('title', __('messages.account.password_title'))

@section('content')
    <div class="row">
        <div class="col-12 col-lg-7 col-xl-6">
            <div class="st-panel">
                <div class="st-panel__body">
                    <form method="POST" action="{{ route('account.password.update') }}" class="row">
                        @csrf
                        @method('PUT')
                        @include('layoutmodule::partials.field', ['name' => 'current_password', 'type' => 'password', 'label' => __('messages.account.password_attributes.current_password'), 'required' => true, 'attrs' => 'autocomplete=current-password'])
                        @include('layoutmodule::partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('messages.account.password_attributes.password'), 'required' => true,
                            'hint' => __('messages.account.password_hint'), 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password minlength=8'])
                        @include('layoutmodule::partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('messages.account.password_attributes.password_confirmation'), 'required' => true, 'wrapperClass' => 'col-md-6', 'attrs' => 'autocomplete=new-password'])
                        <div class="col-12">
                            @include('layoutmodule::partials.form-actions', ['cancel' => route('account.profile.show')])
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
