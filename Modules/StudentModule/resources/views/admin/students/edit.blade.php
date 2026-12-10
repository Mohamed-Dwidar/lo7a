@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

@section('title', __('messages.students.edit', ['name' => $student->name]))

@section('content')
    <form method="POST" action="{{ route('admin.students.update', $student->id) }}" data-ajax data-row="student-{{ $student->id }}" @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')

        @include('studentmodule::admin.students.partials.form', ['student' => $student])

        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.students.show', $student->id)])
    </form>
@endsection
