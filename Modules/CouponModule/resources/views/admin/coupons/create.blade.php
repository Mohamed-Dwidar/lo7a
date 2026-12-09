@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.coupons.add'))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.coupons.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('couponmodule::admin.coupons.partials.form', ['coupon' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.coupons.index')])
    </form>
@endsection
