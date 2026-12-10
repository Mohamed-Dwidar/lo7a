@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.extras.edit', $extra->id), 'modal' => true],
    ],
    'actions' => $canEditAll ? [['view' => 'extramodule::admin.extras.partials.delete-form', 'data' => ['extra' => $extra]]] : [],
])
