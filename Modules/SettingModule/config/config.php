<?php

return [
    'name' => 'SettingModule',

    // hidden features: in the code + DB only, never shown on a screen nor applied while false
    'features' => [
        // min_order_enabled / min_order_amount / free_delivery_enabled / free_delivery_threshold
        'order_limits' => false,
    ],
];
