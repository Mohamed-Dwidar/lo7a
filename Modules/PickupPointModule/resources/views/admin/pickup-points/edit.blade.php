@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.pickup_points.edit', ['name' => $point->name]))
@section('modal-size', 'lg')

@section('content')
    <form method="POST" action="{{ route('admin.pickup_points.update', $point->id) }}" data-ajax data-row="{{ $point->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('pickuppointmodule::admin.pickup-points.partials.form', ['point' => $point])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.pickup_points.index')])
    </form>
@endsection
