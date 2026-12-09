@extends('layoutmodule::admin.main')

@section('title', __('messages.pickup_points.title'))

@section('actions')
    <a href="{{ route('admin.pickup_points.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.pickup_points.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="pickup-points-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.pickup_points.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.pickup_points.attributes.is_active') }}">
                <option value="">{{ __('messages.ui.all') }}</option>
                <option value="active">{{ __('messages.ui.status.active') }}</option>
                <option value="inactive">{{ __('messages.ui.status.inactive') }}</option>
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.pickup_points.data') }}" data-reorder="{{ route('admin.pickup_points.reorder') }}"
                data-filters="#pickup-points-filters" data-empty="{{ __('messages.pickup_points.empty') }}">
                <thead>
                    <tr>
                        <th data-reorder-handle></th>
                        <th data-data="name" data-name="name">{{ __('messages.pickup_points.attributes.name') }}</th>
                        <th data-data="address" data-name="address">{{ __('messages.pickup_points.attributes.address') }}</th>
                        <th data-data="delivery_fee" data-name="delivery_fee">{{ __('messages.pickup_points.attributes.delivery_fee') }}</th>
                        <th data-data="notes" data-name="notes" data-orderable="false" class="text-wrap">{{ __('messages.pickup_points.attributes.notes') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('messages.pickup_points.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets', ['reorder' => true])
