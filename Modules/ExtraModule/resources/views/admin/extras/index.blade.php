@extends('layoutmodule::admin.main')

@section('title', __('extras.title'))

@section('actions')
    @if ($canEditAll)
        <a href="{{ route('admin.extras.create') }}" data-modal class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('extras.add') }}</a>
    @endif
@endsection

@section('content')
    <div class="card-header">
        <form id="extras-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('extras.search') }}" autocomplete="off">
            <select name="applies_to" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('extras.attributes.applies_to') }}">
                <option value="">{{ __('extras.all_applies_to') }}</option>
                @foreach (__('extras.applies_to') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('extras.attributes.is_active') }}">
                <option value="">{{ __('ui.all') }}</option>
                <option value="active">{{ __('ui.status.active') }}</option>
                <option value="inactive">{{ __('ui.status.inactive') }}</option>
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.extras.data') }}" data-reorder="{{ route('admin.extras.reorder') }}"
                data-filters="#extras-filters" data-empty="{{ __('extras.empty') }}">
                <thead>
                    <tr>
                        <th data-reorder-handle></th>
                        <th data-data="name" data-name="name">{{ __('extras.attributes.name') }}</th>
                        <th data-data="applies_to" data-name="applies_to">{{ __('extras.attributes.applies_to') }}</th>
                        <th data-data="price" data-name="price">{{ __('extras.attributes.price') }}</th>
                        <th data-data="delivery_fee" data-name="delivery_fee">{{ __('extras.delivery_fee_header') }}</th>
                        <th data-data="active_html" data-name="is_active" data-fit>{{ __('extras.attributes.is_active') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets', ['reorder' => true])
