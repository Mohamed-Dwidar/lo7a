<?php

// custom.js + datatables.js, given to them as window.lo7a.lang (layoutmodule::partials.body-scripts)
return [
    'confirm_title' => 'Are you sure?',
    'yes' => 'Yes',
    'cancel' => 'Cancel',
    'page_not_found' => 'not found, it may have been deleted',
    'page_forbidden' => 'you do not have permission to open it',
    'server_error' => 'server error :status',
    'page_error' => 'page error: :message',
    'page_failed' => 'Could not open the page (:reason).',
    'check_data' => 'Please check the data.',
    'record_not_found' => 'This record was not found, it may have been deleted.',
    'forbidden' => 'You do not have permission for this action.',
    'error' => 'Something went wrong, please try again.',
    'connection' => 'Could not reach the server, please try again.',
    'copied' => 'Copied.',
    'copy_failed' => 'Could not copy, please copy it by hand.',
    'table' => [
        'empty' => 'No data.',
        'zero' => 'No matching results.',
        'loading' => 'Loading...',
        'length' => '_MENU_ per page',
        'info' => 'Showing _START_ to _END_ of _TOTAL_',
        'info_empty' => 'No records',
        'info_filtered' => '(of _MAX_)',
        'first' => '«',
        'last' => '»',
        'next' => '›',
        'previous' => '‹',
        'failed' => 'Could not load the data, please try again.',
        'drag' => 'Drag to reorder',
    ],
    // order-alerts.js and its switches
    'new_order' => [
        'title' => 'New order :code',
        'more' => '+ :count more new orders',
        'close' => 'Close',
        // what this browser does with a switch
        'state' => [
            'on' => 'On',
            'off' => 'Off',
            'blocked' => 'Blocked by browser',
            'ask' => 'Not allowed in this browser yet',
            'insecure' => 'Needs HTTPS',
            'unsupported' => 'Not supported by this browser',
        ],
        // the browser's notification permission, in words (My account, the banner)
        'permission' => [
            'granted' => 'Allowed in this browser.',
            'ask' => 'Not allowed in this browser yet.',
            'blocked' => 'Blocked in this browser. To allow them: click the icon at the start of the address bar, open the site settings, set Notifications to Allow, then reload the page.',
            'insecure' => 'Desktop notifications need HTTPS, they will work on the live site.',
            'unsupported' => 'This browser does not support desktop notifications.',
        ],
    ],
];
