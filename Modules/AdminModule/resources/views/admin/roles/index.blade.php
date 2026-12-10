@extends('layoutmodule::admin.main')

@section('title', __('roles.title'))

@section('actions')
    <a href="{{ route('admin.roles.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('roles.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="roles-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('roles.search') }}" autocomplete="off">
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.roles.data') }}"
                data-filters="#roles-filters" data-order='[[0, "asc"]]' data-empty="{{ __('roles.empty') }}">
                <thead>
                    <tr>
                        <th data-data="name" data-name="name">{{ __('roles.attributes.name') }}</th>
                        <th data-data="permissions_html">{{ __('roles.permissions') }}</th>
                        <th data-data="users_count" data-name="users_count">{{ __('roles.users_count') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
