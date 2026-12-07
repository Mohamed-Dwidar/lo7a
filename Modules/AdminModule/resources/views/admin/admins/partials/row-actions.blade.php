@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('layoutmodule::ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.admins.edit', $admin->id), 'modal' => true],
    ],
    'actions' => $admin->user_id === auth()->id() ? [] : [['view' => 'adminmodule::admin.admins.partials.delete-form', 'data' => ['admin' => $admin]]],
])
