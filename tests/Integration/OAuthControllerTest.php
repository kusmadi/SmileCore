<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\OAuth\OAuthClient;
use SmileCore\Auth\PasswordHasher;
use SmileCore\Auth\TwoFactor;
use SmileCore\Auth\User;
use SmileCore\Cli\Command\AuthInstallCommand;
use SmileCore\Database\Migration\Migrator;
use SmileCore\Foundation\Application;
use SmileCore\Http\Kernel;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class OAuthControllerTest extends DatabaseTestCase
{
    private string $project;

    private string $previousDirectory;

    private Application $app;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropAuthTables();
        $this->project = TempProject::create();
        $this->writeProjectFiles();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        $tester = new CommandTester(new AuthInstallCommand());
        self::assertSame(0, $tester->execute([]), $tester->getDisplay());

        $this->app = $this->boot();
        $this->app->container()->get(Migrator::class)->run();
        $this->truncate('login_attempts');
        $this->truncate('password_reset_tokens');
    }

    protected function tearDown(): void
    {
        if (!isset($this->project)) {
            parent::tearDown();

            return;
        }

        chdir($this->previousDirectory);
        TempProject::remove($this->project);
        $this->dropAuthTables();

        parent::tearDown();
    }

    public function testRedirectStoresStateAndCallbackLinksExistingAccount(): void
    {
        $this->configureOAuth();
        $this->fakeOAuth(['sub' => 'google-1', 'email' => 'budi@example.test', 'email_verified' => true, 'name' => 'Budi']);
        $userId = $this->createUser('Budi Santoso', 'budi@example.test');

        [$state, $cookie] = $this->startOAuth();
        $response = $this->oauthCallback($state, $cookie, 'kode-1');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/', $response->getHeaderLine('Location'));

        $link = $this->connection->table('social_accounts')->where('provider_uid', 'google:google-1')->first();
        self::assertIsArray($link);
        self::assertSame($userId, (int) $link['user_id']);
        self::assertSame('budi@example.test', $link['email']);
        self::assertSame(1, (int) $this->connection->table('users')->count(), 'Akun lama dipakai ulang, bukan diduplikasi.');
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($response))->getStatusCode());
    }

    public function testCallbackRejectsMissingOrMismatchedState(): void
    {
        $this->configureOAuth();
        $this->fakeOAuth(['sub' => 'google-1', 'email' => 'budi@example.test', 'email_verified' => true, 'name' => 'Budi']);
        $this->createUser('Budi Santoso', 'budi@example.test');

        [, $cookie] = $this->startOAuth();
        $wrong = $this->oauthCallback('state-salah', $cookie, 'kode-1');
        self::assertSame(303, $wrong->getStatusCode());
        self::assertSame('/login?oauth=state', $wrong->getHeaderLine('Location'));

        $withoutSession = $this->oauthCallback('state-apa-saja', '', 'kode-1');
        self::assertSame('/login?oauth=state', $withoutSession->getHeaderLine('Location'));
        self::assertSame(0, (int) $this->connection->table('auth_sessions')->count());
        self::assertSame(0, (int) $this->connection->table('social_accounts')->count());
    }

    public function testCallbackRejectsAccountWithConfirmedTwoFactor(): void
    {
        $this->configureOAuth(twoFactor: true);
        $this->fakeOAuth(['sub' => 'google-2fa', 'email' => 'budi@example.test', 'email_verified' => true, 'name' => 'Budi']);
        $this->createUser('Budi Santoso', 'budi@example.test');

        $class = $this->app->container()->get(Auth::class)->userModel();
        $user = $class::query()->where('email', 'budi@example.test')->first();
        self::assertInstanceOf(User::class, $user);
        $twoFactor = $this->app->container()->get(TwoFactor::class);
        $secret = $twoFactor->beginEnrollment($user);
        self::assertNotNull($twoFactor->confirmEnrollment($user, TwoFactor::code($secret, time())));

        [$state, $cookie] = $this->startOAuth();
        $response = $this->oauthCallback($state, $cookie, 'kode-2fa');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/login?oauth=two_factor', $response->getHeaderLine('Location'));
        self::assertSame(0, (int) $this->connection->table('social_accounts')->count());
        self::assertSame(0, (int) $this->connection->table('auth_sessions')->count());
    }

    public function testCallbackDoesNotLinkExistingAccountWhenProviderEmailIsUnverified(): void
    {
        $this->configureOAuth(registration: true);
        $this->fakeOAuth(['sub' => 'google-unverified', 'email' => 'budi@example.test', 'email_verified' => false, 'name' => 'Penyusup']);
        $userId = $this->createUser('Budi Santoso', 'budi@example.test');

        [$state, $cookie] = $this->startOAuth();
        $response = $this->oauthCallback($state, $cookie, 'kode-unverified');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/login?oauth=email_unverified', $response->getHeaderLine('Location'));
        self::assertSame(0, (int) $this->connection->table('social_accounts')->count());
        self::assertSame(0, (int) $this->connection->table('auth_sessions')->count());
        self::assertSame(1, (int) $this->connection->table('users')->count());
        self::assertSame($userId, (int) $this->connection->table('users')->value('id'));
    }

    public function testCallbackCreatesUnverifiedAccountWhenEmailIsNewAndProviderEmailIsUnverified(): void
    {
        $this->configureOAuth(registration: true);
        $this->fakeOAuth(['sub' => 'google-unverified-new', 'email' => 'baru@example.test', 'email_verified' => false, 'name' => 'Baru']);

        [$state, $cookie] = $this->startOAuth();
        $response = $this->oauthCallback($state, $cookie, 'kode-baru');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/', $response->getHeaderLine('Location'));

        $row = $this->connection->table('users')->where('email', 'baru@example.test')->first();
        self::assertIsArray($row);
        self::assertNull($row['email_verified_at']);
        self::assertSame(1, (int) $this->connection->table('social_accounts')->count());
    }

    public function testCallbackDoesNotCreateAccountWhenRegistrationIsDisabled(): void
    {
        $this->configureOAuth(registration: false);
        $this->fakeOAuth(['sub' => 'google-new', 'email' => 'baru@example.test', 'email_verified' => true, 'name' => 'Baru']);

        [$state, $cookie] = $this->startOAuth();
        $response = $this->oauthCallback($state, $cookie, 'kode-baru');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/login?oauth=no_account', $response->getHeaderLine('Location'));
        self::assertSame(0, (int) $this->connection->table('users')->count());
        self::assertSame(0, (int) $this->connection->table('social_accounts')->count());
    }

    public function testCallbackCreatesVerifiedAccountAndLinksItWhenRegistrationIsEnabled(): void
    {
        $this->configureOAuth(registration: true);
        $this->fakeOAuth(['sub' => 'google-new', 'email' => 'baru@example.test', 'email_verified' => true, 'name' => 'Baru']);

        [$state, $cookie] = $this->startOAuth();
        $response = $this->oauthCallback($state, $cookie, 'kode-baru');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/', $response->getHeaderLine('Location'));

        $row = $this->connection->table('users')->where('email', 'baru@example.test')->first();
        self::assertIsArray($row);
        self::assertSame('Baru', $row['name']);
        self::assertNotNull($row['email_verified_at']);

        $link = $this->connection->table('social_accounts')->where('provider_uid', 'google:google-new')->first();
        self::assertIsArray($link);
        self::assertSame((int) $row['id'], (int) $link['user_id']);
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($response))->getStatusCode());
    }

    private function configureOAuth(bool $registration = false, bool $twoFactor = false): void
    {
        $path = $this->project . '/config/auth.php';
        /** @var array<string, mixed> $config */
        $config = require $path;
        $config['registration'] = $registration;
        $config['oauth'] = [
            'enabled' => true,
            'providers' => [
                'google' => [
                    'client_id' => 'client-id',
                    'client_secret' => 'client-secret',
                    'redirect_uri' => 'http://127.0.0.1:8000/auth/oauth/google/callback',
                ],
            ],
        ];
        $config['two_factor'] = [
            'enabled' => $twoFactor,
            'issuer' => 'SmileCore Test',
            'window' => 1,
            'recovery_codes' => 10,
            'pending_minutes' => 5,
            'require_system_roles' => false,
        ];

        file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n");
        $this->app = $this->boot();
    }

    /**
     * @param array<string, mixed> $profile
     */
    private function fakeOAuth(array $profile): void
    {
        $transport = static function (string $method, string $url, array $headers, string $body) use ($profile): array {
            if (str_contains($url, 'token')) {
                return ['status' => 200, 'body' => '{"access_token":"token-oauth"}'];
            }

            return ['status' => 200, 'body' => (string) json_encode($profile)];
        };
        $client = new OAuthClient([
            'google' => [
                'client_id' => 'client-id',
                'client_secret' => 'client-secret',
                'redirect_uri' => 'http://127.0.0.1:8000/auth/oauth/google/callback',
            ],
        ], true, $transport);

        $this->app->container()->instance(OAuthClient::class, $client);
    }

    /**
     * @return array{0: string, 1: string} state, session cookie
     */
    private function startOAuth(): array
    {
        $response = $this->get('/auth/oauth/google/redirect');
        self::assertSame(302, $response->getStatusCode(), (string) $response->getBody());
        $location = $response->getHeaderLine('Location');
        self::assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        self::assertIsString($query['state'] ?? null);
        $cookie = $this->sessionCookie($response);
        self::assertNotSame('', $cookie);

        return [$query['state'], $cookie];
    }

    private function oauthCallback(string $state, string $cookie, string $code): ResponseInterface
    {
        $request = (new ServerRequest('GET', '/auth/oauth/google/callback', [], null, '1.1', ['REMOTE_ADDR' => '127.0.0.1']))
            ->withQueryParams(['code' => $code, 'state' => $state]);

        if ($cookie !== '') {
            $request = $request->withCookieParams(['smile_session' => $cookie]);
        }

        return $this->kernel()->handle($request);
    }

    private function get(string $uri, ?string $cookie = null): ResponseInterface
    {
        $request = new ServerRequest('GET', $uri, [], null, '1.1', ['REMOTE_ADDR' => '127.0.0.1']);

        if ($cookie !== null && $cookie !== '') {
            $request = $request->withCookieParams(['smile_session' => $cookie]);
        }

        return $this->kernel()->handle($request);
    }

    private function kernel(): Kernel
    {
        return $this->app->container()->get(Kernel::class);
    }

    private function sessionCookie(ResponseInterface $response): string
    {
        foreach ($response->getHeader('Set-Cookie') as $header) {
            if (preg_match('/smile_session=([a-f0-9]{40})/', $header, $matches) === 1) {
                return $matches[1];
            }
        }

        return '';
    }

    private function createUser(string $name, string $email): int
    {
        $class = $this->app->container()->get(Auth::class)->userModel();
        $user = $class::create([
            'name' => $name,
            'email' => $email,
            'password' => (new PasswordHasher())->hash('CorrectHorse1'),
        ]);
        self::assertInstanceOf(User::class, $user);

        return (int) $user->getKey();
    }

    private function boot(): Application
    {
        require_once $this->project . '/vendor/autoload.php';
        $app = (static function (string $file): mixed {
            return require $file;
        })($this->project . '/bootstrap/app.php');
        self::assertInstanceOf(Application::class, $app);

        return $app->boot();
    }

    private function writeProjectFiles(): void
    {
        $root = dirname(__DIR__, 2);

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/oauth-test\"\n}\n");
        TempProject::writeFile($this->project, 'vendor/autoload.php', <<<PHP
<?php
require_once '{$root}/vendor/autoload.php';

spl_autoload_register(static function (string \$class): void {
    if (!str_starts_with(\$class, 'App\\\\')) {
        return;
    }

    \$file = __DIR__ . '/../app/' . str_replace('\\\\', '/', substr(\$class, 4)) . '.php';

    if (is_file(\$file)) {
        require \$file;
    }
});
PHP);

        TempProject::writeFile($this->project, 'bootstrap/app.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Notification\NotificationServiceProvider;

$app = new Application(dirname(__DIR__));
$app->register(new DatabaseServiceProvider($app));
$app->register(new HttpServiceProvider($app));
$app->register(new NotificationServiceProvider($app));

return $app;
PHP);

        TempProject::writeConfig($this->project, 'app', [
            'name' => 'SmileCore OAuth Test',
            'env' => 'local',
            'debug' => true,
            'url' => 'http://127.0.0.1:8000',
            'key' => str_repeat('a', 64),
            'timezone' => 'UTC',
            'locale' => 'id',
        ]);
        TempProject::writeConfig($this->project, 'database', [
            'default' => 'mysql',
            'connections' => ['mysql' => self::databaseConfig()],
        ]);
        TempProject::writeConfig($this->project, 'notification', [
            'channels' => [
                'mail' => [
                    'transport' => 'array',
                    'from' => 'no-reply@example.test',
                    'from_name' => 'SmileCore Test',
                ],
            ],
        ]);
        TempProject::writeConfig($this->project, 'http', [
            'middleware' => [
                \SmileCore\Http\Middleware\StartSession::class,
                \SmileCore\Auth\Middleware\RememberMeSession::class,
                \SmileCore\Http\Middleware\VerifyCsrfToken::class,
                \SmileCore\Http\Middleware\SecurityHeaders::class,
            ],
            'routes' => ['routes/web.php'],
        ]);
        TempProject::writeConfig($this->project, 'security', [
            'csrf_except' => [],
            'headers' => [],
        ]);
        TempProject::writeConfig($this->project, 'session', [
            'driver' => 'array',
            'name' => 'smile_session',
            'path' => '/',
            'lifetime' => 120,
            'same_site' => 'Lax',
            'http_only' => true,
            'secure' => false,
        ]);
        TempProject::writeFile($this->project, 'routes/web.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Auth\Middleware\Authenticate;
use SmileCore\Http\Response;
use SmileCore\Routing\Router;

return function (Router $router): void {
    $router->get('/dashboard', static fn (): \Psr\Http\Message\ResponseInterface => Response::html('<h1>Dashboard</h1>'))
        ->middleware(Authenticate::class);
};
PHP);
    }

    private function truncate(string $table): void
    {
        try {
            $this->connection->table($table)->truncate();
        } catch (\Throwable) {
            // Tabel belum dibuat.
        }
    }

    private function dropAuthTables(): void
    {
        $schema = $this->connection->pdo();

        foreach (['social_accounts', 'api_tokens', 'remember_tokens', 'two_factor_authentications', 'auth_sessions', 'login_histories', 'user_role', 'role_permission', 'permissions', 'roles', 'login_attempts', 'password_reset_tokens', 'users'] as $table) {
            $schema->exec('DROP TABLE IF EXISTS `' . $table . '`');
        }

        try {
            $schema->exec("DELETE FROM `migrations` WHERE migration LIKE '%create_auth_tables%'");
        } catch (\PDOException) {
            // Tabel migrations belum ada.
        }
    }
}
