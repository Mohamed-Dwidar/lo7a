<?php

// removing the files of old closed orders from the disk (OrderModule, super-admin)
return [
    'title' => 'Order files',
    'total' => 'Size of all order files',
    'hint' => 'Removes the files of delivered, not collected and cancelled orders whose status has not changed for this long. The orders themselves stay.',
    'days' => 'Older than',
    'unit_days' => 'days',
    'check' => 'Check',
    'found' => ':files in :orders, :size',
    'orders_count' => '{1} :count order|[2,*] :count orders',
    'none' => 'No files to delete for this period.',
    'delete' => 'Delete files',
    'confirm_title' => 'Delete these files?',
    'confirm' => ':files (:size) will be deleted from the server. This cannot be undone.',
    'deleted' => ':files deleted (:size).',
    'failed' => ':files could not be deleted.',
];
