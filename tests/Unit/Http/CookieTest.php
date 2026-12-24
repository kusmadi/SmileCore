<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\ServerRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SmileCore\Http\Cookie;
use SmileCore\Http\Response;
use SmileCore\Session\ArraySessionStorage;
use SmileCore\Session\SessionManager;

final class CookieTest extends TestCase
{
    public function testHeaderContainsSecurityAttributes(): void
    {
        $header = (new Cookie('smile_session', 'abc', 0, '/', '', true, true, 'Lax'))->toHeader();

        self::assertStringContainsString('smile_session=abc', $header);
        self::assertStringContainsString('HttpOnly', $header);
        self::assertStringContainsString('Secure', $header);
        self::assertStringContainsString('SameSite=Lax', $header);
    }

    public function testExpiryAddsMaxAge(): void
    {
        $header = (new Cookie('smile_session', 'abc', time() + 3600))->toHeader();

        self::assertStringContainsString('Max-Age=', $header);
        self::assertStringContainsString('Expires=', $header);
    }

    public function testSameSiteNoneRequiresSecure(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Cookie('smile_session', 'abc', 0, '/', '', false, true, 'None');
    }

    public function testInvalidNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Cookie('bad name', 'abc');
    }

    public function testSessionManagerIssuesCookieForNewSession(): void
    {
        $manager = new SessionManager(new ArraySessionStorage(), ['name' => 'smile_session', 'lifetime' => 60]);
        $session = $manager->start(new ServerRequest('GET', 'https://example.test/'));
        $session->set('user_id', 7);

        $response = $manager->commit($session, Response::text('ok'));
        $header = $response->getHeaderLine('Set-Cookie');

        self::assertStringContainsString('smile_session=' . $session->id(), $header);
        self::assertStringContainsString('Secure', $header);
        self::assertStringContainsString('HttpOnly', $header);
    }

    public function testUntouchedNewSessionIsNotPersistedAndSendsNoCookie(): void
    {
        $storage = new ArraySessionStorage();
        $manager = new SessionManager($storage, ['name' => 'smile_session']);
        $session = $manager->start(new ServerRequest('GET', 'http://example.test/'));

        $response = $manager->commit($session, Response::text('ok'));

        self::assertFalse($response->hasHeader('Set-Cookie'));
        self::assertNull($storage->read($session->id()));
    }

    public function testSessionManagerDoesNotMarkHttpSessionsSecure(): void
    {
        $manager = new SessionManager(new ArraySessionStorage(), ['name' => 'smile_session']);
        $session = $manager->start(new ServerRequest('GET', 'http://example.test/'));
        $session->set('user_id', 7);

        $header = $manager->commit($session, Response::text('ok'))->getHeaderLine('Set-Cookie');

        self::assertStringNotContainsString('Secure', $header);
    }

    public function testExistingSessionIsRestoredFromCookie(): void
    {
        $storage = new ArraySessionStorage();
        $id = str_repeat('a', 40);
        $storage->write($id, ['user_id' => 9], time() + 60);

        $manager = new SessionManager($storage, ['name' => 'smile_session']);
        $request = (new ServerRequest('GET', 'https://example.test/'))->withCookieParams(['smile_session' => $id]);

        $session = $manager->start($request);

        self::assertSame($id, $session->id());
        self::assertSame(9, $session->get('user_id'));
        self::assertFalse($session->isNew());
    }

    public function testTamperedCookieIdIsIgnored(): void
    {
        $manager = new SessionManager(new ArraySessionStorage(), ['name' => 'smile_session']);
        $request = (new ServerRequest('GET', 'https://example.test/'))->withCookieParams(['smile_session' => 'not-a-valid-id']);

        $session = $manager->start($request);

        self::assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $session->id());
        self::assertTrue($session->isNew());
    }
}
