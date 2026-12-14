<?php

declare(strict_types=1);

namespace SmileCore\Auth\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\Gate;
use SmileCore\Exception\SmileException;
use SmileCore\Http\Middleware\MiddlewareWithArgument;
use SmileCore\Http\Response;
use SmileCore\Session\Session;

/**
 * Route middleware `can:<permission>` (blueprint §9.3). It is the backend check; hiding a
 * menu item is never sufficient authorization.
 */
final class Can implements MiddlewareWithArgument
{
    private string $permission = '';

    public function __construct(
        private readonly Auth $auth,
        private readonly Gate $gate,
    ) {
    }

    public function withArgument(string $argument): self
    {
        $clone = clone $this;
        $clone->permission = trim($argument);

        return $clone;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->permission === '') {
            throw new SmileException('Middleware can: membutuhkan nama permission, mis. can:students.create.');
        }

        $session = $request->getAttribute(Session::class);

        if (!$session instanceof Session) {
            throw new SmileException('Can harus dijalankan setelah StartSession.');
        }

        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->wantsJson($request)
                ? Response::json(['message' => 'Tidak terautentikasi.'], 401)
                : Response::redirect('/login', 302);
        }

        if ($this->gate->denies($user, $this->permission)) {
            return $this->wantsJson($request)
                ? Response::json(['message' => 'Akses ditolak.'], 403)
                : Response::html('<!doctype html><html lang="id"><head><meta charset="utf-8"><title>403</title></head><body><h1>403 — Akses ditolak</h1><p>Anda tidak memiliki izin untuk tindakan ini.</p></body></html>', 403);
        }

        return $handler->handle($request);
    }

    private function wantsJson(ServerRequestInterface $request): bool
    {
        return str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_starts_with($request->getUri()->getPath(), '/api/');
    }
}
