@extends('layoutmodule::admin.main')

@section('title', __('messages.coupons.title'))

@section('actions')
    <a href="{{ route('admin.coupons.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.coupons.add') }}</a>
@endsection

@section('content')
    <div class="card-header">
        <form id="coupons-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.coupons.search') }}" autocomplete="off">
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.coupons.attributes.status') }}">
                <option value="">{{ __('messages.coupons.all_statuses') }}</option>
                @foreach (__('messages.coupons.statuses') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select name="type" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.coupons.attributes.type') }}">
                <option value="">{{ __('messages.coupons.all_types') }}</option>
                @foreach (__('messages.coupons.types') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.coupons.data') }}"
                data-filters="#coupons-filters" data-order='[[0, "asc"]]' data-empty="{{ __('messages.coupons.empty') }}">
                <thead>
                    <tr>
                        <th data-data="code_html" data-name="code">{{ __('messages.coupons.attributes.code') }}</th>
                        <th data-data="discount_text" data-orderable="false">{{ __('messages.coupons.attributes.discount') }}</th>
                        <th data-data="uses_text" data-name="usages_count">{{ __('messages.coupons.attributes.uses') }}</th>
                        <th data-data="dates_text" data-name="expires_at">{{ __('messages.coupons.attributes.valid') }}</th>
                        <th data-data="status_html" data-orderable="false" data-fit>{{ __('messages.coupons.attributes.status') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('messages.coupons.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
