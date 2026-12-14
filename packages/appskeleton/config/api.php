<?php

declare(strict_types=1);

use SmileCore\Foundation\Version;

return [
    /*
     * Versi default untuk `php smile api:docs`.
     */
    'default_version' => 'v1',

    /*
     * Setiap versi mendapat prefix /api/<versi>. File route mendaftarkan path tanpa
     * prefix, sehingga controller yang sama dapat melayani lebih dari satu versi.
     */
    'versions' => [
        'v1' => [
            'routes' => [
                'routes/api.php',
            ],
            'deprecated' => false,
            // 'sunset' => 'Wed, 31 Dec 2027 23:59:59 GMT',
        ],
    ],

    /*
     * Middleware yang dijalankan untuk semua route API, setelah middleware versi.
     * "throttle" memakai RateLimiter (60 request/menit per IP secara default).
     *
     * Route yang butuh pengguna menambahkan ->middleware('auth.api') atau
     * ->middleware('auth.api:students.read') untuk memeriksa ability token. Middleware itu
     * berasal dari smilecore/auth, jadi jalankan `php smile auth:install` lebih dulu.
     *
     * Untuk mewajibkan token di seluruh API sekaligus membatasi per token, letakkan
     * keduanya di sini dengan auth.api lebih dulu (throttle.api membaca token):
     *
     *     'middleware' => ['throttle', 'auth.api', 'throttle.api'],
     */
    'middleware' => [
        'throttle',
    ],

    /*
     * Metadata OpenAPI. `operations` boleh menimpa satu operasi dengan key
     * "GET /api/v1/students"; `schemas` menambahkan komponen schema.
     */
    'openapi' => [
        'title' => env('APP_NAME', 'SmileCore') . ' API',
        'version' => Version::CURRENT,
        'description' => 'REST API SmileCore. Respons sukses: {"data": ...}. Respons gagal: {"error": {"code", "message", "details", "request_id"}}.',
        'servers' => [
            ['url' => env('APP_URL', 'http://127.0.0.1:8000')],
        ],
        // Contoh Bearer token: uncomment bila route memakai auth.api.
        // 'security' => [['bearerAuth' => []]],
        // 'security_schemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer']],
        'security' => [],
        'schemas' => [],
        'operations' => [],
    ],
];
