<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\PasswordHasher;
use SmileCore\Auth\TwoFactor;
use SmileCore\Auth\User;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Enrollment, confirmation, recovery codes, and disabling of TOTP 2FA.
 *
 * Every action needs a logged-in session. Disabling checks the account password again, and
 * regenerating recovery codes needs a current TOTP code, so a stolen session alone cannot
 * turn the second factor off.
 */
final class TwoFactorController extends AuthController
{
    public function __construct(
        private readonly TwoFactor $twoFactor,
        private readonly Auth $auth,
        private readonly PasswordHasher $hasher,
        Engine $views,
        Csrf $csrf,
    ) {
        parent::__construct($views, $csrf);
    }

    public function show(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        if (!$this->twoFactor->enabled()) {
            return $this->notFound();
        }

        $user = $this->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        if ($this->twoFactor->isEnabledFor($user)) {
            return $this->render('auth.two-factor', $session, $this->enabledState($user));
        }

        $secret = $this->twoFactor->secretFor($user);

        if ($secret === null) {
            return $this->render('auth.two-factor', $session, [
                'enabled' => false,
                'errors' => [],
            ]);
        }

        return $this->render('auth.two-factor', $session, [
            'enabled' => false,
            'secret' => $secret,
            'uri' => $this->twoFactor->provisioningUri($user, $secret),
            'errors' => [],
        ]);
    }

    public function enable(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        if ($this->twoFactor->isEnabledFor($user)) {
            return $this->render('auth.two-factor', $session, $this->enabledState($user), 409);
        }

        if (!$this->twoFactor->enabled()) {
            return $this->notFound();
        }

        $secret = $this->twoFactor->beginEnrollment($user);

        return $this->render('auth.two-factor', $session, [
            'enabled' => false,
            'secret' => $secret,
            'uri' => $this->twoFactor->provisioningUri($user, $secret),
            'errors' => [],
        ]);
    }

    public function confirm(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $data = $this->body($request);
        $codes = $this->twoFactor->confirmEnrollment($user, trim($data['code'] ?? ''));

        if ($codes === null) {
            $secret = $this->twoFactor->secretFor($user);

            return $this->render('auth.two-factor', $session, [
                'enabled' => false,
                'secret' => $secret,
                'uri' => $secret === null ? null : $this->twoFactor->provisioningUri($user, $secret),
                'errors' => ['Kode tidak valid. Pastikan jam perangkat benar, lalu coba lagi.'],
            ], 422);
        }

        return $this->render('auth.two-factor', $session, array_merge($this->enabledState($user), [
            'recoveryCodes' => $codes,
            'notice' => '2FA aktif. Simpan kode pemulihan ini di tempat aman; kode hanya ditampilkan sekali.',
        ]));
    }

    public function disable(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        if ($this->twoFactor->requiredFor($user)) {
            return $this->render('auth.two-factor', $session, array_merge($this->enabledState($user), [
                'errors' => ['Role sistem wajib memakai 2FA; verifikasi dua langkah tidak dapat dimatikan.'],
            ]), 409);
        }

        $data = $this->body($request);
        $password = $data['password'] ?? '';

        if (!$this->hasher->verify($password, (string) $user->getAttribute('password'))) {
            return $this->render('auth.two-factor', $session, array_merge($this->enabledState($user), [
                'errors' => ['Password salah; 2FA tidak dimatikan.'],
            ]), 422);
        }

        $this->twoFactor->disable($user);

        return $this->render('auth.two-factor', $session, [
            'enabled' => false,
            'notice' => '2FA dimatikan.',
            'errors' => [],
        ]);
    }

    public function recoveryCodes(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $data = $this->body($request);
        $codes = $this->twoFactor->regenerateRecoveryCodes($user, trim($data['code'] ?? ''));

        if ($codes === null) {
            return $this->render('auth.two-factor', $session, array_merge($this->enabledState($user), [
                'errors' => ['Kode tidak valid; kode pemulihan tidak diubah.'],
            ]), 422);
        }

        return $this->render('auth.two-factor', $session, array_merge($this->enabledState($user), [
            'recoveryCodes' => $codes,
            'notice' => 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.',
        ]));
    }

    private function user(Session $session): ?User
    {
        return $this->auth->user($session);
    }

    private function notFound(): ResponseInterface
    {
        return Response::html(
            '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>404 — Tidak ditemukan</title></head>'
            . '<body><h1>404 — Tidak ditemukan</h1></body></html>',
            404,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function enabledState(User $user): array
    {
        return [
            'enabled' => true,
            'remainingRecoveryCodes' => $this->twoFactor->remainingRecoveryCodes($user),
            'errors' => [],
        ];
    }
}
