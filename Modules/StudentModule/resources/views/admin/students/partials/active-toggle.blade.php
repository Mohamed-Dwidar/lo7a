{{-- the active switch of a student (list row and student page): @include(..., ['student' => $student]) --}}
@include('layoutmodule::partials.row-toggle', [
    'url' => route('admin.students.active', $student->id), 'row' => 'student-' . $student->id,
    'name' => 'is_active', 'checked' => $student->isActive(),
])
