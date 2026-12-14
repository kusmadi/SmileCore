<?php

declare(strict_types=1);

namespace SmileCore\Auth\Api;

/**
 * A newly created token: `plainText` is the only copy of the secret and is not stored.
 */
final class IssuedApiToken
{
    public function __construct(
        public readonly string $plainText,
        public readonly ApiToken $token,
    ) {
    }
}
