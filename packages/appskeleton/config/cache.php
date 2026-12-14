<?php

declare(strict_types=1);

return [
    /*
     * Driver cache default: 'file' untuk shared hosting, 'array' untuk test,
     * 'database' bila direktori cache tidak dapat ditulis.
     */
    'default' => env('CACHE_DRIVER', 'file'),

    /*
     * Awalan key; mencegah tabrakan bila satu direktori cache dipakai beberapa aplikasi.
     */
    'prefix' => env('CACHE_PREFIX', 'smile'),

    'stores' => [
        'array' => [
            'driver' => 'array',
        ],
        'file' => [
            'driver' => 'file',
            'path' => 'storage/framework/cache/data',
        ],
        'database' => [
            'driver' => 'database',
            'table' => 'cache',
        ],
    ],
];
