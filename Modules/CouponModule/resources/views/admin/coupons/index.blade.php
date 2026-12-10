@extends('layoutmodule::admin.main')

@section('title', __('coupons.title'))

@section('actions')
    <a href="{{ route('admin.coupons.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('coupons.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="coupons-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('coupons.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('coupons.attributes.status') }}">
                <option value="">{{ __('coupons.all_statuses') }}</option>
                @foreach (__('coupons.statuses') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select name="type" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('coupons.attributes.type') }}">
                <option value="">{{ __('coupons.all_types') }}</option>
                @foreach (__('coupons.types') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.coupons.data') }}"
                data-filters="#coupons-filters" data-order='[[0, "asc"]]' data-empty="{{ __('coupons.empty') }}">
                <thead>
                    <tr>
                        <th data-data="code_html" data-name="code">{{ __('coupons.attributes.code') }}</th>
                        <th data-data="discount_text" data-orderable="false">{{ __('coupons.attributes.discount') }}</th>
                        <th data-data="uses_text" data-name="usages_count">{{ __('coupons.attributes.uses') }}</th>
                        <th data-data="dates_text" data-name="expires_at">{{ __('coupons.attributes.valid') }}</th>
                        <th data-data="status_html" data-orderable="false" data-fit>{{ __('coupons.attributes.status') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('coupons.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
