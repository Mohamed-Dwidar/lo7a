@extends('layoutmodule::admin.main')

{{--
    Orders, the soonest delivery first, so the late ones (red rows) lead. Tabs with counts (they follow the other filters):
    Active (the default) / Today / All / each status. Search, and the other filters behind the "Filters" button (with the number
    of applied ones while closed). A click anywhere on a row opens the order.
    The address may hold any filter by its name, e.g. ?status=active&late=1 (data-url-filters; the dashboard cards).
    ?search=… opens the list with that search in every status (the "All orders of this student" link of an admin who can't open the student page).
--}}
@section('title', __('orders.admin.title'))

@section('content')
    @php($select = config('layoutmodule.form.select'))
    @php($input = config('layoutmodule.form.input'))
    @php($tab = is_string(request('search')) && request('search') !== '' ? '' : 'active')
    <div class="card-header">
        <form id="orders-filters" data-url-filters>
            <input type="hidden" name="status" value="{{ $tab }}">
            <div class="status-tabs mb-3">
                @foreach (['active' => 'active', 'today' => 'today', 'all' => ''] as $name => $value)
                    <button type="button" @class(['status-tabs__tab', 'active' => $tab === $value]) data-filter-tab data-name="status" data-value="{{ $value }}" @if ($name === 'active') data-default-tab @endif>{{ __('orders.admin.' . $name) }}
                        <span class="status-tabs__count" data-counter="orders-{{ $name }}">{{ $counts[$name] }}</span></button>
                @endforeach
                @foreach ($statuses as $key => $status)
                    <button type="button" class="status-tabs__tab" data-filter-tab data-name="status" data-value="{{ $key }}" style="--status-color: {{ $status->cssColor() }}">{{ $status->label() }}
                        <span class="status-tabs__count" data-counter="orders-{{ $key }}">{{ $counts[$key] }}</span></button>
                @endforeach
            </div>

            <div class="filter-bar">
                <input type="search" name="search" class="{{ $input }}" placeholder="{{ __('orders.admin.search') }}" autocomplete="off"
                    @if (is_string(request('search'))) data-initial="{{ request('search') }}" @endif>
                <button type="button" class="btn btn-light-secondary" data-filters-panel data-bs-toggle="collapse" data-bs-target="#orders-more-filters" aria-expanded="false" aria-controls="orders-more-filters">
                    <i class="ti ti-filter"></i> {{ __('orders.admin.filters') }}
                    <span class="badge bg-primary rounded-pill" data-panel-count hidden></span></button>
                @include('layoutmodule::partials.datatable-clear')
            </div>

            <div class="collapse" id="orders-more-filters">
                <div class="row g-2 pt-3">
                    @foreach (['placed_from', 'placed_to', 'delivery_from', 'delivery_to'] as $name)
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="{{ config('layoutmodule.form.label') }}" for="filter-{{ $name }}">{{ __('orders.admin.attributes.' . $name) }}</label>
                            <input type="date" name="{{ $name }}" id="filter-{{ $name }}" class="{{ $input }}">
                        </div>
                    @endforeach
                    @foreach ([
                        'pickup_point_id' => [__('orders.attributes.pickup_point'), $points],
                        'zone_id' => [__('orders.admin.attributes.zone'), $zones],
                        'paper_type_id' => [__('orders.attributes.paper_type'), $types],
                        'paper_size_id' => [__('orders.attributes.paper_size'), $sizes],
                    ] as $name => [$label, $options])
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="{{ config('layoutmodule.form.label') }}" for="filter-{{ $name }}">{{ $label }}</label>
                            <select name="{{ $name }}" id="filter-{{ $name }}" class="{{ $select }}">
                                <option value="">{{ __('ui.all') }}</option>
                                @include('layoutmodule::partials.filter-options', ['options' => $options])
                            </select>
                        </div>
                    @endforeach
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-payment_method">{{ __('orders.attributes.payment_method') }}</label>
                        <select name="payment_method" id="filter-payment_method" class="{{ $select }}">
                            <option value="">{{ __('ui.all') }}</option>
                            @foreach (\Modules\OrderModule\app\Models\Order::PAYMENT_METHODS as $method)
                                <option value="{{ $method }}">{{ __('orders.payment_methods.' . $method) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-payment_status">{{ __('orders.admin.attributes.payment_status') }}</label>
                        <select name="payment_status" id="filter-payment_status" class="{{ $select }}">
                            <option value="">{{ __('ui.all') }}</option>
                            @foreach (\Modules\OrderModule\app\Models\Order::PAYMENT_STATES as $status)
                                <option value="{{ $status }}">{{ __('orders.payment_statuses.' . $status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-review">{{ __('orders.admin.attributes.review') }}</label>
                        <select name="review" id="filter-review" class="{{ $select }}">
                            <option value="">{{ __('ui.all') }}</option>
                            <option value="1">{{ __('orders.admin.needs_review') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-late">{{ __('orders.admin.attributes.late') }}</label>
                        <select name="late" id="filter-late" class="{{ $select }}">
                            <option value="">{{ __('ui.all') }}</option>
                            <option value="1">{{ __('orders.admin.late') }}</option>
                            <option value="0">{{ __('orders.admin.not_late') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="{{ config('layoutmodule.form.label') }}" for="filter-next12h">{{ __('orders.admin.attributes.delivery_at') }}</label>
                        <select name="next12h" id="filter-next12h" class="{{ $select }}">
                            <option value="">{{ __('ui.all') }}</option>
                            <option value="1">{{ __('orders.admin.next12h') }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="card-body">
        @include('ordermodule::admin.orders.partials.table', ['url' => route('admin.orders.data'), 'filters' => '#orders-filters', 'order' => '[[2, "asc"]]'])
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
