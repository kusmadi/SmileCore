<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\ServerRequest;
use SmileCore\Exception\Handler;
use SmileCore\Foundation\Application;
use SmileCore\Http\Kernel;
use SmileCore\Http\Response;
use SmileCore\Http\ResponseEmitter;

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "vendor/autoload.php belum ada. Jalankan: composer install\n";

    exit(8);
}

require $autoload;

try {
    /** @var Application $app */
    $app = require $basePath . '/bootstrap/app.php';
    $app->boot();
} catch (Throwable $exception) {
    $handler = new Handler(false, $basePath . '/storage/logs/app.log');
    $handler->report($exception);

    (new ResponseEmitter())->emit(Response::text($handler->render($exception), 500));

    exit(1);
}

$kernel = $app->container()->get(Kernel::class);
$response = $kernel->handle(ServerRequest::fromGlobals());

(new ResponseEmitter())->emit($response);
