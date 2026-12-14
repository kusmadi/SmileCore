<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Session;

use PHPUnit\Framework\TestCase;
use SmileCore\Session\Session;

final class SessionTest extends TestCase
{
    public function testStoresAndRemovesValues(): void
    {
        $session = new Session(str_repeat('a', 40));

        self::assertFalse($session->has('user_id'));
        $session->set('user_id', 7);

        self::assertSame(7, $session->get('user_id'));
        self::assertTrue($session->has('user_id'));
        self::assertTrue($session->isDirty());

        $session->remove('user_id');

        self::assertFalse($session->has('user_id'));
        self::assertNull($session->get('user_id', null));
    }

    public function testRegenerateCreatesNewIdAndKeepsData(): void
    {
        $session = new Session(str_repeat('a', 40), ['user_id' => 7], false);
        $before = $session->id();

        $session->regenerate();

        self::assertNotSame($before, $session->id());
        self::assertSame(40, strlen($session->id()));
        self::assertSame(7, $session->get('user_id'));
        self::assertTrue($session->isDirty());
    }

    public function testInvalidateClearsDataAndRotatesId(): void
    {
        $session = new Session(str_repeat('a', 40), ['user_id' => 7], false);
        $before = $session->id();

        $session->invalidate();

        self::assertNotSame($before, $session->id());
        self::assertSame([], $session->all());
    }

    public function testNewSessionIsNotDirtyUntilChanged(): void
    {
        $session = new Session(str_repeat('a', 40));

        self::assertTrue($session->isNew());
        self::assertFalse($session->isDirty());
    }

    public function testGeneratedIdsAreRandomHex(): void
    {
        $first = Session::generateId();
        $second = Session::generateId();

        self::assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $first);
        self::assertNotSame($first, $second);
    }
}
