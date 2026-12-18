<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Session\Session;

/**
 * Halaman auth Svelte yang dipasang oleh `auth:install --ui`.
 */
final class UiController extends AuthController
{
    public function show(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        return $this->render('auth.svelte', $session, [
            'csrfToken' => $this->csrf->token($session),
        ]);
    }
}
