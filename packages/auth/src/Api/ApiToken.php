<?php

declare(strict_types=1);

namespace SmileCore\Auth\Api;

use DateTimeImmutable;
use DateTimeZone;

/**
 * A stored API token. The plaintext secret is only shown once, when it is issued.
 */
final class ApiToken
{
    /**
     * Request attribute holding the resolved token and its user.
     */
    public const ATTRIBUTE = 'auth.api_token';

    public const USER_ATTRIBUTE = 'auth.user';

    /**
     * @param list<string> $abilities
     */
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $name,
        public readonly array $abilities,
        public readonly ?string $expiresAt = null,
        public readonly ?string $lastUsedAt = null,
    ) {
    }

    public function can(string $ability): bool
    {
        return in_array('*', $this->abilities, true) || in_array($ability, $this->abilities, true);
    }

    public function isExpired(?DateTimeImmutable $now = null): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }

        $expiresAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $this->expiresAt, new DateTimeZone('UTC'));

        if ($expiresAt === false) {
            return true;
        }

        return $expiresAt <= ($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')));
    }
}
