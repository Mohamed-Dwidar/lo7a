@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.paper_sizes.edit', $paperSize->id), 'modal' => true],
    ],
    'actions' => [['view' => 'papermodule::admin.paper-sizes.partials.delete-form', 'data' => ['paperSize' => $paperSize]]],
])
