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
            'root' => 'public/storage',
            'url' => '/storage',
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
