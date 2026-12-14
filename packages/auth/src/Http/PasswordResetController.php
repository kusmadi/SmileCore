<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Mail\ResetLinkSender;
use SmileCore\Auth\PasswordBroker;
use SmileCore\Auth\PasswordPolicy;
use SmileCore\Foundation\Application;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

final class PasswordResetController extends AuthController
{
    public function __construct(
        private readonly PasswordBroker $broker,
        private readonly PasswordPolicy $policy,
        private readonly ResetLinkSender $sender,
        private readonly Application $app,
        Engine $views,
        Csrf $csrf,
    ) {
        parent::__construct($views, $csrf);
    }

    public function showRequest(Session $session): ResponseInterface
    {
        return $this->render('auth.forgot', $session, ['sent' => false, 'email' => '']);
    }

    public function send(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $email = trim($this->body($request)['email'] ?? '');
        $token = $email === '' ? null : $this->broker->create($email);

        if ($token !== null) {
            $url = rtrim((string) $this->app->config('app.url', ''), '/')
                . '/reset-password/' . $token
                . '?email=' . rawurlencode($email);

            $this->sender->send($email, $url);
        }

        // Always the same answer, whether or not the address exists.
        return $this->render('auth.forgot', $session, [
            'sent' => true,
            'email' => $email,
        ]);
    }

    public function showReset(ServerRequestInterface $request, Session $session, string $token): ResponseInterface
    {
        $query = $request->getQueryParams();

        return $this->render('auth.reset', $session, [
            'token' => $token,
            'email' => is_string($query['email'] ?? null) ? $query['email'] : '',
            'errors' => [],
            'done' => false,
        ]);
    }

    public function reset(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $data = $this->body($request);
        $email = trim($data['email'] ?? '');
        $token = trim($data['token'] ?? '');
        $password = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        $errors = $this->policy->validate($password, $email);

        if ($password !== $confirmation) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }

        if ($errors === [] && !$this->broker->consume($email, $token, $password)) {
            $errors[] = 'Tautan reset tidak valid atau sudah kedaluwarsa.';
        }

        if ($errors !== []) {
            return $this->render('auth.reset', $session, [
                'token' => $token,
                'email' => $email,
                'errors' => $errors,
                'done' => false,
            ], 422);
        }

        return $this->localRedirect('/login?reset=1');
    }
}
