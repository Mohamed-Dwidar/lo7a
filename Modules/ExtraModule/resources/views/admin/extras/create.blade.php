@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.extras.add'))

@section('content')
    <form method="POST" action="{{ route('admin.extras.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('extramodule::admin.extras.partials.form', ['extra' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.extras.index')])
    </form>
@endsection
