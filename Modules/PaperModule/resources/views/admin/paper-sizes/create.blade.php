@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.paper_sizes.add'))

@section('content')
    <form method="POST" action="{{ route('admin.paper_sizes.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('papermodule::admin.paper-sizes.partials.form', ['paperSize' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.paper_sizes.index')])
    </form>
@endsection
