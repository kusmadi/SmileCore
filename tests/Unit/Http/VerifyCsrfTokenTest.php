<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Http\Middleware\VerifyCsrfToken;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;

final class VerifyCsrfTokenTest extends TestCase
{
    public function testBearerTokenRequestSkipsCsrfWithoutASession(): void
    {
        $middleware = new VerifyCsrfToken(new Csrf());
        $request = (new ServerRequest('POST', '/api/v1/students'))
            ->withHeader('Authorization', 'Bearer smile_token');

        $response = $middleware->process($request, $this->handler());

        self::assertSame(204, $response->getStatusCode());
    }

    public function testBearerTokenDoesNotSkipCsrfOnWebRoutes(): void
    {
        $middleware = new VerifyCsrfToken(new Csrf());
        $request = (new ServerRequest('POST', '/students'))
            ->withAttribute(Session::class, new Session('test-session'))
            ->withHeader('Authorization', 'Bearer fake-token');

        $response = $middleware->process($request, $this->handler());

        self::assertSame(403, $response->getStatusCode());
    }

    private function handler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return Response::noContent();
            }
        };
    }
}
