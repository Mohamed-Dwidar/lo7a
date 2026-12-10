@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.students.add'))

@section('content')
    <form method="POST" action="{{ route('admin.students.store') }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf

        @include('studentmodule::admin.students.partials.form', ['student' => null])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.students.index')])
    </form>
@endsection
