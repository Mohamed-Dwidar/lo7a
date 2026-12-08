@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.roles.edit', ['name' => $role->name]))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.roles.update', $role->id) }}" data-ajax data-row="{{ $role->id }}" @unless (request()->ajax()) class="card-body" @endunless
        data-confirm="{{ __('messages.roles.confirm_save') }}"
        data-confirm-title="{{ __('messages.roles.confirm_save_title') }}"
        data-confirm-button="{{ __('messages.ui.save') }}"
        data-confirm-variant="success">
        @csrf
        @method('PUT')

        @include('adminmodule::admin.roles.partials.form', ['role' => $role])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.roles.index')])
    </form>
@endsection
