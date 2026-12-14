<?php

declare(strict_types=1);

return [
    /*
     * Path yang dikecualikan dari pemeriksaan CSRF (fnmatch), untuk endpoint
     * yang diautentikasi dengan cara lain (mis. webhook bertanda tangan).
     */
    'csrf_except' => [
        'api/*',
    ],

    /*
     * Override header keamanan. Kosong = pakai default framework.
     */
    'headers' => [],

    /*
     * Batas ukuran body request (byte); lebih besar dari ini ditolak dengan 413.
     */
    'max_body_bytes' => 10 * 1024 * 1024,

    /*
     * CSP dengan nonce per respons; inline <script> memakai csp_nonce().
     */
    'csp' => [
        'enabled' => true,
        'report_only' => false,
        'script_src' => [],
        'style_src' => [],
        'directives' => [],
    ],

    'hsts' => [
        'enabled' => true,
        'max_age' => 31_536_000,
        'include_subdomains' => true,
        'preload' => false,
    ],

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
