@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- Confirm that the refund (paid - total, or all that was paid for a cancelled order) was given back to the student; the note is kept in the order's log. --}}
@section('title', __('orders.admin.refund_title', ['code' => $order->code]))

@section('content')
    <form method="POST" action="{{ route('admin.orders.refund.update', $order->id) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PATCH')
        <input type="hidden" name="amount" value="{{ $order->refundAmount() }}">
        <p class="mb-3">{{ __('orders.admin.refund_confirm', ['amount' => Str::money($order->refundAmount())]) }}</p>
        <div class="row">
            @include('layoutmodule::partials.field', ['name' => 'note', 'type' => 'textarea', 'rows' => 2, 'label' => __('orders.admin.attributes.note'),
                'attrs' => 'maxlength=1000 dir=auto autofocus placeholder="' . e(__('orders.admin.refund_placeholder')) . '"', 'hint' => __('orders.admin.log_hint')])
        </div>
        <div class="form-actions d-flex flex-wrap gap-2 mt-2">
            <button type="submit" class="btn btn-primary"><i class="ti ti-receipt-refund"></i> {{ __('orders.admin.mark_refunded') }}</button>
            @if (request()->ajax())
                <button type="button" data-bs-dismiss="modal" class="btn btn-light-secondary">{{ __('ui.close') }}</button>
            @else
                <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-light-secondary">{{ __('ui.close') }}</a>
            @endif
        </div>
    </form>
@endsection
