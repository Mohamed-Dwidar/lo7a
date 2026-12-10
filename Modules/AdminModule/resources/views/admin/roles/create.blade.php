@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('roles.add'))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.roles.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless
        data-confirm="{{ __('roles.confirm_create') }}"
        data-confirm-title="{{ __('roles.confirm_create_title') }}"
        data-confirm-button="{{ __('ui.add') }}"
        data-confirm-variant="success">
        @csrf

        @include('adminmodule::admin.roles.partials.form', ['role' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.roles.index')])
    </form>
@endsection
