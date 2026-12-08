@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.admins.edit', ['name' => $admin->name]))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.admins.update', $admin->id) }}" data-ajax data-row="{{ $admin->id }}" @unless (request()->ajax()) class="card-body" @endunless
        data-confirm="{{ __('messages.admins.confirm_save', ['name' => $admin->name]) }}"
        data-confirm-title="{{ __('messages.admins.confirm_save_title') }}"
        data-confirm-button="{{ __('messages.ui.save') }}"
        data-confirm-variant="success">
        @csrf
        @method('PUT')

        @include('adminmodule::admin.admins.partials.form', ['admin' => $admin])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.admins.index')])
    </form>
@endsection
