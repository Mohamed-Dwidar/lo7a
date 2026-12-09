@extends('layoutmodule::student.main')

{{-- My orders: one card per order, newest first (own orders only), 12 per page; 1 column on phones, 2 on tablets, 3 from 1200px.
     No "New order" button here (the navbar has it), only in the empty state. --}}
@section('title', __('messages.orders.my_title'))

@section('content')
    @if ($orders->isEmpty())
        <div class="st-panel">
            <div class="st-panel__body text-center py-5">
                <i class="ti ti-files order-empty__icon"></i>
                <p class="text-muted mb-3">{{ __('messages.orders.empty') }}</p>
                <a href="{{ route('account.orders.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> {{ __('messages.orders.start_first') }}</a>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($orders as $order)
                <div class="col-12 col-md-6 col-xl-4">
                    @include('ordermodule::account.partials.order-card', ['order' => $order, 'whatsapp' => $whatsapp])
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $orders->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection
