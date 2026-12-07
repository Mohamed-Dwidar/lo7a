@extends('layoutmodule::admin.main')

@section('title', __('adminmodule::admins.title'))

@section('actions')
    <a href="{{ route('admin.admins.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('adminmodule::admins.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="admins-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('adminmodule::admins.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}">
                <option value="">{{ __('layoutmodule::ui.all') }}</option>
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
                data-filters="#admins-filters" data-order='[[0, "asc"]]' data-empty="{{ __('adminmodule::admins.empty') }}">
                <thead>
                    <tr>
                        <th data-data="name" data-name="name">{{ __('adminmodule::admins.attributes.name') }}</th>
                        <th data-data="email" data-name="email">{{ __('adminmodule::admins.attributes.email') }}</th>
                        <th data-data="phone">{{ __('adminmodule::admins.attributes.phone') }}</th>
                        <th data-data="role">{{ __('adminmodule::admins.attributes.role') }}</th>
                        <th data-data="status_html">{{ __('adminmodule::admins.attributes.status') }}</th>
                        <th data-data="created" data-name="created_at">{{ __('layoutmodule::ui.created_at') }}</th>
                        <th data-data="actions"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
