@extends('layoutmodule::admin.main')

@section('title', __('messages.extras.title'))

@section('actions')
    @if ($canEditAll)
        <a href="{{ route('admin.extras.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.extras.add') }}</a>
    @endif
@endsection

@section('content')
    <div class="card-header">
        <form id="extras-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.extras.search') }}" autocomplete="off">
            <select name="applies_to" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.extras.attributes.applies_to') }}">
                <option value="">{{ __('messages.extras.all_applies_to') }}</option>
                @foreach (__('messages.extras.applies_to') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.extras.attributes.is_active') }}">
                <option value="">{{ __('messages.ui.all') }}</option>
                <option value="active">{{ __('messages.ui.status.active') }}</option>
                <option value="inactive">{{ __('messages.ui.status.inactive') }}</option>
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.extras.data') }}" data-reorder="{{ route('admin.extras.reorder') }}"
                data-filters="#extras-filters" data-empty="{{ __('messages.extras.empty') }}">
                <thead>
                    <tr>
                        <th data-reorder-handle></th>
                        <th data-data="name" data-name="name">{{ __('messages.extras.attributes.name') }}</th>
                        <th data-data="applies_to" data-name="applies_to">{{ __('messages.extras.attributes.applies_to') }}</th>
                        <th data-data="price" data-name="price">{{ __('messages.extras.attributes.price') }}</th>
                        <th data-data="delivery_fee" data-name="delivery_fee">{{ __('messages.extras.delivery_fee_header') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('messages.extras.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets', ['reorder' => true])
