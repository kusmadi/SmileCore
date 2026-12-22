<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use DateTimeImmutable;
use DateTimeZone;
use SmileCore\Database\Connection\Connection;
use SmileCore\Http\Cookie;
use SmileCore\Session\Session;

/**
 * "Remember me" login with a selector/validator cookie.
 *
 * The cookie holds `selector:validator`. Only the SHA-256 of the validator is stored, so a
 * database leak does not allow anyone to log in. The user's password hash at issue time is
 * stored too: a password change or reset invalidates every remembered device without extra
 * work in the reset flow.
 *
 * Tokens are never rotated per request (that would write to the database on every page
 * view); they expire after `remember.lifetime_days` and are deleted on logout.
 */
final class RememberMe
{
    public const TABLE = 'remember_tokens';

    public const DEFAULT_COOKIE = 'smile_remember';

    private const SELECTOR_PATTERN = '/^[a-f0-9]{32}$/';

    private const VALIDATOR_PATTERN = '/^[a-f0-9]{64}$/';

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly array $config = [],
    ) {
    }

    public function enabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    public function cookieName(): string
    {
        $name = $this->config['cookie'] ?? self::DEFAULT_COOKIE;

        return is_string($name) && $name !== '' ? $name : self::DEFAULT_COOKIE;
    }

    public function lifetimeDays(): int
    {
        $days = $this->config['lifetime_days'] ?? 30;

        return max(1, is_numeric($days) ? (int) $days : 30);
    }

    /**
     * Stores a new token for the user and returns the cookie value.
     */
    public function issue(User $user): string
    {
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $now = gmdate('Y-m-d H:i:s');

        $this->connection->table(self::TABLE)->insert([
            'selector' => $selector,
            'validator_hash' => hash('sha256', $validator),
            'user_id' => (int) $user->getKey(),
            'password_hash' => (string) $user->getAttribute('password'),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $this->lifetimeDays() * 86400),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (random_int(1, 20) === 1) {
            $this->prune();
        }

        return $selector . ':' . $validator;
    }

    /**
     * Validates a cookie value and logs the user in when it is valid.
     *
     * Invalid, expired, or stale tokens return null without touching the session, so a
     * copied or edited cookie cannot half-authenticate a visitor.
     */
    public function consume(string $value, Session $session, Auth $auth): ?User
    {
        $user = $this->user($value, $auth);

        if ($user === null) {
            return null;
        }

        $auth->login($session, $user);

        return $user;
    }

    /**
     * Validates a cookie and returns its user without changing the session.
     *
     * The caller decides whether to log in, or to send the visitor to the two-factor
     * challenge first (the cookie alone must not skip the second factor).
     */
    public function user(string $value, Auth $auth): ?User
    {
        [$selector, $validator] = $this->parse($value);

        if ($selector === '' || $validator === '') {
            return null;
        }

        $row = $this->connection->table(self::TABLE)->where('selector', $selector)->first();

        if (!is_array($row)) {
            return null;
        }

        // expires_at ditulis dengan gmdate() (UTC); parse sebagai UTC agar masa berlaku
        // token tidak bergeser mengikuti zona waktu PHP.
        $expiresAt = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            (string) ($row['expires_at'] ?? ''),
            new DateTimeZone('UTC'),
        );
        $valid = hash_equals((string) ($row['validator_hash'] ?? ''), hash('sha256', $validator))
            && $expiresAt !== false
            && $expiresAt->getTimestamp() > time();

        if (!$valid) {
            $this->connection->table(self::TABLE)->where('selector', $selector)->delete();

            return null;
        }

        $class = $auth->userModel();
        $user = $class::query()->where('id', (int) ($row['user_id'] ?? 0))->first();

        if (!$user instanceof User || !$user->isActive()) {
            $this->revoke($value);

            return null;
        }

        // A password change or reset must end every remembered session.
        if (!hash_equals((string) $user->getAttribute('password'), (string) ($row['password_hash'] ?? ''))) {
            $this->revoke($value);

            return null;
        }

        return $user;
    }

    public function revoke(string $value): void
    {
        [$selector] = $this->parse($value);

        if ($selector !== '') {
            $this->connection->table(self::TABLE)->where('selector', $selector)->delete();
        }
    }

    public function revokeUser(int $userId): void
    {
        $this->connection->table(self::TABLE)->where('user_id', $userId)->delete();
    }

    public function cookie(string $value, bool $secure): Cookie
    {
        return new Cookie(
            $this->cookieName(),
            $value,
            time() + $this->lifetimeDays() * 86400,
            '/',
            '',
            $secure,
            true,
            'Lax',
        );
    }

    public function forgetCookie(bool $secure): Cookie
    {
        return new Cookie($this->cookieName(), '', time() - 3600, '/', '', $secure, true, 'Lax');
    }

    private function prune(): void
    {
        $this->connection->table(self::TABLE)
            ->where('expires_at', '<', gmdate('Y-m-d H:i:s'))
            ->delete();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parse(string $value): array
    {
        $parts = explode(':', $value, 2);

        if (count($parts) !== 2) {
            return ['', ''];
        }

        [$selector, $validator] = $parts;

        if (preg_match(self::SELECTOR_PATTERN, $selector) !== 1 || preg_match(self::VALIDATOR_PATTERN, $validator) !== 1) {
            return ['', ''];
        }

        return [$selector, $validator];
    }
}
