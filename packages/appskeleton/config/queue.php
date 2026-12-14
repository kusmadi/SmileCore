<?php

declare(strict_types=1);

return [
    /*
     * Driver default: "sync" menjalankan job langsung tanpa tabel, "database"
     * menyimpan job agar diproses cron, "array" hanya untuk test.
     */
    'default' => env('QUEUE_CONNECTION', 'sync'),

    'default_queue' => 'default',

    /*
     * Default bila job tidak mengimplementasikan SmileCore\Queue\ConfigurableJob.
     */
    'max_attempts' => 3,
    'retry_after' => 60,

    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],
        'array' => [
            'driver' => 'array',
        ],
        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'failed_table' => 'failed_jobs',
            // Reservasi lebih lama dari ini dianggap worker mati dan boleh diambil ulang.
            'stale_after' => 300,
        ],
    ],
];
