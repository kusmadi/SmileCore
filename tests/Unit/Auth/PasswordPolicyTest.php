<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use SmileCore\Auth\PasswordPolicy;

final class PasswordPolicyTest extends TestCase
{
    public function testRejectsOverlongPassword(): void
    {
        $errors = (new PasswordPolicy())->validate(str_repeat('a', 4097));

        self::assertContains('Password maksimal 4096 karakter.', $errors);
    }
}
