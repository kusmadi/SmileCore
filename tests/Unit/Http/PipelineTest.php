<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Container\Container;
use SmileCore\Exception\SmileException;
use SmileCore\Http\CallableRequestHandler;
use SmileCore\Http\Pipeline;
use SmileCore\Http\Response;
use SmileCore\Tests\Support\Http\BlockingMiddleware;
use SmileCore\Tests\Support\Http\FirstMiddleware;
use SmileCore\Tests\Support\Http\MiddlewareLog;
use SmileCore\Tests\Support\Http\SecondMiddleware;

final class PipelineTest extends TestCase
{
    protected function setUp(): void
    {
        MiddlewareLog::reset();
    }

    public function testMiddlewareRunInGivenOrder(): void
    {
        $pipeline = new Pipeline(new Container(), [FirstMiddleware::class, SecondMiddleware::class]);

        $response = $pipeline->handle(
            new ServerRequest('GET', '/'),
            new CallableRequestHandler(static function (): ResponseInterface {
                MiddlewareLog::$events[] = 'handler';

                return Response::text('ok');
            }),
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['first.request', 'second.request', 'handler', 'second.response', 'first.response'],
            MiddlewareLog::$events,
        );
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $called = false;

        $pipeline = new Pipeline(new Container(), [BlockingMiddleware::class]);
        $response = $pipeline->handle(
            new ServerRequest('GET', '/'),
            new CallableRequestHandler(static function () use (&$called): ResponseInterface {
                $called = true;

                return Response::text('handler');
            }),
        );

        self::assertFalse($called);
        self::assertSame(403, $response->getStatusCode());
        self::assertSame('blocked', (string) $response->getBody());
    }

    public function testAcceptsMiddlewareInstances(): void
    {
        $pipeline = new Pipeline(new Container(), [new BlockingMiddleware()]);

        $response = $pipeline->handle(
            new ServerRequest('GET', '/'),
            new CallableRequestHandler(static fn (): ResponseInterface => Response::text('ok')),
        );

        self::assertSame(403, $response->getStatusCode());
    }

    public function testRejectsEntriesThatAreNotMiddleware(): void
    {
        $pipeline = new Pipeline(new Container(), [\stdClass::class]);

        $this->expectException(SmileException::class);

        $pipeline->handle(
            new ServerRequest('GET', '/'),
            new CallableRequestHandler(static fn (): ResponseInterface => Response::text('ok')),
        );
    }

    public function testMiddlewareReceivesTheSameRequest(): void
    {
        $middleware = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request->withAttribute('touched', true));
            }
        };

        $seen = null;
        $pipeline = new Pipeline(new Container(), [$middleware]);
        $pipeline->handle(
            new ServerRequest('GET', '/'),
            new CallableRequestHandler(function (ServerRequestInterface $request) use (&$seen): ResponseInterface {
                $seen = $request->getAttribute('touched');

                return Response::noContent();
            }),
        );

        self::assertTrue($seen);
    }
}
