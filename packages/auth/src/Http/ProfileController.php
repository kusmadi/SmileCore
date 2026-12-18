<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\EmailVerification;
use SmileCore\Auth\Mail\VerificationLinkSender;
use SmileCore\Foundation\Application;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Profil pengguna yang sedang masuk: ubah nama dan email.
 */
final class ProfileController extends AuthController
{
    public function __construct(
        Engine $views,
        Csrf $csrf,
        private readonly Auth $auth,
        private readonly Application $app,
        private readonly EmailVerification $verification,
        private readonly VerificationLinkSender $verificationLinks,
    ) {
        parent::__construct($views, $csrf);
    }

    public function show(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        return $this->render('auth.profile', $session, [
            'name' => (string) $user->getAttribute('name'),
            'email' => (string) $user->getAttribute('email'),
            'errors' => [],
            'notice' => ($request->getQueryParams()['status'] ?? null) === 'updated' ? 'Profil diperbarui.' : null,
        ]);
    }

    public function update(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $data = $this->body($request);
        $name = trim($data['name'] ?? '');
        $email = mb_strtolower(trim($data['email'] ?? ''));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama wajib diisi.';
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = 'Nama maksimal 120 karakter.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email tidak valid.';
        } elseif (mb_strlen($email) > 190) {
            $errors['email'] = 'Email maksimal 190 karakter.';
        } else {
            $class = $this->auth->userModel();
            $existing = $class::query()->where('email', $email)->first();

            if ($existing !== null && (int) $existing->getKey() !== (int) $user->getKey()) {
                $errors['email'] = 'Email sudah dipakai akun lain.';
            }
        }

        if ($errors !== []) {
            return $this->render('auth.profile', $session, [
                'name' => $name,
                'email' => $email,
                'errors' => array_values($errors),
                'notice' => null,
            ], 422);
        }

        $emailChanged = !hash_equals(mb_strtolower((string) $user->getAttribute('email')), $email);
        $verificationEnabled = (bool) $this->app->config('auth.verification.enabled', false);

        $user->setAttribute('name', $name);
        $user->setAttribute('email', $email);

        if ($emailChanged && $verificationEnabled) {
            $user->setAttribute('email_verified_at', null);
        }

        $user->save();

        if ($emailChanged && $verificationEnabled) {
            $token = $this->verification->issue($user);
            $base = rtrim((string) $this->app->config('app.url', ''), '/');
            $this->verificationLinks->send($email, $base . '/email/verify/' . $token);
        }

        return $this->localRedirect('/account/profile?status=updated');
    }
}
