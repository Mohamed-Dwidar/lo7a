@extends('layoutmodule::admin.main')

{{-- Students, newest first. Search, and the other filters behind the "Filters" button (with the number of applied ones while closed). --}}
@section('title', __('messages.students.title'))

@section('actions')
    <a href="{{ route('admin.students.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.students.add') }}</a>
@endsection

@section('content')
    @php($select = config('layoutmodule.form.select'))
    @php($input = config('layoutmodule.form.input'))
    @php($label = config('layoutmodule.form.label'))
    <div class="card-header">
        <form id="students-filters">
            <div class="filter-bar">
                <input type="search" name="search" class="{{ $input }}" placeholder="{{ __('messages.students.search') }}" autocomplete="off">
                <button type="button" class="btn btn-light-secondary" data-filters-panel data-bs-toggle="collapse" data-bs-target="#students-more-filters" aria-expanded="false" aria-controls="students-more-filters">
                    <i class="ti ti-filter"></i> {{ __('messages.students.filters') }}
                    <span class="badge bg-primary rounded-pill" data-panel-count hidden></span></button>
                @include('layoutmodule::partials.datatable-clear')
            </div>

            <div class="collapse" id="students-more-filters">
                <div class="row g-2 pt-3">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="{{ $label }}" for="filter-pickup_point_id">{{ __('messages.auth.attributes.pickup_point_id') }}</label>
                        <select name="pickup_point_id" id="filter-pickup_point_id" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            @include('layoutmodule::partials.filter-options', ['options' => $colleges])
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="{{ $label }}" for="filter-status">{{ __('messages.students.attributes.status') }}</label>
                        <select name="status" id="filter-status" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}">{{ __('messages.ui.status.' . $status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="{{ $label }}" for="filter-orders">{{ __('messages.students.attributes.orders') }}</label>
                        <select name="orders" id="filter-orders" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            <option value="yes">{{ __('messages.students.with_orders') }}</option>
                            <option value="no">{{ __('messages.students.without_orders') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="{{ $label }}" for="filter-balance">{{ __('messages.students.attributes.balance') }}</label>
                        <select name="balance" id="filter-balance" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            <option value="yes">{{ __('messages.students.with_balance') }}</option>
                        </select>
                    </div>
                    @foreach (['registered_from', 'registered_to'] as $name)
                        <div class="col-12 col-md-6 col-lg-4">
                            <label class="{{ $label }}" for="filter-{{ $name }}">{{ __('messages.students.attributes.' . $name) }}</label>
                            <input type="date" name="{{ $name }}" id="filter-{{ $name }}" class="{{ $input }}">
                        </div>
                    @endforeach
                </div>
            </div>
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.students.data') }}"
                data-filters="#students-filters" data-order='[[6, "desc"]]' data-empty="{{ __('messages.students.empty') }}">
                <thead>
                    <tr>
                        <th data-data="name_html" data-name="name">{{ __('messages.students.attributes.student') }}</th>
                        <th data-data="college_text" data-name="college">{{ __('messages.auth.attributes.pickup_point_id') }}</th>
                        <th data-data="orders_text" data-name="orders_count">{{ __('messages.students.attributes.orders') }}</th>
                        <th data-data="paid_text" data-name="paid_total">{{ __('messages.students.attributes.paid') }}</th>
                        <th data-data="last_order_text" data-name="last_order_at">{{ __('messages.students.attributes.last_order') }}</th>
                        <th data-data="balance_text" data-name="balance">{{ __('messages.students.attributes.balance') }}</th>
                        <th data-data="registered_text" data-name="created_at">{{ __('messages.students.attributes.registered') }}</th>
                        <th data-data="active_html" data-orderable="false" data-fit>{{ __('messages.students.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
