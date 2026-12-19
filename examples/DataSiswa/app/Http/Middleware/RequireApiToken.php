<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Api\ApiResponse;
use SmileCore\Http\Middleware\RequestId;

/**
 * Requires `Authorization: Bearer <API_TOKEN>` for write endpoints.
 *
 * The expected token comes from `API_TOKEN` in `.env`. If no token is configured, every
 * request is rejected so the endpoint never stays open by accident.
 */
final class RequireApiToken implements MiddlewareInterface
{
    public function __construct(private readonly ?string $token = null)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $expected = $this->token ?? (string) env('API_TOKEN', '');

        if ($expected === '') {
            return $this->error($request, 'service_unavailable', 'API token belum dikonfigurasi.', 503);
        }

        $provided = $this->bearerToken($request);

        if ($provided === null) {
            return $this->error($request, 'unauthorized', 'Header Authorization: Bearer <token> diperlukan.', 401);
        }

        if (!hash_equals($expected, $provided)) {
            return $this->error($request, 'unauthorized', 'Token API tidak valid.', 401);
        }

        return $handler->handle($request);
    }

    private function bearerToken(ServerRequestInterface $request): ?string
    {
        $header = trim($request->getHeaderLine('Authorization'));

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    private function error(ServerRequestInterface $request, string $code, string $message, int $status): ResponseInterface
    {
        $requestId = $request->getAttribute(RequestId::ATTRIBUTE);
        $headers = $status === 401 ? ['WWW-Authenticate' => 'Bearer'] : [];

        return ApiResponse::error($code, $message, $status, [], is_string($requestId) ? $requestId : null, $headers);
    }
}
