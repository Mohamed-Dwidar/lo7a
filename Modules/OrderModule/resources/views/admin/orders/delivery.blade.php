@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- The delivery time (any: no lead time for admins) and the recipient. --}}
@section('title', __('messages.orders.admin.delivery_title', ['code' => $order->code]))

@section('content')
    <form method="POST" action="{{ route('admin.orders.delivery.update', $order->id) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')
        <div class="row">
            @include('layoutmodule::partials.field', ['name' => 'delivery_date', 'type' => 'date', 'label' => __('messages.orders.attributes.delivery_date'), 'required' => true,
                'value' => $order->delivery_at->format('Y-m-d'), 'wrapperClass' => 'col-md-6'])
            @include('layoutmodule::partials.field', ['name' => 'delivery_time', 'type' => 'time', 'label' => __('messages.orders.attributes.delivery_time'), 'required' => true,
                'value' => $order->delivery_at->format('H:i'), 'wrapperClass' => 'col-md-6'])
            @include('layoutmodule::partials.field', ['name' => 'recipient_name', 'label' => __('messages.orders.attributes.recipient_name'), 'required' => true,
                'value' => $order->recipient_name, 'attrs' => 'maxlength=255 dir=auto', 'wrapperClass' => 'col-md-6'])
            @include('layoutmodule::partials.field', ['name' => 'recipient_phone', 'type' => 'tel', 'label' => __('messages.orders.attributes.recipient_phone'), 'required' => true,
                'value' => $order->recipient_phone, 'attrs' => 'dir=ltr inputmode=tel', 'wrapperClass' => 'col-md-6'])
        </div>
        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.orders.show', $order->id)])
    </form>
@endsection
