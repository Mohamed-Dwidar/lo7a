@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.extras.edit', ['name' => $extra->name]))

@section('content')
    <form method="POST" action="{{ route('admin.extras.update', $extra->id) }}" data-ajax data-row="{{ $extra->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('extramodule::admin.extras.partials.form', ['extra' => $extra])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.extras.index')])
    </form>
@endsection
