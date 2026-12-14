<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\RememberMe;
use SmileCore\Http\Response;
use SmileCore\Session\Session;

final class LogoutController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly RememberMe $remember,
    ) {
    }

    public function destroy(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $this->auth->logout($session);

        $response = Response::redirect('/login', 303);
        $cookies = $request->getCookieParams();
        $value = $cookies[$this->remember->cookieName()] ?? null;

        if (is_string($value) && $value !== '') {
            $this->remember->revoke($value);
        }

        if (!$this->remember->enabled()) {
            return $response;
        }

        $secure = $request->getUri()->getScheme() === 'https';

        return $response->withAddedHeader('Set-Cookie', $this->remember->forgetCookie($secure)->toHeader());
    }
}
