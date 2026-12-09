@extends('layoutmodule::admin.main')

@section('title', __('messages.paper_sizes.title'))

@section('actions')
    <a href="{{ route('admin.paper_sizes.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.paper_sizes.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="paper-sizes-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.paper_sizes.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.paper_sizes.attributes.is_active') }}">
                <option value="">{{ __('messages.ui.all') }}</option>
                <option value="active">{{ __('messages.ui.status.active') }}</option>
                <option value="inactive">{{ __('messages.ui.status.inactive') }}</option>
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.paper_sizes.data') }}" data-reorder="{{ route('admin.paper_sizes.reorder') }}"
                data-filters="#paper-sizes-filters" data-empty="{{ __('messages.paper_sizes.empty') }}">
                <thead>
                    <tr>
                        <th data-reorder-handle></th>
                        <th data-data="name" data-name="name">{{ __('messages.paper_sizes.attributes.name') }}</th>
                        <th data-data="dimensions" data-orderable="false">{{ __('messages.paper_sizes.dimensions') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('messages.paper_sizes.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets', ['reorder' => true])
