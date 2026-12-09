@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.zones.add'))

@section('content')
    <form method="POST" action="{{ route('admin.zones.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('zonemodule::admin.zones.partials.form', ['zone' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.zones.index')])
    </form>
@endsection
