<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;

final class CsrfTest extends TestCase
{
    private Session $session;
    private Csrf $csrf;

    protected function setUp(): void
    {
        $this->session = new Session(str_repeat('a', 40));
        $this->csrf = new Csrf();
    }

    public function testTokenIsStableForTheSession(): void
    {
        $first = $this->csrf->token($this->session);
        $second = $this->csrf->token($this->session);

        self::assertSame($first, $second);
        self::assertSame(64, strlen($first));
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first);
    }

    public function testValidatesOnlyTheMatchingToken(): void
    {
        $token = $this->csrf->token($this->session);

        self::assertTrue($this->csrf->validate($this->session, $token));
        self::assertFalse($this->csrf->validate($this->session, 'wrong-token'));
        self::assertFalse($this->csrf->validate($this->session, ''));
    }

    public function testTokensDifferBetweenSessions(): void
    {
        $other = new Session(str_repeat('b', 40));

        self::assertNotSame($this->csrf->token($this->session), $this->csrf->token($other));
    }

    public function testFieldIsEscapedHiddenInput(): void
    {
        $field = $this->csrf->field($this->session);

        self::assertStringContainsString('type="hidden"', $field);
        self::assertStringContainsString('name="_token"', $field);
        self::assertMatchesRegularExpression('/value="[a-f0-9]{64}"/', $field);
    }
}
