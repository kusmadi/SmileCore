<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\EmailVerification;
use SmileCore\Auth\Exception\TooManyAttemptsException;
use SmileCore\Auth\Middleware\Authenticate;
use SmileCore\Auth\RememberMe;
use SmileCore\Auth\TwoFactor;
use SmileCore\Foundation\Application;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

final class LoginController extends AuthController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly RememberMe $remember,
        private readonly TwoFactor $twoFactor,
        private readonly Application $app,
        Engine $views,
        Csrf $csrf,
    ) {
        parent::__construct($views, $csrf);
    }

    public function show(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $query = $request->getQueryParams();

        $notice = null;

        if (($query['verified'] ?? '') === '1') {
            $notice = 'Email terverifikasi. Silakan masuk.';
        } elseif (($query['registered'] ?? '') === '1') {
            $notice = ($query['verify'] ?? '') === '1' && $this->verificationEnabled()
                ? 'Akun dibuat. Periksa email untuk tautan verifikasi, lalu masuk.'
                : 'Akun dibuat. Silakan masuk.';
        } elseif (($query['reset'] ?? '') === '1') {
            $notice = 'Password diperbarui. Silakan masuk.';
        }

        return $this->render('auth.login', $session, [
            'email' => '',
            'errors' => [],
            'rememberEnabled' => $this->remember->enabled(),
            'verificationEnabled' => $this->verificationEnabled(),
            'notice' => $notice,
        ]);
    }

    public function store(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $data = $this->body($request);
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if ($email === '' || $password === '') {
            return $this->render('auth.login', $session, [
                'email' => $email,
                'errors' => ['Email dan password wajib diisi.'],
                'rememberEnabled' => $this->remember->enabled(),
                'verificationEnabled' => $this->verificationEnabled(),
            ], 422);
        }

        // Batas panjang mencegah password raksasa memaksa hashing Argon2id yang mahal.
        if (strlen($email) > 254 || strlen($password) > 4096) {
            return $this->render('auth.login', $session, [
                'email' => $email,
                'errors' => ['Email atau password salah.'],
                'rememberEnabled' => $this->remember->enabled(),
                'verificationEnabled' => $this->verificationEnabled(),
            ], 422);
        }

        try {
            $user = $this->auth->attempt($session, $email, $password, $this->ip($request), $request->getHeaderLine('User-Agent'));
        } catch (TooManyAttemptsException $exception) {
            return $this->render('auth.login', $session, [
                'email' => $email,
                'errors' => [$exception->getMessage()],
                'rememberEnabled' => $this->remember->enabled(),
                'verificationEnabled' => $this->verificationEnabled(),
            ], 429)->withHeader('Retry-After', (string) $exception->retryAfterSeconds);
        }

        if ($user === null) {
            // Same message for unknown email and wrong password: no account enumeration.
            return $this->render('auth.login', $session, [
                'email' => $email,
                'errors' => ['Email atau password salah.'],
                'rememberEnabled' => $this->remember->enabled(),
                'verificationEnabled' => $this->verificationEnabled(),
            ], 422);
        }

        if ($this->verificationEnabled() && !EmailVerification::isVerified($user)) {
            return $this->render('auth.login', $session, [
                'email' => $email,
                'errors' => ['Email belum diverifikasi. Periksa kotak masuk, atau kirim ulang tautan di bawah.'],
                'rememberEnabled' => $this->remember->enabled(),
                'verificationEnabled' => true,
            ], 403);
        }

        if ($this->twoFactor->enabled() && $this->twoFactor->isEnabledFor($user)) {
            // The password was right, but no session is created until the second factor
            // is confirmed by the challenge controller.
            $this->twoFactor->beginPending($session, $user, ($data['remember'] ?? '') === '1');

            return $this->localRedirect('/two-factor-challenge');
        }

        if ($this->twoFactor->requiredFor($user)) {
            // A mandatory user without a confirmed second factor gets no session at all;
            // enrollment happens in the pending state and only then creates the session.
            $this->twoFactor->beginPendingEnrollment($session, $user, ($data['remember'] ?? '') === '1');

            return $this->localRedirect('/two-factor/enroll');
        }

        $this->auth->login($session, $user, $this->ip($request), $request->getHeaderLine('User-Agent'));

        $intended = $session->get(Authenticate::INTENDED_KEY);
        $session->remove(Authenticate::INTENDED_KEY);

        $response = $this->localRedirect(is_string($intended) ? $intended : '/');

        if (($data['remember'] ?? '') === '1' && $this->remember->enabled()) {
            $secure = $request->getUri()->getScheme() === 'https';
            $response = $response->withAddedHeader(
                'Set-Cookie',
                $this->remember->cookie($this->remember->issue($user), $secure)->toHeader(),
            );
        }

        return $response;
    }

    private function verificationEnabled(): bool
    {
        return (bool) $this->app->config('auth.verification.enabled', false);
    }
}
