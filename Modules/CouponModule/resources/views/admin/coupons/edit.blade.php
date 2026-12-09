@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.coupons.edit', ['code' => $coupon->code]))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.coupons.update', $coupon->id) }}" data-ajax data-row="{{ $coupon->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('couponmodule::admin.coupons.partials.form', ['coupon' => $coupon])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.coupons.show', $coupon->id)])
    </form>
@endsection
