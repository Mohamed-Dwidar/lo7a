@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('messages.students.details'), 'icon' => 'ti-eye', 'url' => route('admin.students.show', $student->id)],
        ['label' => __('messages.ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.students.edit', $student->id), 'modal' => true],
    ],
])
