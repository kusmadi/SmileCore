<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use Psr\Container\ContainerInterface;
use SmileCore\Auth\Api\ApiTokenStore;
use SmileCore\Auth\Mail\MailerResetLinkSender;
use SmileCore\Auth\Mail\MailerVerificationLinkSender;
use SmileCore\Auth\Mail\ResetLinkSender;
use SmileCore\Auth\Mail\VerificationLinkSender;
use SmileCore\Auth\Middleware\ApiAuthenticate;
use SmileCore\Auth\Middleware\Authenticate;
use SmileCore\Auth\Middleware\Can;
use SmileCore\Auth\Middleware\Guest;
use SmileCore\Auth\Middleware\RememberMeSession;
use SmileCore\Auth\Middleware\ThrottleApiToken;
use SmileCore\Auth\Middleware\Verified;
use SmileCore\Auth\OAuth\OAuthClient;
use SmileCore\Auth\OAuth\SocialAccount;
use SmileCore\Database\Connection\Connection;
use SmileCore\Foundation\ServiceProvider;
use SmileCore\Notification\LogMailer;
use SmileCore\Notification\Mailer;
use SmileCore\Security\RateLimiter;

/**
 * Wires the auth package into an application. Registered by `smile auth:install` after the
 * database and HTTP providers.
 */
final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->app->container();
        $config = (array) $this->app->config('auth', []);
        $userModel = $this->userModel($config);
        $tokens = $config['tokens'] ?? [];
        $tokenTable = is_array($tokens) && is_string($tokens['table'] ?? null) ? $tokens['table'] : 'api_tokens';
        $tokenTouchInterval = is_array($tokens) ? (int) ($tokens['touch_interval'] ?? 60) : 60;
        $tokenRateLimit = is_array($tokens) ? max(1, (int) ($tokens['rate_limit'] ?? 120)) : 120;
        $tokenRateWindow = is_array($tokens) ? max(1, (int) ($tokens['rate_limit_window'] ?? 1)) : 1;
        $rememberConfig = is_array($config['remember'] ?? null) ? $config['remember'] : [];
        $verificationConfig = is_array($config['verification'] ?? null) ? $config['verification'] : [];
        $twoFactorConfig = is_array($config['two_factor'] ?? null) ? $config['two_factor'] : [];

        $container->singleton(PasswordHasher::class, static fn (): PasswordHasher => new PasswordHasher());
        $container->singleton(
            PasswordPolicy::class,
            static fn (): PasswordPolicy => new PasswordPolicy(
                (int) (($config['password']['min_length'] ?? 10)),
            ),
        );
        $container->singleton(
            LoginThrottle::class,
            static fn (ContainerInterface $c): LoginThrottle => new LoginThrottle(
                $c->get(Connection::class),
                (int) ($config['login']['max_attempts'] ?? 5),
                (int) ($config['login']['decay_minutes'] ?? 15) * 60,
                50,
                (int) ($config['login']['account_max_attempts'] ?? 20),
            ),
        );
        $container->singleton(
            Rbac::class,
            static fn (ContainerInterface $c): Rbac => new Rbac($c->get(Connection::class)),
        );
        $container->singleton(Gate::class, static fn (ContainerInterface $c): Gate => new Gate($c->get(Rbac::class)));
        $sessionsConfig = is_array($config['sessions'] ?? null) ? $config['sessions'] : [];
        $historyConfig = is_array($config['login_history'] ?? null) ? $config['login_history'] : [];
        $container->singleton(
            LoginHistory::class,
            static fn (ContainerInterface $c): LoginHistory => new LoginHistory(
                $c->get(Connection::class),
                (int) ($historyConfig['retention_days'] ?? 90),
            ),
        );
        $container->singleton(
            AuthSessions::class,
            static fn (ContainerInterface $c): AuthSessions => new AuthSessions(
                $c->get(Connection::class),
                (int) ($sessionsConfig['retention_days'] ?? 30),
            ),
        );
        $container->singleton(
            Auth::class,
            static fn (ContainerInterface $c): Auth => new Auth(
                $config,
                $c->get(LoginThrottle::class),
                $c->get(PasswordHasher::class),
                $c->get(\SmileCore\Session\SessionManager::class),
                $c->get(AuthSessions::class),
                $c->get(LoginHistory::class),
            ),
        );
        $container->singleton(
            EmailVerification::class,
            fn (ContainerInterface $c): EmailVerification => new EmailVerification(
                $c->get(Connection::class),
                (string) $this->app->config('app.key', ''),
                (int) ($verificationConfig['expires_minutes'] ?? 60),
                $userModel,
            ),
        );
        $container->singleton(
            VerificationLinkSender::class,
            fn (ContainerInterface $c): VerificationLinkSender => new MailerVerificationLinkSender($this->linkMailer($c)),
        );
        $container->bind(
            Verified::class,
            static fn (ContainerInterface $c): Verified => new Verified(
                $c->get(Auth::class),
                (string) ($config['redirects']['login'] ?? '/login'),
            ),
        );

        $container->singleton(
            PasswordBroker::class,
            static fn (ContainerInterface $c): PasswordBroker => new PasswordBroker(
                $c->get(Connection::class),
                $c->get(PasswordHasher::class),
                $userModel,
                (int) ($config['reset']['expires_minutes'] ?? 60),
            ),
        );
        $container->singleton(
            ResetLinkSender::class,
            fn (ContainerInterface $c): ResetLinkSender => new MailerResetLinkSender($this->linkMailer($c)),
        );

        $container->singleton(
            RememberMe::class,
            static fn (ContainerInterface $c): RememberMe => new RememberMe(
                $c->get(Connection::class),
                $rememberConfig,
            ),
        );
        $oauthConfig = is_array($config['oauth'] ?? null) ? $config['oauth'] : [];
        $oauthProviders = is_array($oauthConfig['providers'] ?? null) ? $oauthConfig['providers'] : [];

        foreach ($oauthProviders as $providerName => &$providerConfig) {
            if (is_array($providerConfig)
                && is_string($providerName)
                && (!is_string($providerConfig['redirect_uri'] ?? null) || $providerConfig['redirect_uri'] === '')) {
                $providerConfig['redirect_uri'] = rtrim((string) $this->app->config('app.url', ''), '/') . '/auth/oauth/' . $providerName . '/callback';
            }
        }

        unset($providerConfig);

        $container->singleton(
            OAuthClient::class,
            static fn (): OAuthClient => new OAuthClient($oauthProviders, (bool) ($oauthConfig['enabled'] ?? false)),
        );
        $container->singleton(
            SocialAccount::class,
            static fn (ContainerInterface $c): SocialAccount => new SocialAccount($c->get(Connection::class)),
        );

        $container->singleton(
            TwoFactor::class,
            fn (ContainerInterface $c): TwoFactor => new TwoFactor(
                $c->get(Connection::class),
                (string) $this->app->config('app.key', ''),
                $twoFactorConfig,
                $userModel,
                $c->get(Rbac::class),
            ),
        );
        $container->bind(
            RememberMeSession::class,
            static fn (ContainerInterface $c): RememberMeSession => new RememberMeSession(
                $c->get(RememberMe::class),
                $c->get(Auth::class),
                $c->get(TwoFactor::class),
            ),
        );

        $container->singleton(
            ApiTokenStore::class,
            static fn (ContainerInterface $c): ApiTokenStore => new ApiTokenStore(
                $c->get(Connection::class),
                $tokenTable,
                $tokenTouchInterval,
            ),
        );
        $apiAuthenticate = static fn (ContainerInterface $c): ApiAuthenticate => new ApiAuthenticate(
            $c->get(ApiTokenStore::class),
            $userModel,
        );
        $container->bind(ApiAuthenticate::class, $apiAuthenticate);
        // Route shorthand: ->middleware('auth.api:students.read').
        $container->bind('auth.api', $apiAuthenticate);

        $throttleApiToken = static fn (ContainerInterface $c): ThrottleApiToken => new ThrottleApiToken(
            $c->get(RateLimiter::class),
            $tokenRateLimit,
            $tokenRateWindow * 60,
        );
        $container->bind(ThrottleApiToken::class, $throttleApiToken);
        // Harus setelah auth.api: ->middleware('auth.api', 'throttle.api').
        $container->bind('throttle.api', $throttleApiToken);

        $container->bind(
            Authenticate::class,
            static fn (ContainerInterface $c): Authenticate => new Authenticate(
                $c->get(Auth::class),
                (string) ($config['redirects']['login'] ?? '/login'),
            ),
        );
        $container->bind(
            Guest::class,
            static fn (ContainerInterface $c): Guest => new Guest(
                $c->get(Auth::class),
                (string) ($config['redirects']['home'] ?? '/'),
            ),
        );
        $can = static fn (ContainerInterface $c): Can => new Can($c->get(Auth::class), $c->get(Gate::class));
        $container->bind(Can::class, $can);
        // Route shorthand from blueprint §9.3: ->middleware('can:students.create').
        $container->bind('can', $can);
    }

    /**
     * Uses the application mailer so reset and verification links travel the same route as
     * every other notification. Without `NotificationServiceProvider` the links go to
     * `storage/logs/mail.log` (still a log, never the web root) instead of failing at login.
     */
    private function linkMailer(ContainerInterface $container): Mailer
    {
        if ($container->has(Mailer::class)) {
            $mailer = $container->get(Mailer::class);

            if ($mailer instanceof Mailer) {
                return $mailer;
            }
        }

        return new LogMailer($this->app->paths()->storage('logs', 'mail.log'));
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return class-string<User>
     */
    private function userModel(array $config): string
    {
        $class = $config['model'] ?? User::class;

        return is_string($class) && is_a($class, User::class, true) ? $class : User::class;
    }
}
