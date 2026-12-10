<?php

// paid extras (ExtraModule, can:pricing; create / delete / name / applies to / delivery fee: super-admin)
return [
    'title' => 'Extras',
    'add' => 'Add extra',
    'edit' => 'Edit extra: :name',
    'empty' => 'No extras yet.',
    'search' => 'Search by name',
    'all_applies_to' => 'Files and orders',
    // list cells / headers
    'price_per' => [
        'file' => ':price per file',
        'order' => ':price per order',
    ],
    'delivery_fee_header' => 'Delivery fee (per order)',
    'applies_to' => [
        'file' => 'Each file (× copies)',
        'order' => 'Once per order',
    ],
    'delivery_fee_hint' => 'Added once to the order delivery fee when any file uses this extra. 0 = none.',
    'active_hint' => 'Inactive extras are not offered on new orders.',
    'created' => 'Extra added.',
    'updated' => 'Extra saved.',
    'deleted' => 'Extra deleted.',
    'activated' => 'Extra activated.',
    'deactivated' => 'Extra deactivated.',
    'confirm_delete' => '":name" will be deleted.',
    'confirm_delete_title' => 'Delete this extra?',
    'attributes' => [
        'name' => 'Name',
        'applies_to' => 'Applies to',
        'price' => 'Price',
        'delivery_fee' => 'Delivery fee',
        'is_active' => 'Active',
    ],
];
