<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use SmileCore\Database\Connection\Connection;
use SmileCore\Exception\SmileException;

/**
 * Email verification tokens (PHASE 5 follow-up).
 *
 * The token is stateless: `base64url(user id|expiry|email hash)` plus an HMAC-SHA256 with
 * `APP_KEY`. Nothing secret is stored in the database, and the email hash means a changed
 * address invalidates every link issued for the old one. Verifying only sets
 * `email_verified_at`; login gating lives in the controllers and the `verified` middleware.
 */
final class EmailVerification
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $key,
        private readonly int $expiresMinutes = 60,
        private readonly string $userModel = User::class,
    ) {
    }

    public function issue(User $user): string
    {
        $payload = implode('|', [
            (int) $user->getKey(),
            time() + max(1, $this->expiresMinutes) * 60,
            $this->emailHash((string) $user->getAttribute('email')),
        ]);

        return self::encode($payload) . '.' . $this->sign($payload);
    }

    public function consume(string $token): ?User
    {
        [$encoded, $signature] = array_pad(explode('.', $token, 2), 2, '');

        if ($encoded === '' || $signature === '') {
            return null;
        }

        $payload = self::decode($encoded);

        if ($payload === null) {
            return null;
        }

        if (!hash_equals($this->sign($payload), $signature)) {
            return null;
        }

        $parts = explode('|', $payload);

        if (count($parts) !== 3) {
            return null;
        }

        [$id, $expires, $emailHash] = $parts;

        if (preg_match('/^\d+$/', $id) !== 1 || preg_match('/^\d+$/', $expires) !== 1 || (int) $expires < time()) {
            return null;
        }

        $class = $this->userModel;

        if (!is_a($class, User::class, true)) {
            return null;
        }

        $user = $class::query()->where('id', (int) $id)->first();

        if (!$user instanceof User || !$user->isActive()) {
            return null;
        }

        if (!hash_equals($emailHash, $this->emailHash((string) $user->getAttribute('email')))) {
            return null;
        }

        if (self::isVerified($user)) {
            return $user;
        }

        $this->connection->table('users')
            ->where('id', (int) $user->getKey())
            ->update(['email_verified_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s')]);

        return $user;
    }

    public static function isVerified(User $user): bool
    {
        $value = $user->getAttribute('email_verified_at');

        return $value !== null && $value !== '';
    }

    private function sign(string $payload): string
    {
        if ($this->key === '') {
            throw new SmileException('Verifikasi email membutuhkan APP_KEY; isi APP_KEY minimal 32 karakter di .env.');
        }

        return hash_hmac('sha256', $payload, $this->key);
    }

    private function emailHash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }

    private static function encode(string $payload): string
    {
        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }

    private static function decode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return is_string($decoded) && $decoded !== '' ? $decoded : null;
    }
}
