<?php

declare(strict_types=1);

namespace SmileCore\Auth\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Api\ApiException;
use SmileCore\Api\ApiResponse;
use SmileCore\Auth\Api\ApiToken;
use SmileCore\Http\Middleware\RequestId;
use SmileCore\Security\RateLimiter;

/**
 * Rate limit per API token (blueprint §40).
 *
 * The budget is shared by every endpoint (`/api/v1/students`, `/api/v1/me`, ...) so a token
 * cannot multiply it by spreading requests across paths. It must run after `auth.api`; the
 * route or `api.middleware` list controls that order.
 */
final class ThrottleApiToken implements MiddlewareInterface
{
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly int $maxAttempts = 120,
        private readonly int $decaySeconds = 60,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $token = $request->getAttribute(ApiToken::ATTRIBUTE);

        if (!$token instanceof ApiToken) {
            throw ApiException::unauthorized(
                'Rate limit per token membutuhkan middleware auth.api sebelumnya.',
            );
        }

        $key = $this->key($token->id);

        $result = $this->limiter->attempt($key, $this->maxAttempts, $this->decaySeconds);

        if (!$result['allowed']) {
            $retryAfter = max(1, $result['retryAfter']);
            $requestId = $request->getAttribute(RequestId::ATTRIBUTE);

            return ApiResponse::error(
                'too_many_requests',
                sprintf('Terlalu banyak permintaan untuk token ini. Coba lagi dalam %d detik.', $retryAfter),
                429,
                [],
                is_string($requestId) ? $requestId : null,
                [
                    'Retry-After' => (string) $retryAfter,
                    'X-RateLimit-Limit' => (string) $this->maxAttempts,
                    'X-RateLimit-Remaining' => '0',
                ],
            );
        }

        $attempts = $result['attempts'];

        return $handler->handle($request)
            ->withHeader('X-RateLimit-Limit', (string) $this->maxAttempts)
            ->withHeader('X-RateLimit-Remaining', (string) max(0, $this->maxAttempts - $attempts));
    }

    private function key(int $tokenId): string
    {
        return hash('sha256', 'api-token|' . $tokenId);
    }
}
