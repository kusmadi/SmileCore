<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\OAuth\OAuthClient;
use SmileCore\Auth\OAuth\SocialAccount;
use SmileCore\Auth\PasswordHasher;
use SmileCore\Auth\TwoFactor;
use SmileCore\Auth\User;
use SmileCore\Exception\SmileException;
use SmileCore\Foundation\Application;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Login OAuth2: redirect ke provider lalu callback menukar kode menjadi sesi login.
 *
 * Akun ber-2FA tidak login lewat OAuth (harus lewat password + kode), dan pembuatan akun
 * baru mengikuti config `auth.registration`. Akun lama hanya ditautkan lewat email bila
 * provider menyatakan email itu terverifikasi (`email_verified`), agar email yang belum
 * terverifikasi tidak bisa dipakai mengambil alih akun.
 */
final class OAuthController extends AuthController
{
    public function __construct(
        Engine $views,
        Csrf $csrf,
        private readonly Auth $auth,
        private readonly OAuthClient $oauth,
        private readonly SocialAccount $social,
        private readonly TwoFactor $twoFactor,
        private readonly PasswordHasher $hasher,
        private readonly Application $app,
    ) {
        parent::__construct($views, $csrf);
    }

    public function redirect(ServerRequestInterface $request, Session $session, string $provider): ResponseInterface
    {
        if (!$this->oauth->enabled() || !$this->oauth->hasProvider($provider)) {
            return $this->localRedirect('/login?oauth=unavailable');
        }

        try {
            $state = bin2hex(random_bytes(16));
            $url = $this->oauth->authorizationUrl($provider, $state);
        } catch (SmileException) {
            return $this->localRedirect('/login?oauth=config');
        }

        $session->set('oauth_state', ['provider' => $provider, 'state' => $state]);

        return Response::redirect($url, 302);
    }

    public function callback(ServerRequestInterface $request, Session $session, string $provider): ResponseInterface
    {
        $stored = $session->get('oauth_state');
        $session->remove('oauth_state');

        if (!$this->oauth->enabled() || !$this->oauth->hasProvider($provider)) {
            return $this->localRedirect('/login?oauth=unavailable');
        }

        $query = $request->getQueryParams();
        $code = $query['code'] ?? null;
        $state = $query['state'] ?? null;

        if (!is_array($stored)
            || ($stored['provider'] ?? null) !== $provider
            || !is_string($stored['state'] ?? null)
            || !is_string($state)
            || !hash_equals($stored['state'], $state)
            || !is_string($code)
            || $code === '') {
            return $this->localRedirect('/login?oauth=state');
        }

        try {
            $accessToken = $this->oauth->exchangeCode($provider, $code);
            $profile = $this->oauth->fetchUser($provider, $accessToken);
        } catch (SmileException) {
            return $this->localRedirect('/login?oauth=failed');
        }

        $userId = $this->social->findUserId($provider, $profile['id']);
        $class = $this->auth->userModel();
        $user = null;
        $emailVerified = ($profile['email_verified'] ?? false) === true;

        if ($userId !== null) {
            $user = $class::query()->where('id', $userId)->first();
        } elseif ($profile['email'] !== null && $emailVerified) {
            $user = $class::query()->where('email', $profile['email'])->first();
        }

        if (!$user instanceof User) {
            if ($profile['email'] === null) {
                return $this->localRedirect('/login?oauth=no_account');
            }

            if (!$emailVerified && $class::query()->where('email', $profile['email'])->exists()) {
                return $this->localRedirect('/login?oauth=email_unverified');
            }

            if ((bool) $this->app->config('auth.registration', false) !== true) {
                return $this->localRedirect('/login?oauth=no_account');
            }

            $name = $profile['name'] ?? explode('@', $profile['email'])[0];

            try {
                $user = $class::create([
                    'name' => $name,
                    'email' => $profile['email'],
                    'password' => $this->hasher->hash(bin2hex(random_bytes(24))),
                ]);
            } catch (\Throwable) {
                return $this->localRedirect('/login?oauth=failed');
            }

            if (!$user instanceof User) {
                return $this->localRedirect('/login?oauth=failed');
            }

            $user->setAttribute('status', 'active');

            if ($profile['email_verified']) {
                $user->setAttribute('email_verified_at', gmdate('Y-m-d H:i:s'));
            }

            $user->save();
        }

        if (!$user->isActive()) {
            return $this->localRedirect('/login?oauth=inactive');
        }

        if ($this->twoFactor->isEnabledFor($user)) {
            return $this->localRedirect('/login?oauth=two_factor');
        }

        if ((bool) $this->app->config('auth.verification.enabled', false) === true
            && $user->getAttribute('email_verified_at') === null) {
            return $this->localRedirect('/login?oauth=unverified');
        }

        $this->social->link((int) $user->getKey(), $provider, $profile['id'], $profile['email'], $profile['name']);
        $this->auth->login($session, $user, $this->ip($request), $request->getHeaderLine('User-Agent'));

        return $this->localRedirect('/');
    }
}
