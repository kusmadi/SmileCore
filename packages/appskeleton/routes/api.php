<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use SmileCore\Api\ApiResponse;
use SmileCore\Foundation\Version;
use SmileCore\Routing\Router;

/**
 * Route API. Path di sini relatif terhadap /api/<versi> dari config/api.php.
 *
 * Respons memakai ApiResponse agar bentuk sukses/gagal konsisten.
 */
return function (Router $router): void {
    $router->get('/health', static function (): ResponseInterface {
        return ApiResponse::data([
            'status' => 'ok',
            'version' => Version::current(),
        ]);
    })->name('health');
};
