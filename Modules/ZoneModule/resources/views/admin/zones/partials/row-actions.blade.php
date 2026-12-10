@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.zones.edit', $zone->id), 'modal' => true],
    ],
    'actions' => [['view' => 'zonemodule::admin.zones.partials.delete-form', 'data' => ['zone' => $zone]]],
])
