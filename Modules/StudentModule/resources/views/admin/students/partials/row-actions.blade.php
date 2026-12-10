@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('students.details'), 'icon' => 'ti-eye', 'url' => route('admin.students.show', $student->id)],
        ['label' => __('ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.students.edit', $student->id), 'modal' => true],
    ],
])
