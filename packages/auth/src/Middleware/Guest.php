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
 * Login/register pages are for guests; an authenticated visitor goes home instead of seeing
 * a second login form.
 */
final class Guest implements MiddlewareInterface
{
    public function __construct(
        private readonly Auth $auth,
        private readonly string $homePath = '/',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $request->getAttribute(Session::class);

        if (!$session instanceof Session) {
            throw new \SmileCore\Exception\SmileException('Guest harus dijalankan setelah StartSession.');
        }

        if ($this->auth->check($session)) {
            return Response::redirect($this->homePath, 302);
        }

        return $handler->handle($request);
    }
}
