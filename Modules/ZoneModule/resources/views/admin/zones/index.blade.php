@extends('layoutmodule::admin.main')

@section('title', __('messages.zones.title'))

@section('actions')
    <a href="{{ route('admin.zones.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.zones.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="zones-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.zones.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.zones.attributes.is_active') }}">
                <option value="">{{ __('messages.ui.all') }}</option>
                <option value="active">{{ __('messages.ui.status.active') }}</option>
                <option value="inactive">{{ __('messages.ui.status.inactive') }}</option>
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.zones.data') }}" data-reorder="{{ route('admin.zones.reorder') }}"
                data-filters="#zones-filters" data-empty="{{ __('messages.zones.empty') }}">
                <thead>
                    <tr>
                        <th data-reorder-handle></th>
                        <th data-data="name" data-name="name">{{ __('messages.zones.attributes.name') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('messages.zones.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets', ['reorder' => true])
