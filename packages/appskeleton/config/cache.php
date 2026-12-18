<?php

declare(strict_types=1);

return [
    /*
     * Driver cache default: 'file' untuk shared hosting, 'array' untuk test,
     * 'database' bila direktori cache tidak dapat ditulis, 'redis' bila server Redis dipakai.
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
        'redis' => [
            'driver' => 'redis',
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int) env('REDIS_PORT', '6379'),
            'password' => env('REDIS_PASSWORD', null),
            'database' => (int) env('REDIS_DB', '0'),
            'timeout' => 2.0,
            'tls' => false,
        ],
    ],
];
