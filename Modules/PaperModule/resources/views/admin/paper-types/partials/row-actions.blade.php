@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.paper_types.edit', $paperType->id), 'modal' => true],
    ],
    'actions' => [['view' => 'papermodule::admin.paper-types.partials.delete-form', 'data' => ['paperType' => $paperType]]],
])
