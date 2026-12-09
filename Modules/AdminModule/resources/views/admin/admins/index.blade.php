@extends('layoutmodule::admin.main')

@section('title', __('messages.admins.title'))

@section('actions')
    <a href="{{ route('admin.admins.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.admins.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="admins-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.admins.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}">
                <option value="">{{ __('messages.ui.all') }}</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.admins.data') }}"
                data-filters="#admins-filters" data-order='[[0, "asc"]]' data-empty="{{ __('messages.admins.empty') }}">
                <thead>
                    <tr>
                        <th data-data="name" data-name="name">{{ __('messages.admins.attributes.name') }}</th>
                        <th data-data="email" data-name="email">{{ __('messages.admins.attributes.email') }}</th>
                        <th data-data="phone">{{ __('messages.admins.attributes.phone') }}</th>
                        <th data-data="role">{{ __('messages.admins.attributes.role') }}</th>
                        <th data-data="status_html" data-fit>{{ __('messages.admins.attributes.status') }}</th>
                        <th data-data="created" data-name="created_at">{{ __('messages.ui.created_at') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
