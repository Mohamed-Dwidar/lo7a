@extends('layoutmodule::admin.main')

{{-- Referrers: students who referred someone, with their totals. --}}
@section('title', __('referrals.referrers_title'))

@section('content')
    <div class="card-header">
        <form id="referrers-filters" class="filter-bar" data-url-filters>
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('referrals.search') }}" autocomplete="off">
            <select name="balance" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('referrals.has_balance') }}">
                <option value="">{{ __('ui.all') }}</option>
                <option value="yes">{{ __('referrals.has_balance') }}</option>
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.referrals.data') }}"
                data-filters="#referrers-filters" data-order='[[5, "desc"]]' data-empty="{{ __('referrals.referrers_empty') }}">
                <thead>
                    <tr>
                        <th data-data="name" data-name="name">{{ __('referrals.attributes.student') }}</th>
                        <th data-data="phone" data-orderable="false">{{ __('referrals.attributes.phone') }}</th>
                        <th data-data="referrals_count" data-name="referrals_count">{{ __('referrals.attributes.referrals_count') }}</th>
                        <th data-data="approved_text" data-name="approved_total">{{ __('referrals.attributes.approved_total') }}</th>
                        <th data-data="paid_text" data-name="paid_total">{{ __('referrals.attributes.paid_total') }}</th>
                        <th data-data="balance_text" data-name="balance">{{ __('referrals.attributes.balance') }}</th>
                        <th data-data="actions" data-orderable="false" data-fit></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
