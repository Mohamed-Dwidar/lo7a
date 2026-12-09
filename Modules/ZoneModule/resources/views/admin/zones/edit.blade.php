@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.zones.edit', ['name' => $zone->name]))

@section('content')
    <form method="POST" action="{{ route('admin.zones.update', $zone->id) }}" data-ajax data-row="{{ $zone->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('zonemodule::admin.zones.partials.form', ['zone' => $zone])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.zones.index')])
    </form>
@endsection
