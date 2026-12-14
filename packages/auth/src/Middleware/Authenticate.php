<?php

declare(strict_types=1);

namespace SmileCore\Auth\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Auth\Auth;
use SmileCore\Http\Response;
use SmileCore\Session\Session;

/**
 * Rejects guests, remembering the local path they wanted first. The intended URL is always
 * a path on this host, which removes open-redirect risk from the login flow.
 */
final class Authenticate implements MiddlewareInterface
{
    public const INTENDED_KEY = 'url.intended';

    public function __construct(
        private readonly Auth $auth,
        private readonly string $loginPath = '/login',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $request->getAttribute(Session::class);

        if (!$session instanceof Session) {
            throw new \SmileCore\Exception\SmileException('Authenticate harus dijalankan setelah StartSession.');
        }

        if ($this->auth->check($session)) {
            return $handler->handle($request);
        }

        if ($this->wantsJson($request)) {
            return Response::json(['message' => 'Tidak terautentikasi.'], 401);
        }

        if (in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            $session->set(self::INTENDED_KEY, $request->getUri()->getPath());
        }

        return Response::redirect($this->loginPath, 302);
    }

    private function wantsJson(ServerRequestInterface $request): bool
    {
        $accept = $request->getHeaderLine('Accept');
        $path = $request->getUri()->getPath();

        return str_contains($accept, 'application/json') || str_starts_with($path, '/api/');
    }
}
