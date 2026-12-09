@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.paper_types.add'))

@section('content')
    <form method="POST" action="{{ route('admin.paper_types.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('papermodule::admin.paper-types.partials.form', ['paperType' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.paper_types.index')])
    </form>
@endsection
