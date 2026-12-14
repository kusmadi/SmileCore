<?php

declare(strict_types=1);

namespace SmileCore\Auth\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\RememberMe;
use SmileCore\Auth\TwoFactor;
use SmileCore\Http\ClientIp;
use SmileCore\Http\Response;
use SmileCore\Session\Session;

/**
 * Restores a session from the "remember me" cookie.
 *
 * Must run after `StartSession` and before route middleware such as `auth`, so a returning
 * visitor is already authenticated when the route checks run. Disabled when
 * `auth.remember.enabled` is false, in which case the cookie is ignored.
 *
 * When the user has confirmed two-factor authentication the cookie only starts the
 * challenge; it never creates an authenticated session by itself.
 */
final class RememberMeSession implements MiddlewareInterface
{
    public function __construct(
        private readonly RememberMe $remember,
        private readonly Auth $auth,
        private readonly ?TwoFactor $twoFactor = null,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->remember->enabled()) {
            return $handler->handle($request);
        }

        $session = $request->getAttribute(Session::class);

        if (!$session instanceof Session) {
            return $handler->handle($request);
        }

        $cookies = $request->getCookieParams();
        $value = $cookies[$this->remember->cookieName()] ?? null;

        if (!is_string($value) || $value === '') {
            return $handler->handle($request);
        }

        if (!$this->auth->guest($session)) {
            return $handler->handle($request);
        }

        $user = $this->remember->user($value, $this->auth);

        if ($user === null) {
            return $handler->handle($request);
        }

        if ($this->twoFactor !== null && $this->twoFactor->enabled()) {
            if ($this->twoFactor->isEnabledFor($user)) {
                // A pending challenge already exists on the second request (the browser keeps
                // sending this cookie to the challenge page too). Redirecting again would loop
                // forever, so only a fresh challenge triggers the redirect.
                if ($this->twoFactor->pending($session) === null) {
                    $this->twoFactor->beginPending($session, $user);

                    // Only navigations move to the challenge; other requests stay guests so no
                    // POST is ever answered with a redirect to a form.
                    if ($request->getMethod() === 'GET') {
                        return Response::redirect('/two-factor-challenge', 302);
                    }
                }

                return $handler->handle($request);
            }

            if ($this->twoFactor->requiredFor($user)) {
                // Mandatory user without enrollment: the cookie may only start enrollment,
                // never an authenticated session.
                if ($this->twoFactor->pending($session) === null) {
                    $this->twoFactor->beginPendingEnrollment($session, $user);

                    if ($request->getMethod() === 'GET') {
                        return Response::redirect('/two-factor/enroll', 302);
                    }
                }

                return $handler->handle($request);
            }
        }

        $this->auth->login($session, $user, ClientIp::from($request), $request->getHeaderLine('User-Agent'));

        return $handler->handle($request);
    }
}
