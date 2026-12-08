@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.pickup_points.add'))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.pickup_points.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('pickuppointmodule::admin.pickup-points.partials.form', ['point' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.pickup_points.index')])
    </form>
@endsection
