<?php

// pickup points screen (PickupPointModule)
return [
    'title' => 'Pickup points',
    'add' => 'Add pickup point',
    'edit' => 'Edit pickup point: :name',
    'empty' => 'No pickup points yet.',
    'search' => 'Search by name, address or notes',
    'reordered' => 'Order saved.',
    'notes_hint' => 'Optional: opening hours, who to ask, the exact spot ...',
    'active_hint' => 'Inactive points are never shown to students.',
    'delivery_fee_hint' => 'What delivery to this point costs the student. 0 = free.',
    'created' => 'Pickup point added.',
    'updated' => 'Pickup point saved.',
    'deleted' => 'Pickup point deleted.',
    'activated' => 'Pickup point activated.',
    'deactivated' => 'Pickup point deactivated.',
    'in_use' => 'Students have chosen this pickup point, so it cannot be deleted. Deactivate it instead.',
    'confirm_delete' => '":name" will be deleted permanently.',
    'confirm_delete_title' => 'Delete this pickup point?',
    'attributes' => [
        'name' => 'Name',
        'address' => 'Address',
        'notes' => 'Notes',
        'lat' => 'Latitude',
        'lng' => 'Longitude',
        'delivery_fee' => 'Delivery fee',
        'is_active' => 'Active',
    ],
];
