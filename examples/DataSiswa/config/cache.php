<?php

declare(strict_types=1);

return [
    'default' => env('CACHE_DRIVER', 'file'),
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
