<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SecondMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        MiddlewareLog::$events[] = 'second.request';

        $response = $handler->handle($request);

        MiddlewareLog::$events[] = 'second.response';

        return $response;
    }
}
