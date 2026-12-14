<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\AuthSessions;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Lists the signed-in devices of the current user and signs them out one by one.
 *
 * Revoking writes only to the auth_sessions row; the session file of the other device is
 * rejected on its next request because Auth checks that row.
 */
final class SessionController extends AuthController
{
    public function __construct(
        Engine $views,
        Csrf $csrf,
        private readonly Auth $auth,
        private readonly AuthSessions $sessions,
    ) {
        parent::__construct($views, $csrf);
    }

    public function index(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $notice = match ($request->getQueryParams()['status'] ?? null) {
            'revoked' => 'Perangkat itu sudah dikeluarkan.',
            'revoked-others' => 'Semua perangkat lain sudah dikeluarkan.',
            default => null,
        };

        return $this->render('auth.sessions', $session, [
            'sessions' => $this->sessions->allForUser((int) $user->getKey(), $session),
            'notice' => $notice,
        ]);
    }

    public function destroy(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $id = (int) ($this->body($request)['id'] ?? 0);

        // An unknown id, or one that belongs to another user, is a silent no-op.
        if (!$this->sessions->revokeById($id, (int) $user->getKey())) {
            return $this->localRedirect('/account/sessions');
        }

        // Revoking the current row ends this session too.
        if (!$this->sessions->active($session)) {
            $this->auth->logout($session);

            return $this->localRedirect('/login');
        }

        return $this->localRedirect('/account/sessions?status=revoked');
    }

    public function destroyOthers(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $this->sessions->revokeOthers($session, (int) $user->getKey());

        return $this->localRedirect('/account/sessions?status=revoked-others');
    }
}
