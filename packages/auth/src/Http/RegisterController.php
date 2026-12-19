<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\EmailVerification;
use SmileCore\Auth\Mail\VerificationLinkSender;
use SmileCore\Auth\PasswordHasher;
use SmileCore\Auth\PasswordPolicy;
use SmileCore\Foundation\Application;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Optional registration (blueprint §9.3). It is disabled unless the application enables
 * `auth.registration`; when disabled the routes answer 404 instead of advertising a form.
 */
final class RegisterController extends AuthController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly PasswordPolicy $policy,
        private readonly PasswordHasher $hasher,
        private readonly EmailVerification $verification,
        private readonly VerificationLinkSender $verificationSender,
        private readonly Application $app,
        Engine $views,
        Csrf $csrf,
    ) {
        parent::__construct($views, $csrf);
    }

    public function show(Session $session): ResponseInterface
    {
        if (!$this->enabled()) {
            return Response::html('<!doctype html><html lang="id"><head><meta charset="utf-8"><title>404</title></head><body><h1>404 — Tidak ditemukan</h1></body></html>', 404);
        }

        return $this->render('auth.register', $session, [
            'values' => [],
            'errors' => [],
        ]);
    }

    public function store(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        if (!$this->enabled()) {
            return Response::html('<!doctype html><html lang="id"><head><meta charset="utf-8"><title>404</title></head><body><h1>404 — Tidak ditemukan</h1></body></html>', 404);
        }

        $data = $this->body($request);
        $name = trim($data['name'] ?? '');
        $email = mb_strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        $errors = [];

        if ($name === '') {
            $errors[] = 'Nama wajib diisi.';
        } elseif (mb_strlen($name) > 120) {
            $errors[] = 'Nama maksimal 120 karakter.';
        }

        if (strlen($email) > 190) {
            $errors[] = 'Email maksimal 190 karakter.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Email tidak valid.';
        }

        $errors = array_merge($errors, $this->policy->validate($password, $email, $name));

        if ($password !== ($data['password_confirmation'] ?? '')) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }

        $class = $this->auth->userModel();

        if ($errors === [] && $class::query()->where('email', $email)->exists()) {
            $errors[] = 'Email sudah terdaftar.';
        }

        if ($errors !== []) {
            return $this->render('auth.register', $session, [
                'values' => ['name' => $name, 'email' => $email],
                'errors' => $errors,
            ], 422);
        }

        $user = $class::create([
            'name' => $name,
            'email' => $email,
            'password' => $this->hasher->hash($password),
        ]);

        if ($this->verificationEnabled() && $user instanceof \SmileCore\Auth\User) {
            $this->verificationSender->send(
                $email,
                rtrim((string) $this->app->config('app.url', ''), '/') . '/email/verify/' . $this->verification->issue($user),
            );

            return $this->localRedirect('/login?registered=1&verify=1');
        }

        return $this->localRedirect('/login?registered=1');
    }

    private function enabled(): bool
    {
        return (bool) $this->app->config('auth.registration', false);
    }

    private function verificationEnabled(): bool
    {
        return (bool) $this->app->config('auth.verification.enabled', false);
    }
}
