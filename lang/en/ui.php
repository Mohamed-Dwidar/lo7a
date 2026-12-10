<?php

// shared layout / partials (LayoutModule)
return [
    'site_name' => 'Lo7a',
    'tagline' => 'Print your boards and pick them up at your college',
    'dashboard' => 'Home',
    'welcome' => 'Welcome, :name',
    'profile' => 'Account',
    'my_account' => 'My account',
    'logout' => 'Log out',
    'all_rights' => 'All rights reserved.',
    'save' => 'Save',
    'cancel' => 'Cancel',
    'close' => 'Close',
    'add' => 'Add',
    'edit' => 'Edit',
    'delete' => 'Delete',
    'actions' => 'Actions',
    'search' => 'Search',
    'clear' => 'Clear',
    'clear_title' => 'Clear search and filters',
    'all' => 'All',
    'select' => '- Select -',
    'money' => ':amount EGP',
    'currency' => 'EGP',
    // human dates (Str::date / Str::dateTime / Str::shortDate, PHP date letters, translated by Carbon)
    'formats' => [
        'date' => 'D, j M Y',
        'short_date' => 'D, j M',
        'time' => 'g:i A',
        'date_time' => ':date · :time',   // a no-break space keeps the dot with the date when the line wraps
    ],
    'reordered' => 'Order saved.',
    'yes' => 'Yes',
    'error' => 'Error',
    'created_at' => 'Created',
    'inactive_suffix' => '(inactive)',
    'list_separator' => ', ',
    'units' => [
        'percent' => '%',
        'mb' => 'MB',
        'mm' => 'mm',
        'hours' => 'hours',
    ],
    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],
    'toggle' => [
        'on' => 'Active',
        'off' => 'Inactive',
        'activate' => 'Click to activate',
        'deactivate' => 'Click to deactivate',
    ],
    'menu' => [
        'orders' => 'Orders',
        'main' => 'Main',
        'system' => 'System',
        'pricing_settings' => 'Pricing & settings',
        'referrals' => 'Referrals',
        'discounts' => 'Discounts',
    ],
];
