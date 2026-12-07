@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('adminmodule::admins.add'))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.admins.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless
        data-confirm="{{ __('adminmodule::admins.confirm_create') }}"
        data-confirm-title="{{ __('adminmodule::admins.confirm_create_title') }}"
        data-confirm-button="{{ __('layoutmodule::ui.add') }}"
        data-confirm-variant="success">
        @csrf

        @include('adminmodule::admin.admins.partials.form', ['admin' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.admins.index')])
    </form>
@endsection
