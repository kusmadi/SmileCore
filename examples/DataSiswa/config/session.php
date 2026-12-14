<?php

declare(strict_types=1);

return [
    // 'file' untuk shared hosting, 'array' untuk test.
    'driver' => env('SESSION_DRIVER', 'file'),
    'name' => env('SESSION_COOKIE', 'smile_session'),
    // Menit.
    'lifetime' => 120,
    'path' => '/',
    'domain' => env('SESSION_DOMAIN', ''),
    // null = otomatis: Secure hanya bila request HTTPS.
    'secure' => null,
    'same_site' => 'Lax',
];
