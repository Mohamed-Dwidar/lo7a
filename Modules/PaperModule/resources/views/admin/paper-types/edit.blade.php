@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.paper_types.edit', ['name' => $paperType->name]))

@section('content')
    <form method="POST" action="{{ route('admin.paper_types.update', $paperType->id) }}" data-ajax data-row="{{ $paperType->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('papermodule::admin.paper-types.partials.form', ['paperType' => $paperType])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.paper_types.index')])
    </form>
@endsection
