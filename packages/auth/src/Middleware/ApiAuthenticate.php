<?php

declare(strict_types=1);

namespace SmileCore\Auth\Middleware;

use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Api\ApiException;
use SmileCore\Auth\Api\ApiToken;
use SmileCore\Auth\Api\ApiTokenStore;
use SmileCore\Auth\User;
use SmileCore\Http\Middleware\MiddlewareWithArgument;

/**
 * Authenticates `/api/*` from `Authorization: Bearer <token>`.
 *
 * The route may require one ability with `->middleware('auth.api:students.read')`; tokens
 * with `*` pass every check. The resolved user and token are exposed as request attributes
 * ({@see ApiToken::USER_ATTRIBUTE}, {@see ApiToken::ATTRIBUTE}) for controllers.
 */
final class ApiAuthenticate implements MiddlewareWithArgument
{
    private ?string $ability = null;

    /**
     * @param class-string<User> $userModel
     */
    public function __construct(
        private readonly ApiTokenStore $tokens,
        private readonly string $userModel = User::class,
    ) {
    }

    public function withArgument(string $argument): self
    {
        $argument = trim($argument);

        if ($argument === '' || preg_match('/^[A-Za-z0-9_.:-]+$/', $argument) !== 1) {
            throw new InvalidArgumentException(sprintf('Ability middleware auth.api tidak valid: "%s".', $argument));
        }

        $clone = clone $this;
        $clone->ability = $argument;

        return $clone;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $plainText = $this->bearerToken($request);

        if ($plainText === null) {
            throw ApiException::unauthorized('Header Authorization: Bearer <token> diperlukan.');
        }

        $token = $this->tokens->find($plainText);

        if (!$token instanceof ApiToken) {
            throw ApiException::unauthorized('Token API tidak valid atau sudah kedaluwarsa.');
        }

        if ($this->ability !== null && !$token->can($this->ability)) {
            throw ApiException::forbidden(sprintf('Token tidak memiliki izin "%s".', $this->ability));
        }

        $user = $this->user($token->userId);

        if (!$user instanceof User || !$user->isActive()) {
            throw ApiException::unauthorized('Pengguna token tidak ditemukan atau tidak aktif.');
        }

        return $handler->handle($request
            ->withAttribute(ApiToken::ATTRIBUTE, $token)
            ->withAttribute(ApiToken::USER_ATTRIBUTE, $user));
    }

    private function bearerToken(ServerRequestInterface $request): ?string
    {
        $header = trim($request->getHeaderLine('Authorization'));

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    private function user(int $userId): ?User
    {
        $class = $this->userModel;
        $user = $class::query()->where('id', $userId)->first();

        return $user instanceof User ? $user : null;
    }
}
