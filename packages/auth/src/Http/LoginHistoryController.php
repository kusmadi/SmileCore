<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\LoginHistory;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Menampilkan riwayat percobaan login milik pengguna yang sedang masuk.
 */
final class LoginHistoryController extends AuthController
{
    public function __construct(
        Engine $views,
        Csrf $csrf,
        private readonly Auth $auth,
        private readonly LoginHistory $history,
    ) {
        parent::__construct($views, $csrf);
    }

    public function index(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        return $this->render('auth.login-history', $session, [
            'history' => $this->history->forUser((int) $user->getKey()),
        ]);
    }
}
