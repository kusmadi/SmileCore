<?php

declare(strict_types=1);

return [
    /*
     * Path yang dikecualikan dari pemeriksaan CSRF (fnmatch), untuk endpoint
     * yang diautentikasi dengan cara lain (mis. webhook bertanda tangan).
     */
    'csrf_except' => [],

    /*
     * Override header keamanan. Kosong = pakai default framework.
     */
    'headers' => [],

    /*
     * Batas ukuran body request (byte). Badan yang lebih besar ditolak dengan 413
     * sebelum controller dijalankan. Batas upload per file ada di config/storage.php.
     */
    'max_body_bytes' => 10 * 1024 * 1024,

    /*
     * Content-Security-Policy dengan nonce per respons. Inline <script> harus memakai
     * nonce dari helper csp_nonce(). 'unsafe-inline' hanya dipakai untuk style.
     */
    'csp' => [
        'enabled' => true,
        'report_only' => false,
        // Sumber tambahan, mis. "'self'" sudah otomatis.
        'script_src' => [],
        'style_src' => [],
        // Override/penambahan direktif lain, mis. ['connect-src' => ["'self'", 'https://api.example.test']]
        'directives' => [],
    ],

    /*
     * HSTS hanya dikirim pada request HTTPS.
     */
    'hsts' => [
        'enabled' => true,
        'max_age' => 31_536_000,
        'include_subdomains' => true,
        'preload' => false,
    ],

    /*
     * CORS tertutup secara default: hanya Origin yang persis terdaftar yang dilayani.
     * Jangan gunakan '*' bila 'credentials' true.
     */
    'cors' => [
        'enabled' => false,
        'allowed_origins' => [],
        'allowed_methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
        'allowed_headers' => 'Content-Type, Accept, Authorization, X-CSRF-TOKEN, X-Requested-With',
        'exposed_headers' => '',
        'credentials' => false,
        'max_age' => 600,
    ],
];
