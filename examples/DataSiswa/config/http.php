<?php

declare(strict_types=1);

use SmileCore\Http\Middleware\HandleCors;
use SmileCore\Http\Middleware\RequestId;
use SmileCore\Http\Middleware\RequestSizeLimit;
use SmileCore\Http\Middleware\SecurityHeaders;
use SmileCore\Http\Middleware\StartSession;
use SmileCore\Http\Middleware\VerifyCsrfToken;

return [
    /*
     * Middleware global, dijalankan berurutan: yang pertama paling luar.
     * StartSession harus sebelum VerifyCsrfToken (token disimpan di session).
     */
    'middleware' => [
        RequestId::class,
        SecurityHeaders::class,
        RequestSizeLimit::class,
        HandleCors::class,
        StartSession::class,
        VerifyCsrfToken::class,
    ],

    /*
     * File route yang dimuat saat aplikasi boot. Masing-masing mengembalikan
     * closure yang menerima instance Router.
     */
    'routes' => [
        '__bake_routes_api_php' => 'routes/api.php',
        
        'routes/web.php',
    ],
];
