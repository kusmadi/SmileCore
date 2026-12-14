<?php

declare(strict_types=1);

namespace SmileCore\Auth\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\EmailVerification;
use SmileCore\Http\Response;
use SmileCore\Session\Session;

/**
 * Requires a logged-in user with a confirmed email address.
 *
 * Guests get the same redirect as `auth`; a logged-in but unverified user gets 403 with a
 * message and no redirect loop. JSON clients (and `/api/*`) receive a JSON body.
 */
final class Verified implements MiddlewareInterface
{
    public function __construct(
        private readonly Auth $auth,
        private readonly string $loginPath = '/login',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $request->getAttribute(Session::class);

        if (!$session instanceof Session) {
            throw new \SmileCore\Exception\SmileException('Verified harus dijalankan setelah StartSession.');
        }

        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->wantsJson($request)
                ? Response::json(['message' => 'Tidak terautentikasi.'], 401)
                : Response::redirect($this->loginPath, 302);
        }

        if (EmailVerification::isVerified($user)) {
            return $handler->handle($request);
        }

        if ($this->wantsJson($request)) {
            return Response::json(['message' => 'Email belum diverifikasi.'], 403);
        }

        return Response::html(
            '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>403 — Email belum diverifikasi</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:36rem;margin:4rem auto;padding:0 1.5rem;line-height:1.6">'
            . '<h1>403 — Email belum diverifikasi</h1>'
            . '<p>Periksa kotak masuk Anda, atau minta tautan baru dari halaman masuk.</p>'
            . '<p><a href="/login">Kembali ke halaman masuk</a></p></body></html>',
            403,
        );
    }

    private function wantsJson(ServerRequestInterface $request): bool
    {
        return str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_starts_with($request->getUri()->getPath(), '/api/');
    }
}
