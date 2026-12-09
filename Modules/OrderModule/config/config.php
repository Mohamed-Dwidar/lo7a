<?php

return [
    'name' => 'OrderModule',

    // the private disk of uploads and order files (never a public URL): order_uploads/{student_id}/… then orders/{order_id}/…
    'disk' => 'local',

    // most files on one order
    'max_files' => 30,

    // uploads without an order are deleted after this many hours (orders:clean-uploads, hourly)
    'upload_ttl_hours' => 24,

    // the delivery times offered on the New order screen: every 30 minutes from..to ("HH:MM", both included); the service
    // runs 24/7 (user, 2026-12-16), so every half hour of the day; the lead time still applies
    'delivery_hours' => ['from' => '00:00', 'to' => '23:30'],

    // the latest delivery date a student can pick, in days from today
    'max_days_ahead' => 60,

    /*
     * Server side page count of a PDF (PdfPageCounter), in this order, stopping at the first success:
     *  pdfinfo: poppler's binary, only when exec() is allowed and the binary exists (null = look in the usual paths)
     *  parser:  a light reader of the trailer / xref (stream-read, never the whole file)
     *  library: smalot/pdfparser, only for files up to library_max_mb, with a memory / time guard
     * All failed: the browser count is kept and the file is marked unverified (the admin checks it).
     */
    'pdf' => [
        'counters' => ['pdfinfo', 'parser', 'library'],
        'pdfinfo_path' => env('PDFINFO_PATH'),
        'library_max_mb' => 30,
        'library_time_limit' => 20,
        // the parser never decompresses more than this from one stream (xref / object stream)
        'parser_max_stream_mb' => 8,
        // the most pages one file may have
        'max_pages' => 2000,
    ],
];
