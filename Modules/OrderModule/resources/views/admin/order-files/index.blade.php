@extends('layoutmodule::admin.main')

{{-- Super-admin: the size of the order files and removing those of old closed orders. "Delete files" sends the days that were checked. --}}
@section('title', __('messages.order_files.title'))

@section('content')
    @php
        $files = trans_choice('messages.orders.files_count', $summary['files'], ['count' => $summary['files']]);
        $size = Str::fileSize($summary['size']);
    @endphp
    <div class="card-body">
        <div class="text-muted small">{{ __('messages.order_files.total') }}</div>
        <div class="h3 mb-0">{{ Str::fileSize($summary['total']) }}</div>
    </div>

    <div class="card-body border-top">
        <p class="text-muted">{{ __('messages.order_files.hint') }}</p>
        <form method="GET" action="{{ route('admin.order_files.index') }}">
            <label class="{{ config('layoutmodule.form.label') }}" for="field-days">{{ __('messages.order_files.days') }}</label>
            <div class="d-flex flex-wrap gap-2">
                <div class="input-group field-number">
                    <input type="number" name="days" id="field-days" class="{{ config('layoutmodule.form.input') }}" value="{{ $days }}" min="1" max="3650" step="1" required>
                    <span class="input-group-text">{{ __('messages.order_files.unit_days') }}</span>
                </div>
                <button type="submit" class="btn btn-light-secondary"><i class="ti ti-search"></i> {{ __('messages.order_files.check') }}</button>
            </div>
        </form>

        @if ($summary['files'] > 0)
            <p class="fw-semibold mt-4 mb-2">{{ __('messages.order_files.found', ['files' => $files, 'size' => $size,
                'orders' => trans_choice('messages.order_files.orders_count', $summary['orders'], ['count' => $summary['orders']])]) }}</p>
            <form method="POST" action="{{ route('admin.order_files.destroy') }}" data-ajax
                data-confirm="{{ __('messages.order_files.confirm', ['files' => $files, 'size' => $size]) }}"
                data-confirm-title="{{ __('messages.order_files.confirm_title') }}" data-confirm-button="{{ __('messages.order_files.delete') }}" data-confirm-variant="danger">
                @csrf
                @method('DELETE')
                <input type="hidden" name="days" value="{{ $days }}">
                <button type="submit" class="btn btn-danger"><i class="ti ti-trash"></i> {{ __('messages.order_files.delete') }}</button>
            </form>
        @else
            <p class="text-muted mt-4 mb-0">{{ __('messages.order_files.none') }}</p>
        @endif
    </div>
@endsection
