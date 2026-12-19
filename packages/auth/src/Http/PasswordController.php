<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\AuthSessions;
use SmileCore\Auth\PasswordHasher;
use SmileCore\Auth\PasswordPolicy;
use SmileCore\Auth\RememberMe;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Ubah password untuk pengguna yang sedang masuk.
 *
 * Password saat ini wajib benar; password baru mengikuti PasswordPolicy yang sama dengan
 * reset password. Setelah berhasil, sesi perangkat lain dicabut dan token "Ingat saya"
 * dihapus.
 */
final class PasswordController extends AuthController
{
    public function __construct(
        Engine $views,
        Csrf $csrf,
        private readonly Auth $auth,
        private readonly PasswordHasher $hasher,
        private readonly PasswordPolicy $policy,
        private readonly AuthSessions $sessions,
        private readonly RememberMe $remember,
    ) {
        parent::__construct($views, $csrf);
    }

    public function show(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        if ($this->auth->user($session) === null) {
            return $this->localRedirect('/login');
        }

        return $this->render('auth.password', $session, [
            'errors' => [],
            'notice' => ($request->getQueryParams()['status'] ?? null) === 'updated' ? 'Password diperbarui.' : null,
        ]);
    }

    public function update(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);

        if ($user === null) {
            return $this->localRedirect('/login');
        }

        $data = $this->body($request);
        $current = $data['current_password'] ?? '';
        $password = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';
        $errors = [];

        if ($current === '' || strlen($current) > 4096 || !$this->hasher->verify($current, (string) $user->getAttribute('password'))) {
            $errors[] = 'Password saat ini salah.';
        }

        if (!hash_equals($password, $confirmation)) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        foreach ($this->policy->validate(
            $password,
            (string) $user->getAttribute('email'),
            (string) $user->getAttribute('name'),
        ) as $message) {
            $errors[] = $message;
        }

        if ($errors !== []) {
            return $this->render('auth.password', $session, [
                'errors' => array_values(array_unique($errors)),
                'notice' => null,
            ], 422);
        }

        $userId = (int) $user->getKey();

        $this->auth->rehashPassword($session, $user, $password);
        $this->sessions->revokeOthers($session, $userId);
        $this->remember->revokeUser($userId);

        return $this->localRedirect('/account/password?status=updated');
    }
}
