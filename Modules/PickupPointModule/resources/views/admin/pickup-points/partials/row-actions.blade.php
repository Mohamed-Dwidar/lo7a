@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('messages.ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.pickup_points.edit', $point->id), 'modal' => true],
    ],
    'actions' => [['view' => 'pickuppointmodule::admin.pickup-points.partials.delete-form', 'data' => ['point' => $point]]],
])
