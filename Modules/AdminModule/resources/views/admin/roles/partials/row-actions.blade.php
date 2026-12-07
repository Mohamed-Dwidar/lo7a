@unless ($fixed)
    @include('layoutmodule::partials.row-menu', [
        'links' => [
            ['label' => __('layoutmodule::ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.roles.edit', $role->id), 'modal' => true],
        ],
        'actions' => [['view' => 'adminmodule::admin.roles.partials.delete-form', 'data' => ['role' => $role]]],
    ])
@endunless
