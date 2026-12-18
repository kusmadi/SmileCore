<?php

declare(strict_types=1);

return [
    /*
     * Disk default untuk upload. 'private' berada di luar public/, sehingga file tidak
     * dapat diakses langsung lewat URL.
     */
    'default' => 'private',

    'disks' => [
        'private' => [
            'driver' => 'local',
            'root' => 'storage/app/private',
        ],
        'public' => [
            'driver' => 'local',
            'root' => 'storage/app/public',
            'url' => '/storage',
        ],
        // Contoh disk S3-compatible; aktifkan dengan mengisi kredensial.
        's3' => [
            'driver' => 's3',
            'bucket' => env('S3_BUCKET', ''),
            'region' => env('S3_REGION', ''),
            'key' => env('S3_ACCESS_KEY', ''),
            'secret' => env('S3_SECRET_KEY', ''),
            'endpoint' => env('S3_ENDPOINT', null),
            'url' => env('S3_URL', null),
        ],
    ],

    'uploads' => [
        'disk' => 'private',
        'directory' => 'uploads',
        // 5 MB; batas body request ada di config/security.php.
        'max_bytes' => 5 * 1024 * 1024,
        // MIME hasil deteksi finfo => ekstensi file yang disimpan.
        'mime' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
        ],
        // Batas piksel gambar untuk mencegah decompression bomb.
        'max_image_pixels' => 40_000_000,
        // Re-encode gambar lewat GD untuk membuang metadata dan payload tambahan.
        // Matikan hanya bila hosting tidak punya ekstensi gd; upload gambar lalu ditolak.
        'reencode_images' => true,
        // Pemindai antivirus opsional (ClamAV/clamdscan). Nonaktif secara default.
        'clamav' => [
            'enabled' => false,
            'command' => '/usr/bin/clamdscan',
            'timeout' => 10,
        ],
    ],
];
