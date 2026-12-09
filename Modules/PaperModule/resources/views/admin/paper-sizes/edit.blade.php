@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.paper_sizes.edit', ['name' => $paperSize->name]))

@section('content')
    <form method="POST" action="{{ route('admin.paper_sizes.update', $paperSize->id) }}" data-ajax data-row="{{ $paperSize->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('papermodule::admin.paper-sizes.partials.form', ['paperSize' => $paperSize])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.paper_sizes.index')])
    </form>
@endsection
