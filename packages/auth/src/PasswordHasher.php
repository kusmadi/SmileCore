<?php

declare(strict_types=1);

namespace SmileCore\Auth;

/**
 * Password hashing through PHP's own API only (blueprint §13.1 no. 16). Argon2id is used
 * when the runtime provides it; otherwise PASSWORD_DEFAULT remains the fallback.
 */
final class PasswordHasher
{
    public function hash(string $password): string
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

        return password_hash($password, $algorithm);
    }

    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

        return password_needs_rehash($hash, $algorithm);
    }
}
