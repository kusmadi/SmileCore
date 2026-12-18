<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use SmileCore\Auth\Exception\TooManyAttemptsException;
use SmileCore\Session\Session;
use SmileCore\Session\SessionManager;

/**
 * Session-based authentication (blueprint §9.1, ADR-0006).
 *
 * The session stores only the user id and the password hash it was created with. Comparing
 * that hash on every request means a password reset (or any password change) invalidates
 * every existing session without needing a database session driver.
 *
 * With `AuthSessions` bound, a signed-in request also checks its device row: one indexed
 * SELECT, and none for guests. That row is what lets `/account/sessions` sign out a single
 * device before its session expires.
 */
final class Auth
{
    public const SESSION_USER = 'auth.user_id';

    /**
     * Fixed hashes of an unguessable throwaway password, used only to spend the same CPU
     * time when the email is unknown. Both use the same cost profile as PasswordHasher, so
     * login latency does not reveal whether an account exists.
     */
    private const TIMING_HASH_ARGON2ID = '$argon2id$v=19$m=65536,t=4,p=1$Z3kLbAkTMhEJ7+uLmNi3Eg$IKpx18fcL5het92cMyO83JVFCbBmuWYM9sx+Q3qdnjM';

    private const TIMING_HASH_BCRYPT = '$2y$12$bZPJO.P1ZDA8wOjbmjMueuaEcSqXqw7FJAQKNGSl2B/GqIkDfiS6u';

    public const SESSION_PASSWORD = 'auth.password_hash';

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly LoginThrottle $throttle,
        private readonly PasswordHasher $hasher,
        private readonly SessionManager $sessions,
        private readonly ?AuthSessions $authSessions = null,
        private readonly ?LoginHistory $history = null,
    ) {
    }

    public function user(Session $session): ?User
    {
        $id = $session->get(self::SESSION_USER);

        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            return null;
        }

        // A missing row means this device was signed out elsewhere. Guests stop above, so
        // this is the only extra query and it never runs for anonymous visitors.
        if ($this->authSessions !== null && !$this->authSessions->active($session)) {
            $this->forget($session);

            return null;
        }

        $class = $this->userModel();
        $user = $class::query()->where('id', (int) $id)->first();

        if (!$user instanceof User) {
            $this->forget($session);

            return null;
        }

        $storedHash = $session->get(self::SESSION_PASSWORD);

        if (
            !is_string($storedHash)
            || !hash_equals((string) $user->getAttribute('password'), $storedHash)
            || !$user->isActive()
        ) {
            $this->forget($session);

            return null;
        }

        return $user;
    }

    public function check(Session $session): bool
    {
        return $this->user($session) instanceof User;
    }

    public function guest(Session $session): bool
    {
        return !$this->check($session);
    }

    /**
     * Verifies credentials and records the attempt. Returns the user on success; the caller
     * decides when to create the session (usually immediately).
     *
     * @throws TooManyAttemptsException
     */
    public function attempt(Session $session, string $email, string $password, string $ip, ?string $userAgent = null): ?User
    {
        $email = $this->normalizeEmail($email);

        $this->throttle->ensureNotBlocked($email, $ip);

        $class = $this->userModel();
        $user = $class::query()->where('email', $email)->first();

        if (!$user instanceof User) {
            // Account enumeration defence: an unknown email must cost the same as a wrong
            // password, so run a real verification against a fixed hash instead of
            // returning early. The result is deliberately ignored.
            password_verify(
                $password,
                defined('PASSWORD_ARGON2ID') ? self::TIMING_HASH_ARGON2ID : self::TIMING_HASH_BCRYPT,
            );
            $this->throttle->record($email, $ip, false);
            $this->history?->record(null, $email, $ip, $userAgent, false);

            return null;
        }

        if (!$this->hasher->verify($password, (string) $user->getAttribute('password'))) {
            $this->throttle->record($email, $ip, false);
            $this->history?->record((int) $user->getKey(), $email, $ip, $userAgent, false);

            return null;
        }

        if (!$user->isActive()) {
            $this->throttle->record($email, $ip, false);
            $this->history?->record((int) $user->getKey(), $email, $ip, $userAgent, false);

            return null;
        }

        $this->throttle->record($email, $ip, true);
        $this->history?->record((int) $user->getKey(), $email, $ip, $userAgent, true);

        if ($this->hasher->needsRehash((string) $user->getAttribute('password'))) {
            $user->setAttribute('password', $this->hasher->hash($password));
            $user->save();
        }

        return $user;
    }

    public function login(Session $session, User $user, ?string $ip = null, ?string $userAgent = null): void
    {
        $this->sessions->destroy($session);

        // New id before writing any authenticated state: session fixation defence.
        $session->regenerate();
        $session->set(self::SESSION_USER, (int) $user->getKey());
        $session->set(self::SESSION_PASSWORD, (string) $user->getAttribute('password'));

        $this->authSessions?->register($session, (int) $user->getKey(), $ip, $userAgent);
    }

    public function logout(Session $session): void
    {
        $this->forget($session);
    }

    public function rehashPassword(Session $session, User $user, string $password): void
    {
        $user->setAttribute('password', $this->hasher->hash($password));
        $user->save();

        $oldId = $session->id();

        $session->regenerate();
        $this->authSessions?->rotate($oldId, $session->id());
        $session->set(self::SESSION_PASSWORD, (string) $user->getAttribute('password'));
    }

    /**
     * @return class-string<User>
     */
    public function userModel(): string
    {
        $class = $this->config['model'] ?? User::class;

        return is_string($class) && is_a($class, User::class, true) ? $class : User::class;
    }

    private function forget(Session $session): void
    {
        $this->authSessions?->revoke($session);
        $this->sessions->destroy($session);
        $session->invalidate();
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
