<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Routing;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use SmileCore\Http\Exception\MethodNotAllowedHttpException;
use SmileCore\Http\Exception\NotFoundHttpException;
use SmileCore\Routing\Router;
use SmileCore\Tests\Support\Http\FirstMiddleware;

final class RouterTest extends TestCase
{
    public function testMatchesStaticRoute(): void
    {
        $router = new Router();
        $router->get('/about', static fn (): string => 'about');

        $match = $router->dispatch(new ServerRequest('GET', '/about'));

        self::assertSame('/about', $match->route->path);
        self::assertSame([], $match->parameters);
    }

    public function testExtractsPathParameters(): void
    {
        $router = new Router();
        $router->get('/students/{id}', static fn (): string => 'ok');

        $match = $router->dispatch(new ServerRequest('GET', '/students/42'));

        self::assertSame(['id' => '42'], $match->parameters);
    }

    public function testWhereConstraintRejectsNonMatchingValue(): void
    {
        $router = new Router();
        $router->get('/user/{id}', static fn (): string => 'ok')->where('id', '\d+');

        self::assertSame(['id' => '7'], $router->dispatch(new ServerRequest('GET', '/user/7'))->parameters);

        $this->expectException(NotFoundHttpException::class);

        $router->dispatch(new ServerRequest('GET', '/user/abc'));
    }

    public function testGroupsApplyPrefixNameAndMiddleware(): void
    {
        $router = new Router();

        $router->group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => [FirstMiddleware::class]], function (Router $router): void {
            $router->group(['prefix' => 'users', 'as' => 'users.'], function (Router $router): void {
                $router->get('/', static fn (): string => 'ok')->name('index');
            });
        });

        $match = $router->dispatch(new ServerRequest('GET', '/admin/users'));

        self::assertSame('/admin/users', $match->route->path);
        self::assertSame('admin.users.index', $match->route->getName());
        self::assertSame([FirstMiddleware::class], $match->route->middlewareList());
    }

    public function testGroupAttributesDoNotLeakAfterTheClosure(): void
    {
        $router = new Router();
        $router->group(['prefix' => 'admin'], static function (Router $router): void {
            $router->get('/dashboard', static fn (): string => 'ok');
        });

        $router->get('/home', static fn (): string => 'ok');

        self::assertSame('/admin/dashboard', $router->routes()[0]->path);
        self::assertSame('/home', $router->routes()[1]->path);
    }

    public function testUnknownPathThrowsNotFound(): void
    {
        $router = new Router();
        $router->get('/', static fn (): string => 'ok');

        $this->expectException(NotFoundHttpException::class);

        $router->dispatch(new ServerRequest('GET', '/missing'));
    }

    public function testWrongMethodThrowsMethodNotAllowedWithAllowHeader(): void
    {
        $router = new Router();
        $router->post('/submit', static fn (): string => 'ok');

        try {
            $router->dispatch(new ServerRequest('GET', '/submit'));
            self::fail('MethodNotAllowedHttpException tidak dilempar.');
        } catch (MethodNotAllowedHttpException $exception) {
            self::assertSame(405, $exception->status);
            self::assertArrayHasKey('Allow', $exception->headers);
            self::assertStringContainsString('POST', $exception->headers['Allow']);
        }
    }

    public function testHeadRequestMatchesGetRoute(): void
    {
        $router = new Router();
        $router->get('/about', static fn (): string => 'ok');

        self::assertSame('/about', $router->dispatch(new ServerRequest('HEAD', '/about'))->route->path);
    }

    public function testRouteByNameReturnsRegisteredRoute(): void
    {
        $router = new Router();
        $router->get('/tamu', static fn (): string => 'ok')->name('guestbook.index');

        self::assertSame('/tamu', $router->routeByName('guestbook.index')->path);
    }
}
