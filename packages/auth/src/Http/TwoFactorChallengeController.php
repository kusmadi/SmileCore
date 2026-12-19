<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\Middleware\Authenticate;
use SmileCore\Auth\RememberMe;
use SmileCore\Auth\TwoFactor;
use SmileCore\Auth\User;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Second login step for users with confirmed two-factor authentication.
 *
 * Nothing here logs a user in with a password. The pending user id set by the login
 * controller (or by the remember-me middleware) is the only input, and it is cleared on
 * success, on the fifth wrong answer, and on timeout.
 */
final class TwoFactorChallengeController extends AuthController
{
    public function __construct(
        private readonly TwoFactor $twoFactor,
        private readonly Auth $auth,
        private readonly RememberMe $remember,
        Engine $views,
        Csrf $csrf,
    ) {
        parent::__construct($views, $csrf);
    }

    public function show(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $pending = $this->twoFactor->pending($session);

        if ($pending === null) {
            return $this->localRedirect('/login');
        }

        if ($pending['enroll']) {
            return $this->localRedirect('/two-factor/enroll');
        }

        return $this->render('auth.two-factor-challenge', $session, [
            'errors' => [],
        ]);
    }

    /**
     * Enrollment for a user who must use 2FA (role `is_system`) but has not confirmed it.
     *
     * Runs in the pending state, so no session is authenticated while the secret is shown
     * or before the first code is confirmed.
     */
    public function showEnrollment(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $pending = $this->twoFactor->pending($session);
        $user = $this->twoFactor->pendingUser($session);

        if ($pending === null || $user === null || !$pending['enroll'] || !$this->twoFactor->enabled()) {
            $this->twoFactor->clearPending($session);

            return $this->localRedirect('/login');
        }

        $secret = $this->twoFactor->secretFor($user) ?? $this->twoFactor->beginEnrollment($user);

        return $this->render('auth.two-factor-enroll', $session, [
            'secret' => $secret,
            'uri' => $this->twoFactor->provisioningUri($user, $secret),
            'errors' => [],
        ]);
    }

    public function storeEnrollment(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $pending = $this->twoFactor->pending($session);
        $user = $this->twoFactor->pendingUser($session);

        if ($pending === null || $user === null || !$pending['enroll'] || !$this->twoFactor->enabled()) {
            $this->twoFactor->clearPending($session);

            return $this->localRedirect('/login');
        }

        $ip = $this->ip($request);
        $retryAfter = $this->twoFactor->retryAfterFailedChallenge($user, $ip);

        if ($retryAfter > 0) {
            $this->twoFactor->clearPending($session);

            return $this->render('auth.two-factor-enroll', $session, [
                'secret' => null,
                'uri' => null,
                'errors' => ['Terlalu banyak percobaan. Masuk lagi dari awal.'],
            ], 429)->withHeader('Retry-After', (string) $retryAfter);
        }

        $codes = $this->twoFactor->confirmEnrollment($user, trim($this->body($request)['code'] ?? ''));

        if ($codes === null) {
            $this->twoFactor->recordFailedChallenge($user, $ip);
            $retryAfter = $this->twoFactor->retryAfterFailedChallenge($user, $ip);

            if ($retryAfter > 0) {
                $this->twoFactor->clearPending($session);

                return $this->render('auth.two-factor-enroll', $session, [
                    'secret' => null,
                    'uri' => null,
                    'errors' => ['Terlalu banyak percobaan. Masuk lagi dari awal.'],
                ], 429)->withHeader('Retry-After', (string) $retryAfter);
            }

            $secret = $this->twoFactor->secretFor($user);

            return $this->render('auth.two-factor-enroll', $session, [
                'secret' => $secret,
                'uri' => $secret === null ? null : $this->twoFactor->provisioningUri($user, $secret),
                'errors' => ['Kode tidak valid. Pastikan jam perangkat benar, lalu coba lagi.'],
            ], 422);
        }

        $this->twoFactor->clearFailedChallenges($user, $ip);
        $this->twoFactor->clearPending($session);
        $this->auth->login($session, $user, $this->ip($request), $request->getHeaderLine('User-Agent'));

        $response = $this->render('auth.two-factor-enroll', $session, [
            'secret' => null,
            'uri' => null,
            'recoveryCodes' => $codes,
            'errors' => [],
            'notice' => '2FA aktif. Simpan kode pemulihan ini di tempat aman; kode hanya ditampilkan sekali.',
        ]);

        if ($pending['remember'] && $this->remember->enabled()) {
            $secure = $request->getUri()->getScheme() === 'https';
            $response = $response->withAddedHeader(
                'Set-Cookie',
                $this->remember->cookie($this->remember->issue($user), $secure)->toHeader(),
            );
        }

        return $response;
    }

    public function store(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $pending = $this->twoFactor->pending($session);
        $user = $this->twoFactor->pendingUser($session);

        if ($pending === null || $user === null) {
            $this->twoFactor->clearPending($session);

            return $this->localRedirect('/login');
        }

        if ($pending['enroll']) {
            return $this->localRedirect('/two-factor/enroll');
        }

        $ip = $this->ip($request);
        $retryAfter = $this->twoFactor->retryAfterFailedChallenge($user, $ip);

        if ($retryAfter > 0) {
            $this->twoFactor->clearPending($session);

            return $this->render('auth.two-factor-challenge', $session, [
                'errors' => ['Terlalu banyak percobaan. Masuk lagi dari awal.'],
            ], 429)->withHeader('Retry-After', (string) $retryAfter);
        }

        $data = $this->body($request);
        $recoveryCode = trim($data['recovery_code'] ?? '');
        $code = trim($data['code'] ?? '');

        $valid = $recoveryCode !== ''
            ? $this->twoFactor->verifyRecoveryCode($user, $recoveryCode)
            : $this->twoFactor->verify($user, $code);

        if (!$valid) {
            $this->twoFactor->recordFailedAttempt($session);
            $this->twoFactor->recordFailedChallenge($user, $ip);
            $retryAfter = $this->twoFactor->retryAfterFailedChallenge($user, $ip);
            $exhausted = $retryAfter > 0 || $this->twoFactor->pending($session) === null;

            if ($retryAfter > 0) {
                $this->twoFactor->clearPending($session);
            }

            $response = $this->render('auth.two-factor-challenge', $session, [
                'errors' => [
                    $exhausted
                        ? 'Terlalu banyak percobaan. Masuk lagi dari awal.'
                        : 'Kode tidak valid. Coba kode terbaru dari aplikasi autentikator.',
                ],
            ], $exhausted ? 429 : 422);

            return $exhausted ? $response->withHeader('Retry-After', (string) max(1, $retryAfter)) : $response;
        }

        $this->twoFactor->clearFailedChallenges($user, $ip);
        $this->twoFactor->clearPending($session);
        $this->auth->login($session, $user, $this->ip($request), $request->getHeaderLine('User-Agent'));

        $intended = $session->get(Authenticate::INTENDED_KEY);
        $session->remove(Authenticate::INTENDED_KEY);

        $response = $this->localRedirect(is_string($intended) ? $intended : '/');

        if ($pending['remember'] && $this->remember->enabled()) {
            $secure = $request->getUri()->getScheme() === 'https';
            $response = $response->withAddedHeader(
                'Set-Cookie',
                $this->remember->cookie($this->remember->issue($user), $secure)->toHeader(),
            );
        }

        return $response;
    }
}
