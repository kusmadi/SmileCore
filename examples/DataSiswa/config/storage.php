<?php

declare(strict_types=1);

return [
    'default' => 'private',
    'disks' => [
        'private' => [
            'driver' => 'local',
            'root' => 'storage/app/private',
        ],
        'public' => [
            'driver' => 'local',
            'root' => 'public/storage',
            'url' => '/storage',
        ],
    ],
    'uploads' => [
        'disk' => 'private',
        'directory' => 'uploads',
        'max_bytes' => 5 * 1024 * 1024,
        'mime' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
        ],
        'max_image_pixels' => 40_000_000,
    ],
];
