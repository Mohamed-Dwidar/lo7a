@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- Change the status to any other one (the current one is preselected; saving it unchanged is refused); a not collected order going out again needs a new delivery time. --}}
@section('title', __('messages.orders.admin.status_title', ['code' => $order->code]))

@section('content')
    <form method="POST" action="{{ route('admin.orders.status.update', $order->id) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PATCH')
        <div class="mb-3">@include('ordermodule::partials.status-badge', ['status' => $order->orderStatus])</div>
        <div class="row">
            @include('layoutmodule::partials.field', ['name' => 'status', 'type' => 'select', 'label' => __('messages.orders.admin.change_status'), 'required' => true,
                'options' => $options, 'value' => $order->status, 'narrow' => true])
            @if ($newDelivery)
                @php($onlyOut = 'data-show-if="status=out_for_delivery"')
                @include('layoutmodule::partials.field', ['name' => 'delivery_date', 'type' => 'date', 'label' => __('messages.orders.attributes.delivery_date'),
                    'hint' => __('messages.orders.admin.new_delivery_hint'), 'wrapperClass' => 'col-md-6', 'wrapperAttrs' => $onlyOut])
                @include('layoutmodule::partials.field', ['name' => 'delivery_time', 'type' => 'time', 'label' => __('messages.orders.attributes.delivery_time'),
                    'wrapperClass' => 'col-md-6', 'wrapperAttrs' => $onlyOut])
            @endif
            @include('layoutmodule::partials.field', ['name' => 'note', 'type' => 'textarea', 'rows' => 2, 'label' => __('messages.orders.admin.attributes.note'), 'attrs' => 'maxlength=1000 dir=auto',
                'hint' => __('messages.orders.admin.log_hint')])
        </div>
        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.orders.show', $order->id)])
    </form>
@endsection
