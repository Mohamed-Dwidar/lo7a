@extends('layoutmodule::admin.main')

{{-- Payouts log (read only). --}}
@section('title', __('messages.referrals.payouts_title'))

@section('content')
    <div class="card-header">
        <form id="payouts-filters" class="filter-bar">
            <input type="search" name="search" class="{{ config('layoutmodule.form.input') }}" placeholder="{{ __('messages.referrals.payouts_search') }}" autocomplete="off">
            <select name="method" class="{{ config('layoutmodule.form.select') }}" aria-label="{{ __('messages.referrals.payout_attributes.method') }}">
                <option value="">{{ __('messages.referrals.all_methods') }}</option>
                @foreach ($methods as $method)
                    <option value="{{ $method }}">{{ __('messages.referrals.methods.' . $method) }}</option>
                @endforeach
            </select>
            @include('layoutmodule::partials.datatable-clear')
        </form>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table" data-datatable data-url="{{ route('admin.referrals.payouts.data') }}"
                data-filters="#payouts-filters" data-order='[[0, "desc"]]' data-empty="{{ __('messages.referrals.payouts_empty') }}">
                <thead>
                    <tr>
                        <th data-data="date" data-name="paid_at">{{ __('messages.referrals.attributes.date') }}</th>
                        <th data-data="student" data-name="student">{{ __('messages.referrals.attributes.student') }}</th>
                        <th data-data="amount_text" data-name="amount">{{ __('messages.referrals.payout_attributes.amount') }}</th>
                        <th data-data="method_text" data-orderable="false">{{ __('messages.referrals.payout_attributes.method') }}</th>
                        <th data-data="reference" data-orderable="false">{{ __('messages.referrals.payout_attributes.reference') }}</th>
                        <th data-data="paid_by_name" data-orderable="false">{{ __('messages.referrals.attributes.paid_by') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@include('layoutmodule::partials.datatable-assets')
