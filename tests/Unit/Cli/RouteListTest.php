<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Cli;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Support\RouteList;
use SmileCore\Routing\Router;
use SmileCore\Tests\Support\Http\FirstMiddleware;

final class RouteListTest extends TestCase
{
    public function testFormatsRoutesForTheTable(): void
    {
        $router = new Router();
        $router->get('/tamu', [\stdClass::class, 'index'])
            ->name('guestbook.index')
            ->middleware(FirstMiddleware::class);

        $rows = RouteList::rows($router);

        self::assertCount(1, $rows);
        self::assertSame('GET', $rows[0]['method']);
        self::assertSame('/tamu', $rows[0]['uri']);
        self::assertSame('guestbook.index', $rows[0]['name']);
        self::assertSame('FirstMiddleware', $rows[0]['middleware']);
        self::assertSame('stdClass@index', $rows[0]['action']);
    }

    public function testUsesDashForMissingNameAndMiddleware(): void
    {
        $router = new Router();
        $router->get('/', static fn (): string => 'ok');

        $rows = RouteList::rows($router);

        self::assertSame('-', $rows[0]['name']);
        self::assertSame('-', $rows[0]['middleware']);
        self::assertSame('Closure', $rows[0]['action']);
    }
}
