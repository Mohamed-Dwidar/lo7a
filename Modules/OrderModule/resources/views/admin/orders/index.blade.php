@extends('layoutmodule::admin.main')

{{--
    Orders, the soonest delivery first, so the late ones (red rows) lead. Tabs with counts (they follow the other filters):
    Active (the default) / Today / All / each status. Search, and the other filters behind the "Filters" button (with the number
    of applied ones while closed). A click anywhere on a row opens the order.
    ?search=… opens the list with that search in every status (the "All orders of this student" link).
--}}
@section('title', __('messages.orders.admin.title'))

@section('content')
    @php($select = config('layoutmodule.form.select'))
    @php($input = config('layoutmodule.form.input'))
    @php($tab = is_string(request('search')) && request('search') !== '' ? '' : 'active')
    <div class="card-header">
        <form id="orders-filters">
            <input type="hidden" name="status" value="{{ $tab }}">
            <div class="status-tabs mb-3">
                @foreach (['active' => 'active', 'today' => 'today', 'all' => ''] as $name => $value)
                    <button type="button" @class(['status-tabs__tab', 'active' => $tab === $value]) data-filter-tab data-name="status" data-value="{{ $value }}" @if ($name === 'active') data-default-tab @endif>{{ __('messages.orders.admin.' . $name) }}
                        <span class="status-tabs__count" data-counter="orders-{{ $name }}">{{ $counts[$name] }}</span></button>
                @endforeach
                @foreach ($statuses as $key => $status)
                    <button type="button" class="status-tabs__tab" data-filter-tab data-name="status" data-value="{{ $key }}" style="--status-color: {{ $status->cssColor() }}">{{ $status->label() }}
                        <span class="status-tabs__count" data-counter="orders-{{ $key }}">{{ $counts[$key] }}</span></button>
                @endforeach
            </div>

            <div class="filter-bar">
                <input type="search" name="search" class="{{ $input }}" placeholder="{{ __('messages.orders.admin.search') }}" autocomplete="off"
                    @if (is_string(request('search'))) data-initial="{{ request('search') }}" @endif>
                <button type="button" class="btn btn-light-secondary" data-filters-panel data-bs-toggle="collapse" data-bs-target="#orders-more-filters" aria-expanded="false" aria-controls="orders-more-filters">
                    <i class="ti ti-filter"></i> {{ __('messages.orders.admin.filters') }}
                    <span class="badge bg-primary rounded-pill" data-panel-count hidden></span></button>
                @include('layoutmodule::partials.datatable-clear')
            </div>

            <div class="collapse" id="orders-more-filters">
                <div class="row g-2 pt-3">
                    @foreach (['placed_from', 'placed_to', 'delivery_from', 'delivery_to'] as $name)
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="{{ config('layoutmodule.form.label') }}" for="filter-{{ $name }}">{{ __('messages.orders.admin.attributes.' . $name) }}</label>
                            <input type="date" name="{{ $name }}" id="filter-{{ $name }}" class="{{ $input }}">
                        </div>
                    @endforeach
                    @foreach ([
                        'pickup_point_id' => [__('messages.orders.attributes.pickup_point'), $points],
                        'zone_id' => [__('messages.orders.admin.attributes.zone'), $zones],
                        'paper_type_id' => [__('messages.orders.attributes.paper_type'), $types],
                        'paper_size_id' => [__('messages.orders.attributes.paper_size'), $sizes],
                    ] as $name => [$label, $options])
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="{{ config('layoutmodule.form.label') }}" for="filter-{{ $name }}">{{ $label }}</label>
                            <select name="{{ $name }}" id="filter-{{ $name }}" class="{{ $select }}">
                                <option value="">{{ __('messages.ui.all') }}</option>
                                @include('layoutmodule::partials.filter-options', ['options' => $options])
                            </select>
                        </div>
                    @endforeach
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-payment_method">{{ __('messages.orders.attributes.payment_method') }}</label>
                        <select name="payment_method" id="filter-payment_method" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            @foreach (\Modules\OrderModule\app\Models\Order::PAYMENT_METHODS as $method)
                                <option value="{{ $method }}">{{ __('messages.orders.payment_methods.' . $method) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-payment_status">{{ __('messages.orders.admin.attributes.payment_status') }}</label>
                        <select name="payment_status" id="filter-payment_status" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            @foreach (\Modules\OrderModule\app\Models\Order::PAYMENT_STATES as $status)
                                <option value="{{ $status }}">{{ __('messages.orders.payment_statuses.' . $status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-review">{{ __('messages.orders.admin.attributes.review') }}</label>
                        <select name="review" id="filter-review" class="{{ $select }}">
                            <option value="">{{ __('messages.ui.all') }}</option>
                            <option value="1">{{ __('messages.orders.admin.needs_review') }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table orders-table" data-datatable data-row-link data-url="{{ route('admin.orders.data') }}"
                data-filters="#orders-filters" data-order='[[1, "asc"]]' data-empty="{{ __('messages.orders.admin.empty') }}">
                <thead>
                    <tr>
                        <th data-data="code_html" data-name="code">{{ __('messages.orders.attributes.code') }}</th>
                        <th data-data="delivery_html" data-name="delivery_at">{{ __('messages.orders.admin.attributes.delivery_at') }}</th>
                        <th data-data="student_html" data-name="student" data-class="align-middle text-wrap">{{ __('messages.orders.admin.attributes.student') }}</th>
                        <th data-data="boards_html" data-name="boards">{{ __('messages.orders.admin.attributes.boards') }}</th>
                        <th data-data="destination_html" data-orderable="false" data-class="align-middle text-wrap">{{ __('messages.orders.attributes.destination') }}</th>
                        <th data-data="total_text" data-name="total">{{ __('messages.orders.attributes.total') }}</th>
                        <th data-data="payment_html" data-orderable="false">{{ __('messages.orders.admin.attributes.payment') }}</th>
                        <th data-data="status_html" data-orderable="false" data-fit>{{ __('messages.orders.attributes.status') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
