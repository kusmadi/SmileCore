<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\Routing\Router;
use SmileCore\Routing\UrlGenerator;

final class UrlGeneratorTest extends TestCase
{
    public function testBuildsUrlWithoutParameters(): void
    {
        $router = new Router();
        $router->get('/tamu', static fn (): string => 'ok')->name('guestbook.index');

        self::assertSame('/tamu', (new UrlGenerator($router))->to('guestbook.index'));
    }

    public function testSubstitutesAndEncodesParameters(): void
    {
        $router = new Router();
        $router->get('/tamu/{id}/edit', static fn (): string => 'ok')->name('guestbook.edit');

        $urls = new UrlGenerator($router);

        self::assertSame('/tamu/12/edit', $urls->to('guestbook.edit', ['id' => 12]));
        self::assertSame('/tamu/a%20b/edit', $urls->to('guestbook.edit', ['id' => 'a b']));
    }

    public function testMissingParameterFailsLoudly(): void
    {
        $router = new Router();
        $router->get('/tamu/{id}', static fn (): string => 'ok')->name('guestbook.show');

        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('id');

        (new UrlGenerator($router))->to('guestbook.show');
    }

    public function testUnknownNameFailsLoudly(): void
    {
        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('tidak ditemukan');

        (new UrlGenerator(new Router()))->to('nope');
    }
}
