<?php

declare(strict_types=1);

namespace SmileCore\Tests\Security;

use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Auth\Api\ApiTokenStore;
use SmileCore\Auth\Auth;
use SmileCore\Auth\EmailVerification;
use SmileCore\Auth\PasswordBroker;
use SmileCore\Auth\PasswordHasher;
use SmileCore\Auth\Rbac;
use SmileCore\Auth\RememberMe;
use SmileCore\Auth\TwoFactor;
use SmileCore\Auth\User;
use SmileCore\Cli\Command\ApiTokenCommand;
use SmileCore\Cli\Command\ApiTokenListCommand;
use SmileCore\Cli\Command\ApiTokenRevokeCommand;
use SmileCore\Cli\Command\AuthInstallCommand;
use SmileCore\Cli\Command\MailTestCommand;
use SmileCore\Cli\Command\MakePermissionCommand;
use SmileCore\Cli\Command\MakeRoleCommand;
use SmileCore\Cli\Command\RoleAssignCommand;
use SmileCore\Cli\Command\RoleGrantCommand;
use SmileCore\Cli\Command\TwoFactorResetCommand;
use SmileCore\Cli\Command\UserRolesCommand;
use SmileCore\Database\Migration\Migrator;
use SmileCore\Foundation\Application;
use SmileCore\Http\Kernel;
use SmileCore\Http\Middleware\TrustProxies;
use SmileCore\Notification\ArrayMailer;
use SmileCore\Notification\Mailer;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * PHASE 5 acceptance: authentication and authorization must pass security tests.
 *
 * These tests exercise the real HTTP kernel, real sessions (array storage), real MySQL
 * tables from the installed migration, and the real middleware stack including CSRF.
 */
final class AuthSecurityTest extends DatabaseTestCase
{
    private string $project;

    private string $previousDirectory;

    private Application $app;

    private string $cookie = '';

    private string $token = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection->pdo();

        $this->dropAuthTables();

        $this->project = TempProject::create();
        $this->writeProjectFiles();

        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        $tester = new CommandTester(new AuthInstallCommand());
        $exit = $tester->execute([]);

        self::assertSame(0, $exit, $tester->getDisplay());

        $this->app = $this->boot();

        $migrator = $this->app->container()->get(Migrator::class);
        $migrator->run();

        $this->truncate('login_attempts');
        $this->truncate('password_reset_tokens');

        $this->createUser('Budi Santoso', 'budi@example.test', 'CorrectHorse1');
    }

    protected function tearDown(): void
    {
        if (!isset($this->project)) {
            // setUp() stopped early (for example the database was unavailable).
            parent::tearDown();

            return;
        }

        chdir($this->previousDirectory);
        TempProject::remove($this->project);

        // Leave the shared test database exactly as found: other suites count migrations.
        $this->dropAuthTables();

        parent::tearDown();
    }

    public function testLoginRegeneratesSessionAndLogoutInvalidatesEverySession(): void
    {
        $login = $this->get('/login');
        self::assertSame(200, $login->getStatusCode());
        $this->captureSession($login);

        $guestCookie = $this->cookie;
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches));
        $this->token = $matches[1];

        $wrong = $this->post('/login', [
            '_token' => $this->token,
            'email' => 'budi@example.test',
            'password' => 'PasswordSalah1',
        ]);

        self::assertSame(422, $wrong->getStatusCode());
        self::assertStringContainsString('Email atau password salah.', (string) $wrong->getBody());
        self::assertStringNotContainsString('tidak terdaftar', mb_strtolower((string) $wrong->getBody()));

        $success = $this->post('/login', [
            '_token' => $this->token,
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $guestCookie);

        self::assertSame(303, $success->getStatusCode());
        self::assertSame('/', $success->getHeaderLine('Location'));

        $newCookie = $this->sessionCookie($success);
        self::assertNotSame($guestCookie, $newCookie, 'Session id harus berubah saat login.');

        $dashboard = $this->get('/dashboard', $newCookie);
        self::assertSame(200, $dashboard->getStatusCode());

        $logout = $this->post('/logout', ['_token' => $this->token], $newCookie);
        self::assertSame(303, $logout->getStatusCode());
        self::assertSame('/login', $logout->getHeaderLine('Location'));

        self::assertSame(302, $this->get('/dashboard', $newCookie)->getStatusCode());
        self::assertSame(302, $this->get('/dashboard', $guestCookie)->getStatusCode());
    }

    public function testUnknownEmailIsRejectedTheSameWayAndRecordedAsAFailure(): void
    {
        $login = $this->get('/login');
        $this->captureSession($login);
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches));

        $response = $this->post('/login', [
            '_token' => $matches[1],
            'email' => 'tidak-ada@example.test',
            'password' => 'ApaSaja12345',
        ]);

        // Same status and message as a wrong password for an existing account, and the
        // attempt is still throttled so an unknown email cannot be probed for free.
        self::assertSame(422, $response->getStatusCode());
        self::assertStringContainsString('Email atau password salah.', (string) $response->getBody());
        self::assertSame(1, $this->connection->table('login_attempts')
            ->where('email', 'tidak-ada@example.test')
            ->where('success', 0)
            ->count());
    }

    public function testLoginRouteThrottlesManyDistinctEmailsFromOneIp(): void
    {
        $login = $this->get('/login');
        $this->captureSession($login);
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches));

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $response = $this->post('/login', [
                '_token' => $matches[1],
                'email' => 'acak' . $attempt . '@example.test',
                'password' => '',
            ]);

            self::assertSame(422, $response->getStatusCode());
        }

        $blocked = $this->post('/login', [
            '_token' => $matches[1],
            'email' => 'acak-terakhir@example.test',
            'password' => '',
        ]);

        self::assertSame(429, $blocked->getStatusCode());
    }

    public function testUnverifiedUserCannotLogInUntilTheEmailLinkIsOpened(): void
    {
        $this->enableVerification();

        $page = $this->get('/register');
        self::assertSame(200, $page->getStatusCode());
        $this->captureSession($page);
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $page->getBody(), $matches);

        $registered = $this->post('/register', [
            '_token' => $matches[1],
            'name' => 'Siti Aminah',
            'email' => 'siti@example.test',
            'password' => 'PasswordPanjang1',
            'password_confirmation' => 'PasswordPanjang1',
        ]);

        self::assertSame(303, $registered->getStatusCode());
        self::assertSame('/login?registered=1&verify=1', $registered->getHeaderLine('Location'));
        self::assertNull(
            $this->connection->table('users')->where('email', 'siti@example.test')->value('email_verified_at'),
        );

        $token = $this->verificationTokenFromMail('siti@example.test');
        self::assertNotSame('', $token);

        $login = $this->get('/login');
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $loginToken);

        $blocked = $this->post('/login', [
            '_token' => $loginToken[1],
            'email' => 'siti@example.test',
            'password' => 'PasswordPanjang1',
        ], $this->sessionCookie($login));

        self::assertSame(403, $blocked->getStatusCode());
        self::assertStringContainsString('Email belum diverifikasi', (string) $blocked->getBody());
        self::assertSame(302, $this->get('/dashboard', $this->sessionCookie($blocked))->getStatusCode());

        $verify = $this->get('/email/verify/' . $token);
        self::assertSame(303, $verify->getStatusCode());
        self::assertSame('/login?verified=1', $verify->getHeaderLine('Location'));
        self::assertNotNull(
            $this->connection->table('users')->where('email', 'siti@example.test')->value('email_verified_at'),
        );

        $loginPage = $this->get('/login');
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $loginPage->getBody(), $loginToken);

        $success = $this->post('/login', [
            '_token' => $loginToken[1],
            'email' => 'siti@example.test',
            'password' => 'PasswordPanjang1',
        ], $this->sessionCookie($loginPage));

        self::assertSame(303, $success->getStatusCode());
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($success))->getStatusCode());
    }

    public function testExpiredAndTamperedVerificationTokensAreRejected(): void
    {
        $this->enableVerification(false);

        $id = (int) $this->connection->table('users')->where('email', 'budi@example.test')->value('id');
        $key = (string) $this->app->config('app.key');
        $payload = $id . '|' . (time() - 10) . '|' . hash('sha256', 'budi@example.test');
        $expired = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=')
            . '.' . hash_hmac('sha256', $payload, $key);

        self::assertSame(403, $this->get('/email/verify/' . $expired)->getStatusCode());
        self::assertNull($this->connection->table('users')->where('id', $id)->value('email_verified_at'));

        $user = $this->app->container()->get(Auth::class)->userModel()::query()->where('id', $id)->first();
        self::assertInstanceOf(\SmileCore\Auth\User::class, $user);

        $valid = $this->app->container()->get(EmailVerification::class)->issue($user);
        $tampered = substr($valid, 0, -1) . (str_ends_with($valid, 'a') ? 'b' : 'a');

        self::assertSame(403, $this->get('/email/verify/' . $tampered)->getStatusCode());
        self::assertNull($this->connection->table('users')->where('id', $id)->value('email_verified_at'));

        self::assertSame(303, $this->get('/email/verify/' . $valid)->getStatusCode());
    }

    public function testResendNeverRevealsWhetherTheAddressExists(): void
    {
        $this->enableVerification(false);

        $before = count($this->mailer()->messages());

        $page = $this->get('/login');
        $this->captureSession($page);
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $page->getBody(), $matches);

        $known = $this->post('/email/verification-notification', ['_token' => $matches[1], 'email' => 'budi@example.test']);
        self::assertSame(200, $known->getStatusCode(), (string) $known->getBody());
        self::assertStringContainsString('Jika alamat itu terdaftar', (string) $known->getBody());
        self::assertSame($before + 1, count($this->mailer()->messages()));
        self::assertSame('budi@example.test', $this->mailer()->messages()[0]['to']);

        $login = $this->get('/login');
        $this->captureSession($login);
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $unknownToken);

        $unknown = $this->post('/email/verification-notification', [
            '_token' => $unknownToken[1],
            'email' => 'tidak-ada@example.test',
        ]);

        self::assertSame(200, $unknown->getStatusCode());
        self::assertStringContainsString('Jika alamat itu terdaftar', (string) $unknown->getBody());
        self::assertSame($before + 1, count($this->mailer()->messages()), 'Email tak dikenal tidak boleh mengirim apa pun.');
    }

    public function testVerifiedMiddlewareBlocksAUserWhoseEmailIsNotVerified(): void
    {
        $this->enableVerification(false);

        $this->connection->table('users')->where('email', 'budi@example.test')->update([
            'email_verified_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $login = $this->get('/login');
        $this->captureSession($login);
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches);

        $success = $this->post('/login', [
            '_token' => $matches[1],
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $success->getStatusCode());
        $session = $this->sessionCookie($success);

        self::assertSame(200, $this->get('/verified-only', $session)->getStatusCode());

        $this->connection->table('users')->where('email', 'budi@example.test')->update(['email_verified_at' => null]);
        self::assertSame(403, $this->get('/verified-only', $session)->getStatusCode());
    }

    public function testPasswordResetLinkIsSentThroughTheNotificationMailer(): void
    {
        $page = $this->get('/forgot-password');
        self::assertSame(200, $page->getStatusCode());

        $response = $this->post('/forgot-password', [
            '_token' => $this->csrf($page),
            'email' => 'budi@example.test',
        ], $this->sessionCookie($page));

        self::assertSame(200, $response->getStatusCode());

        $messages = $this->mailer()->messages();
        self::assertCount(1, $messages);
        self::assertSame('budi@example.test', $messages[0]['to']);
        self::assertSame('Atur ulang password akun Anda', $messages[0]['message']->subject);

        $url = (string) $messages[0]['message']->actionUrl;
        self::assertStringContainsString('/reset-password/', $url);
        self::assertStringContainsString($url, $messages[0]['message']->body());

        // The same answer for an unknown address, but no mail leaves the server.
        $again = $this->get('/forgot-password');
        $unknown = $this->post('/forgot-password', [
            '_token' => $this->csrf($again),
            'email' => 'tidak-ada@example.test',
        ], $this->sessionCookie($again));

        self::assertSame(200, $unknown->getStatusCode());
        self::assertCount(1, $this->mailer()->messages());
    }

    public function testRememberMeRestoresTheSessionAfterTheBrowserForgetsTheSessionCookie(): void
    {
        [, $remember] = $this->loginWithRemember();

        $dashboard = $this->get('/dashboard', '', $remember);

        self::assertSame(200, $dashboard->getStatusCode());
        self::assertNotSame('', $this->sessionCookie($dashboard), 'Session baru harus dibuat dari cookie remember.');

        [$selector, $validator] = explode(':', $remember, 2);
        $row = $this->connection->table('remember_tokens')->where('selector', $selector)->first();

        self::assertIsArray($row);
        self::assertSame(hash('sha256', $validator), $row['validator_hash']);
        self::assertNotSame($validator, $row['validator_hash'], 'Validator tidak boleh disimpan mentah.');
        self::assertSame((string) $this->connection->table('users')->where('email', 'budi@example.test')->value('password'), $row['password_hash']);
    }

    public function testRememberTokenExpiryIsReadAsUtcOutsideUtc(): void
    {
        $previous = date_default_timezone_get();
        date_default_timezone_set('Asia/Jakarta');

        try {
            [, $remember] = $this->loginWithRemember();
            [$selector] = explode(':', $remember, 2);
            $this->connection->table('remember_tokens')
                ->where('selector', $selector)
                ->update(['expires_at' => gmdate('Y-m-d H:i:s', time() + 3600)]);

            $dashboard = $this->get('/dashboard', '', $remember);

            self::assertSame(200, $dashboard->getStatusCode(), 'Token yang belum kedaluwarsa harus tetap valid.');
        } finally {
            date_default_timezone_set($previous);
        }
    }

    public function testLogoutRevokesTheRememberToken(): void
    {
        [$session, $remember] = $this->loginWithRemember();

        $logout = $this->post('/logout', ['_token' => $this->token], $session, $remember);

        self::assertSame(303, $logout->getStatusCode());
        self::assertStringContainsString('smile_remember=;', implode("\n", $logout->getHeader('Set-Cookie')));

        self::assertSame(302, $this->get('/dashboard', '', $remember)->getStatusCode());
        self::assertSame(0, $this->connection->table('remember_tokens')->where('selector', explode(':', $remember)[0])->count());
    }

    public function testPasswordChangeInvalidatesRememberTokens(): void
    {
        [, $remember] = $this->loginWithRemember();

        $this->connection->table('users')
            ->where('email', 'budi@example.test')
            ->update(['password' => (new PasswordHasher())->hash('PasswordBaru999')]);

        self::assertSame(302, $this->get('/dashboard', '', $remember)->getStatusCode());
        self::assertSame(0, $this->connection->table('remember_tokens')->where('selector', explode(':', $remember)[0])->count());
    }

    public function testMalformedRememberCookieIsIgnored(): void
    {
        self::assertSame(302, $this->get('/dashboard', '', 'bukan-token')->getStatusCode());
        self::assertSame(
            302,
            $this->get('/dashboard', '', str_repeat('a', 32) . ':' . str_repeat('b', 64))->getStatusCode(),
        );
    }

    public function testSixthFailedAttemptIsBlockedWith429(): void
    {
        $login = $this->get('/login');
        $this->captureSession($login);
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches);
        $this->token = $matches[1];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->post('/login', [
                '_token' => $this->token,
                'email' => 'budi@example.test',
                'password' => 'SalahTerus' . $attempt,
            ]);

            self::assertSame(422, $response->getStatusCode(), 'Percobaan ' . $attempt);
        }

        $blocked = $this->post('/login', [
            '_token' => $this->token,
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ]);

        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));
    }

    public function testCsrfIsRequiredForStateChangingRequests(): void
    {
        $login = $this->get('/login');
        $this->captureSession($login);

        $withoutToken = $this->post('/login', [
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ]);

        self::assertSame(403, $withoutToken->getStatusCode());
    }

    public function testAuthorizationUsesBackendPermissions(): void
    {
        $this->grant('Editor', 'students.view', false);
        $this->assignRole('budi@example.test', 'Editor');

        $this->loginAs('budi@example.test', 'CorrectHorse1');

        $allowed = $this->get('/admin/students');
        self::assertSame(200, $allowed->getStatusCode(), (string) $allowed->getBody());
        $denied = $this->get('/admin/students/create');
        self::assertSame(403, $denied->getStatusCode(), (string) $denied->getBody());

        $this->assignRole('budi@example.test', 'SuperAdmin');

        self::assertSame(200, $this->get('/admin/students/create')->getStatusCode());
    }

    public function testUserWithoutPermissionIsDenied(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');

        $denied = $this->get('/admin/students');
        self::assertSame(403, $denied->getStatusCode(), (string) $denied->getBody());
    }

    public function testPasswordResetIsSingleUseAndRevokesExistingSessions(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');
        $oldCookie = $this->cookie;

        $broker = $this->app->container()->get(PasswordBroker::class);
        $token = $broker->create('budi@example.test');

        self::assertIsString($token);
        self::assertTrue($broker->consume('budi@example.test', $token, 'PasswordBaru123'));
        self::assertFalse($broker->consume('budi@example.test', $token, 'PasswordLain123'));

        self::assertSame(302, $this->get('/dashboard', $oldCookie)->getStatusCode());

        $this->cookie = '';
        $this->token = '';

        $this->assertLoginRejected('CorrectHorse1');
        $this->loginAs('budi@example.test', 'PasswordBaru123');
    }

    public function testPasswordsAreHashedAndMassAssignmentCannotSetPrivileges(): void
    {
        $row = $this->connection->table('users')->where('email', 'budi@example.test')->first();

        self::assertIsArray($row);
        self::assertNotSame('CorrectHorse1', $row['password']);
        self::assertTrue((new PasswordHasher())->verify('CorrectHorse1', (string) $row['password']));

        $class = $this->app->container()->get(Auth::class)->userModel();
        $user = $class::create([
            'name' => 'Sari',
            'email' => 'sari@example.test',
            'password' => (new PasswordHasher())->hash('CorrectHorse2'),
            'is_admin' => 1,
            'status' => 'suspended',
        ]);

        self::assertArrayNotHasKey('is_admin', $user->toArray());
        $created = $this->connection->table('users')->where('email', 'sari@example.test')->first();
        self::assertIsArray($created);
        self::assertSame('active', $created['status']);
    }

    public function testRbacCommandsCreateRolePermissionAndGrant(): void
    {
        $role = new CommandTester(new MakeRoleCommand());
        self::assertSame(0, $role->execute(['name' => 'Admin']), $role->getDisplay());

        $permission = new CommandTester(new MakePermissionCommand());
        self::assertSame(0, $permission->execute(['name' => 'students.view']), $permission->getDisplay());

        $grant = new CommandTester(new RoleGrantCommand());
        self::assertSame(0, $grant->execute(['role' => 'Admin', 'permission' => 'students.view']), $grant->getDisplay());
        self::assertSame(0, $grant->execute(['role' => 'Admin', 'permission' => 'students.view']), $grant->getDisplay());

        self::assertSame(1, $this->connection->table('roles')->where('name', 'Admin')->count());
        self::assertSame(1, $this->connection->table('permissions')->where('name', 'students.view')->count());
        self::assertSame(1, $this->connection->table('role_permission')->count());
    }

    public function testRoleAssignCommandValidatesAndAssignsAndRevokesIdempotently(): void
    {
        $role = new CommandTester(new MakeRoleCommand());
        self::assertSame(0, $role->execute(['name' => 'Editor']), $role->getDisplay());

        $assign = new CommandTester(new RoleAssignCommand());

        self::assertSame(2, $assign->execute(['role' => 'Editor', 'email' => 'bukan-email']));
        self::assertStringContainsString('Email tidak valid', $assign->getDisplay());
        self::assertSame(2, $assign->execute(['role' => '9Admin', 'email' => 'budi@example.test']));

        self::assertSame(6, $assign->execute(['role' => 'Guru', 'email' => 'budi@example.test']));
        self::assertStringContainsString('Role "Guru" tidak ditemukan', $assign->getDisplay());

        self::assertSame(6, $assign->execute(['role' => 'Editor', 'email' => 'tidak-ada@example.test']));
        self::assertStringContainsString('tidak ditemukan', $assign->getDisplay());

        // Email dinormalisasi menjadi huruf kecil dan role tidak digandakan.
        self::assertSame(0, $assign->execute(['role' => 'Editor', 'email' => 'BUDI@example.test']), $assign->getDisplay());
        self::assertSame(0, $assign->execute(['role' => 'Editor', 'email' => 'budi@example.test']), $assign->getDisplay());

        $userId = (int) $this->connection->table('users')->where('email', 'budi@example.test')->value('id');
        self::assertSame(1, $this->connection->table('user_role')->where('user_id', $userId)->count());
        self::assertTrue((new Rbac($this->connection))->hasRole($userId, 'Editor'));

        self::assertSame(0, $assign->execute(['role' => 'Editor', 'email' => 'budi@example.test', '--revoke' => true]), $assign->getDisplay());
        self::assertSame(0, $assign->execute(['role' => 'Editor', 'email' => 'budi@example.test', '--revoke' => true]), $assign->getDisplay());

        self::assertSame(0, $this->connection->table('user_role')->where('user_id', $userId)->count());
        self::assertFalse((new Rbac($this->connection))->hasRole($userId, 'Editor'));
    }

    public function testRoleAssignCommandRefusesToRemoveLastActiveSystemUserWithoutForce(): void
    {
        $role = new CommandTester(new MakeRoleCommand());
        self::assertSame(0, $role->execute(['name' => 'SuperAdmin', '--system' => true]), $role->getDisplay());

        $assign = new CommandTester(new RoleAssignCommand());
        self::assertSame(0, $assign->execute(['role' => 'SuperAdmin', 'email' => 'budi@example.test']), $assign->getDisplay());

        $this->createUser('Sari', 'sari@example.test', 'CorrectHorse2');
        $this->createUser('Ina', 'ina@example.test', 'CorrectHorse3');

        self::assertSame(0, $assign->execute(['role' => 'SuperAdmin', 'email' => 'sari@example.test']), $assign->getDisplay());
        self::assertSame(0, $assign->execute(['role' => 'SuperAdmin', 'email' => 'ina@example.test']), $assign->getDisplay());

        $this->connection->table('users')->where('email', 'ina@example.test')->update(['status' => 'inactive']);

        $connection = $this->connection;
        $systemAssignments = function (string $email) use ($connection): int {
            $user = $connection->table('users')->where('email', $email)->first();

            if ($user === null) {
                return 0;
            }

            $systemRoleIds = [];

            foreach ($connection->table('roles')->where('is_system', 1)->get() as $systemRole) {
                $systemRoleIds[] = (int) ($systemRole['id'] ?? 0);
            }

            return (int) $connection->table('user_role')
                ->where('user_id', (int) ($user['id'] ?? 0))
                ->whereIn('role_id', $systemRoleIds)
                ->count();
        };

        // Sari masih aktif, jadi pencabutan Budi aman.
        self::assertSame(0, $assign->execute(['role' => 'SuperAdmin', 'email' => 'budi@example.test', '--revoke' => true]), $assign->getDisplay());
        self::assertSame(0, $systemAssignments('budi@example.test'));

        // Sari kini satu-satunya pengguna aktif dengan role sistem.
        self::assertSame(5, $assign->execute(['role' => 'SuperAdmin', 'email' => 'sari@example.test', '--revoke' => true]), $assign->getDisplay());
        self::assertStringContainsString('--force', $assign->getDisplay());
        self::assertSame(1, $systemAssignments('sari@example.test'));

        self::assertSame(0, $assign->execute(['role' => 'SuperAdmin', 'email' => 'sari@example.test', '--revoke' => true, '--force' => true]), $assign->getDisplay());
        self::assertSame(0, $systemAssignments('sari@example.test'));
    }

    public function testUserRolesCommandShowsAssignmentsAsTextAndJson(): void
    {
        $role = new CommandTester(new MakeRoleCommand());
        self::assertSame(0, $role->execute(['name' => 'Editor']), $role->getDisplay());
        self::assertSame(0, $role->execute(['name' => 'Guru']), $role->getDisplay());

        $assign = new CommandTester(new RoleAssignCommand());
        self::assertSame(0, $assign->execute(['role' => 'Editor', 'email' => 'budi@example.test']), $assign->getDisplay());
        self::assertSame(0, $assign->execute(['role' => 'Guru', 'email' => 'budi@example.test']), $assign->getDisplay());

        $roles = new CommandTester(new UserRolesCommand());
        self::assertSame(0, $roles->execute(['email' => 'budi@example.test']), $roles->getDisplay());

        $display = $roles->getDisplay();
        self::assertStringContainsString('budi@example.test', $display);
        self::assertStringContainsString('Editor', $display);
        self::assertStringContainsString('Guru', $display);

        $json = new CommandTester(new UserRolesCommand());
        self::assertSame(0, $json->execute(['email' => 'BUDI@example.test', '--json' => true]), $json->getDisplay());

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($json->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('budi@example.test', $decoded['email']);
        self::assertIsInt($decoded['user_id']);

        /** @var list<string> $roleNames */
        $roleNames = $decoded['roles'];
        sort($roleNames);

        self::assertSame(['Editor', 'Guru'], $roleNames);

        $this->createUser('Sari', 'sari@example.test', 'CorrectHorse2');

        $empty = new CommandTester(new UserRolesCommand());
        self::assertSame(0, $empty->execute(['email' => 'sari@example.test', '--json' => true]), $empty->getDisplay());

        /** @var array<string, mixed> $emptyDecoded */
        $emptyDecoded = json_decode($empty->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $emptyDecoded['roles']);

        self::assertSame(0, $empty->execute(['email' => 'sari@example.test']), $empty->getDisplay());
        self::assertStringContainsString('belum punya role', $empty->getDisplay());

        self::assertSame(2, $empty->execute(['email' => 'bukan-email']), $empty->getDisplay());
        self::assertSame(6, $empty->execute(['email' => 'tidak-ada@example.test']), $empty->getDisplay());
    }

    public function testRegistrationRoutesAreAbsentWhenDisabled(): void
    {
        self::assertSame(404, $this->get('/register')->getStatusCode());
    }

    public function testApiTokenCommandIssuesAUsableToken(): void
    {
        $tester = new CommandTester(new ApiTokenCommand());
        $exit = $tester->execute([
            'email' => 'budi@example.test',
            '--name' => 'Mobile',
            '--abilities' => 'students.read',
            '--days' => '30',
        ]);

        self::assertSame(0, $exit, $tester->getDisplay());
        self::assertSame(1, preg_match('/(smile_[a-f0-9]{64})/', $tester->getDisplay(), $matches));

        $store = new ApiTokenStore($this->connection);
        $token = $store->find($matches[1]);

        self::assertNotNull($token);
        self::assertSame('Mobile', $token->name);
        self::assertTrue($token->can('students.read'));
        self::assertFalse($token->can('students.write'));
        self::assertNotNull($token->expiresAt);
    }

    public function testApiTokenRevokeCommandIsScopedToTheOwner(): void
    {
        $store = new ApiTokenStore($this->connection);
        $budiId = (int) $this->connection->table('users')->where('email', 'budi@example.test')->value('id');
        $this->createUser('Sari', 'sari@example.test', 'CorrectHorse2');

        $issued = $store->issue($budiId, 'Mobile', ['students.read']);
        $id = (string) $issued->token->id;
        $tester = new CommandTester(new ApiTokenRevokeCommand());

        $wrongOwner = $tester->execute(['email' => 'sari@example.test', 'id' => $id]);
        self::assertSame(1, $wrongOwner, $tester->getDisplay());
        self::assertStringContainsString('tidak ditemukan', $tester->getDisplay());
        self::assertNotNull($store->find($issued->plainText));

        $revoked = $tester->execute(['email' => 'budi@example.test', 'id' => $id]);
        self::assertSame(0, $revoked, $tester->getDisplay());
        self::assertStringContainsString('dicabut', $tester->getDisplay());
        self::assertNull($store->find($issued->plainText));

        self::assertSame(1, $tester->execute(['email' => 'budi@example.test', 'id' => $id]));
        self::assertSame(2, $tester->execute(['email' => 'budi@example.test', 'id' => 'bukan-angka']));
    }

    public function testApiTokenListCommandShowsOnlyTheOwnersTokensAndTheirIdsRevoke(): void
    {
        $store = new ApiTokenStore($this->connection);
        $budiId = (int) $this->connection->table('users')->where('email', 'budi@example.test')->value('id');
        $this->createUser('Sari', 'sari@example.test', 'CorrectHorse2');
        $sariId = (int) $this->connection->table('users')->where('email', 'sari@example.test')->value('id');

        $issued = $store->issue($budiId, 'Budi mobile', ['students.read', 'students.write'], 30);
        $store->issue($sariId, 'Sari tablet', ['*']);

        $list = new CommandTester(new ApiTokenListCommand());
        self::assertSame(0, $list->execute(['email' => 'budi@example.test']), $list->getDisplay());

        $display = $list->getDisplay();
        self::assertStringContainsString((string) $issued->token->id, $display);
        self::assertStringContainsString('Budi mobile', $display);
        self::assertStringContainsString('students.read, students.write', $display);
        self::assertStringNotContainsString('Sari tablet', $display);
        self::assertStringNotContainsString($issued->plainText, $display);

        self::assertSame(0, $list->execute(['email' => 'budi@example.test', '--json' => true]), $list->getDisplay());

        $json = json_decode($list->getDisplay(), true);
        self::assertIsArray($json);
        self::assertCount(1, $json);
        self::assertSame($issued->token->id, $json[0]['id']);
        self::assertSame('Budi mobile', $json[0]['name']);
        self::assertSame(['students.read', 'students.write'], $json[0]['abilities']);
        self::assertNotNull($json[0]['expires_at']);
        self::assertNull($json[0]['last_used_at']);
        self::assertStringNotContainsString($issued->plainText, $list->getDisplay());

        $revoke = new CommandTester(new ApiTokenRevokeCommand());
        self::assertSame(0, $revoke->execute([
            'email' => 'budi@example.test',
            'id' => (string) $issued->token->id,
        ]), $revoke->getDisplay());
        self::assertNull($store->find($issued->plainText));

        self::assertSame(0, $list->execute(['email' => 'budi@example.test']));
        self::assertStringContainsString('Belum ada token API', $list->getDisplay());
        self::assertSame(0, $list->execute(['email' => 'budi@example.test', '--json' => true]));
        self::assertSame([], json_decode($list->getDisplay(), true));
        self::assertSame(1, $list->execute(['email' => 'tidak-ada@example.test']));
    }

    public function testTwoFactorEnrollmentShowsASecretConfirmsAndStoresOnlyEncryptedData(): void
    {
        $this->enableTwoFactor();
        $this->loginAs('budi@example.test', 'CorrectHorse1');

        $page = $this->get('/two-factor');
        self::assertSame(200, $page->getStatusCode());
        self::assertStringContainsString('Aktifkan 2FA', (string) $page->getBody());

        $start = $this->post('/two-factor/enable', ['_token' => $this->csrf($page)]);
        self::assertSame(200, $start->getStatusCode(), (string) $start->getBody());
        self::assertSame(1, preg_match('/class="secret">([A-Z2-7]+)</', (string) $start->getBody(), $matches));
        $secret = $matches[1];
        self::assertNotSame('', $secret);

        $confirm = $this->post('/two-factor/confirm', [
            '_token' => $this->csrf($start),
            'code' => TwoFactor::code($secret, time()),
        ]);

        self::assertSame(200, $confirm->getStatusCode(), (string) $confirm->getBody());
        self::assertStringContainsString('2FA aktif', (string) $confirm->getBody());
        self::assertSame(10, preg_match_all('/[A-Z2-9]{5}-[A-Z2-9]{5}/', (string) $confirm->getBody(), $codes));

        $row = $this->connection->table('two_factor_authentications')->where('user_id', $this->userId('budi@example.test'))->first();
        self::assertIsArray($row);
        self::assertNotNull($row['confirmed_at']);
        self::assertNotSame($secret, $row['secret'], 'Secret tidak boleh disimpan mentah.');
        self::assertStringStartsWith('v1:', (string) $row['secret']);
        self::assertStringNotContainsString($codes[0][0], (string) $row['recovery_codes'], 'Kode pemulihan harus disimpan sebagai hash.');
        self::assertSame(hash('sha256', str_replace('-', '', $codes[0][0])), json_decode((string) $row['recovery_codes'], true)[0]);
    }

    public function testSystemRoleWithoutTwoFactorCannotLogInUntilEnrollmentIsConfirmed(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');

        $login = $this->get('/login');
        self::assertSame(200, $login->getStatusCode());

        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('/two-factor/enroll', $response->getHeaderLine('Location'));

        $cookie = $this->sessionCookie($response);
        self::assertNotSame('', $cookie, 'Sesi pending harus membawa id sesi baru.');
        self::assertSame(302, $this->get('/dashboard', $cookie)->getStatusCode(), 'Belum boleh ada sesi login sebelum 2FA terdaftar.');

        $page = $this->get('/two-factor/enroll', $cookie);
        self::assertSame(200, $page->getStatusCode(), (string) $page->getBody());
        self::assertSame(1, preg_match('/class="secret">([A-Z2-7]+)</', (string) $page->getBody(), $matches));
        $secret = $matches[1];

        $confirm = $this->post('/two-factor/enroll', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($secret, time()),
        ], $cookie);

        self::assertSame(200, $confirm->getStatusCode(), (string) $confirm->getBody());
        self::assertStringContainsString('2FA aktif', (string) $confirm->getBody());
        self::assertSame(10, preg_match_all('/[A-Z2-9]{5}-[A-Z2-9]{5}/', (string) $confirm->getBody(), $codes));

        $session = $this->sessionCookie($confirm);
        self::assertSame(200, $this->get('/dashboard', $session)->getStatusCode(), 'Setelah konfirmasi, sesi login dibuat.');
        self::assertNotNull(
            $this->connection->table('two_factor_authentications')->where('user_id', $this->userId('budi@example.test'))->value('confirmed_at'),
        );
    }

    public function testAnEnrolledSystemUserStillNeedsTheChallenge(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');
        $this->enrollTwoFactor();

        // passwordStep() asserts the redirect to /two-factor-challenge and returns the
        // pending cookie; no session may exist before the code is entered.
        $cookie = $this->passwordStep();

        self::assertSame(302, $this->get('/dashboard', $cookie)->getStatusCode());
    }

    public function testTwoFactorEnabledDoesNotBlockUsersWithoutASystemRole(): void
    {
        $this->enableTwoFactor();

        $this->loginAs('budi@example.test', 'CorrectHorse1');

        self::assertSame(200, $this->get('/dashboard')->getStatusCode());
    }

    public function testSystemRoleLogsInNormallyWhileTwoFactorIsDisabled(): void
    {
        $this->makeSystem('budi@example.test');

        $this->loginAs('budi@example.test', 'CorrectHorse1');

        self::assertSame(200, $this->get('/dashboard')->getStatusCode());
    }

    public function testTheSystemRoleRequirementCanBeTurnedOffInConfig(): void
    {
        $this->enableTwoFactor(false);
        $this->makeSystem('budi@example.test');

        $this->loginAs('budi@example.test', 'CorrectHorse1');

        self::assertSame(200, $this->get('/dashboard')->getStatusCode());
    }

    public function testSystemUserCannotDisableTwoFactor(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');
        [$secret] = $this->enrollTwoFactor();
        $this->fullTwoFactorLogin($secret);

        $page = $this->get('/two-factor');
        self::assertSame(200, $page->getStatusCode());

        $disable = $this->post('/two-factor/disable', [
            '_token' => $this->csrf($page),
            'password' => 'CorrectHorse1',
        ]);

        self::assertSame(409, $disable->getStatusCode(), (string) $disable->getBody());
        self::assertStringContainsString('wajib', (string) $disable->getBody());
        self::assertTrue($this->twoFactor()->isEnabledFor($this->user('budi@example.test')));
    }

    public function testRememberMeTokenIsOnlyCreatedAfterTheSecondFactorIsConfirmed(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');

        $tokens = fn (): int => (int) $this->connection->table('remember_tokens')
            ->where('user_id', $this->userId('budi@example.test'))
            ->count();

        $login = $this->get('/login');
        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
            'remember' => '1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('/two-factor/enroll', $response->getHeaderLine('Location'));
        self::assertSame(0, $tokens(), 'Token remember tidak boleh dibuat sebelum 2FA dikonfirmasi.');
        self::assertSame('', $this->rememberCookie($response), 'Cookie remember tidak boleh dikirim sebelum kode benar.');

        $cookie = $this->sessionCookie($response);
        $page = $this->get('/two-factor/enroll', $cookie);
        self::assertSame(200, $page->getStatusCode());
        self::assertSame(0, $tokens(), 'Membuka halaman pendaftaran tidak boleh membuat token.');

        self::assertSame(1, preg_match('/class="secret">([A-Z2-7]+)</', (string) $page->getBody(), $matches));

        $wrong = $this->post('/two-factor/enroll', [
            '_token' => $this->csrf($page),
            'code' => '000000',
        ], $cookie);

        self::assertSame(422, $wrong->getStatusCode());
        self::assertSame(0, $tokens(), 'Kode salah tidak boleh membuat token remember.');
        self::assertSame('', $this->rememberCookie($wrong));

        $confirm = $this->post('/two-factor/enroll', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($matches[1], time()),
        ], $cookie);

        self::assertSame(200, $confirm->getStatusCode(), (string) $confirm->getBody());
        self::assertSame(1, $tokens(), 'Token remember dibuat setelah kode benar.');
        self::assertNotSame('', $this->rememberCookie($confirm));
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($confirm))->getStatusCode());
    }

    public function testEachLoginIsListedAndRevokedIndividually(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');
        $first = $this->cookie;
        $second = $this->loginInFreshBrowser('budi@example.test');

        self::assertSame(2, $this->authSessionCount());
        self::assertSame(200, $this->get('/dashboard', $second)->getStatusCode());

        $list = $this->get('/account/sessions', $first);
        self::assertSame(200, $list->getStatusCode());
        self::assertStringContainsString('Perangkat ini', (string) $list->getBody());
        self::assertSame(1, substr_count((string) $list->getBody(), 'Perangkat lain'));

        $id = (int) $this->connection->table('auth_sessions')
            ->where('session_hash', hash('sha256', $second))
            ->value('id');

        $revoke = $this->post('/account/sessions/revoke', [
            '_token' => $this->csrf($list),
            'id' => (string) $id,
        ], $first);

        self::assertSame(303, $revoke->getStatusCode(), (string) $revoke->getBody());
        self::assertSame(302, $this->get('/dashboard', $second)->getStatusCode(), 'Perangkat yang dicabut tidak boleh punya sesi lagi.');
        self::assertSame(200, $this->get('/dashboard', $first)->getStatusCode(), 'Perangkat ini harus tetap masuk.');
        self::assertSame(1, $this->authSessionCount());
    }

    public function testRevokeOthersKeepsTheCurrentSession(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');
        $first = $this->cookie;
        $second = $this->loginInFreshBrowser('budi@example.test');
        $third = $this->loginInFreshBrowser('budi@example.test');

        self::assertSame(3, $this->authSessionCount());

        $list = $this->get('/account/sessions', $first);
        $revoke = $this->post('/account/sessions/revoke-others', ['_token' => $this->csrf($list)], $first);

        self::assertSame(303, $revoke->getStatusCode(), (string) $revoke->getBody());
        self::assertSame(302, $this->get('/dashboard', $second)->getStatusCode());
        self::assertSame(302, $this->get('/dashboard', $third)->getStatusCode());
        self::assertSame(200, $this->get('/dashboard', $first)->getStatusCode());
        self::assertSame(1, $this->authSessionCount());
    }

    public function testUserCannotRevokeAnotherUsersSession(): void
    {
        $this->createUser('Sari Dewi', 'sari@example.test', 'CorrectHorse2');

        $this->loginAs('budi@example.test', 'CorrectHorse1');
        $budi = $this->cookie;
        $sari = $this->loginInFreshBrowser('sari@example.test', 'CorrectHorse2');

        $id = (int) $this->connection->table('auth_sessions')
            ->where('session_hash', hash('sha256', $sari))
            ->value('id');

        $this->post('/account/sessions/revoke', ['_token' => $this->token, 'id' => (string) $id], $budi);

        self::assertSame(200, $this->get('/dashboard', $sari)->getStatusCode(), 'ID milik pengguna lain tidak boleh berpengaruh.');
        self::assertSame(2, $this->authSessionCount());
    }

    public function testLogoutRemovesTheSessionRow(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');
        self::assertSame(1, $this->authSessionCount());

        $session = $this->cookie;
        $logout = $this->post('/logout', ['_token' => $this->token], $session);
        self::assertSame(303, $logout->getStatusCode(), (string) $logout->getBody());

        self::assertSame(0, $this->authSessionCount());
        self::assertSame(302, $this->get('/dashboard')->getStatusCode());
    }

    public function testRevokingTheCurrentSessionLogsOut(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');
        $session = $this->cookie;

        $id = (int) $this->connection->table('auth_sessions')
            ->where('session_hash', hash('sha256', $session))
            ->value('id');

        $list = $this->get('/account/sessions', $session);
        self::assertSame(200, $list->getStatusCode(), (string) $list->getBody());
        self::assertStringContainsString('Perangkat ini', (string) $list->getBody());

        // A page with one device renders no form, so reuse the token from the login page.
        $revoke = $this->post('/account/sessions/revoke', [
            '_token' => $this->token,
            'id' => (string) $id,
        ], $session);

        self::assertSame(303, $revoke->getStatusCode(), (string) $revoke->getBody());
        self::assertSame('/login', $revoke->getHeaderLine('Location'));
        self::assertSame(0, $this->authSessionCount());
        self::assertSame(302, $this->get('/dashboard', $session)->getStatusCode());
    }

    public function testTwoFactorResetForcesEnrollmentAtTheNextLogin(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');
        [$secret] = $this->enrollTwoFactor();
        $this->fullTwoFactorLogin($secret);

        $reset = new CommandTester(new TwoFactorResetCommand());
        self::assertSame(0, $reset->execute(['email' => 'budi@example.test']), $reset->getDisplay());
        self::assertNull(
            $this->connection->table('two_factor_authentications')->where('user_id', $this->userId('budi@example.test'))->value('confirmed_at'),
        );

        // A fresh browser: the old session does not matter for the next login.
        $login = $this->get('/login', '');
        self::assertSame(200, $login->getStatusCode());

        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('/two-factor/enroll', $response->getHeaderLine('Location'), 'Reset 2FA harus memaksa pendaftaran lagi.');

        $cookie = $this->sessionCookie($response);
        self::assertNotSame('', $cookie);

        self::assertSame(302, $this->get('/dashboard', $cookie)->getStatusCode(), 'Belum boleh ada sesi sebelum 2FA terdaftar ulang.');
        self::assertSame(302, $this->get('/two-factor', $cookie)->getStatusCode(), 'Halaman pengaturan juga tidak boleh terbuka.');

        $page = $this->get('/two-factor/enroll', $cookie);
        self::assertSame(200, $page->getStatusCode());
        self::assertSame(1, preg_match('/class="secret">([A-Z2-7]+)</', (string) $page->getBody(), $matches));

        $confirm = $this->post('/two-factor/enroll', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($matches[1], time()),
        ], $cookie);

        self::assertSame(200, $confirm->getStatusCode(), (string) $confirm->getBody());
        self::assertStringContainsString('2FA aktif', (string) $confirm->getBody());
        self::assertNotNull(
            $this->connection->table('two_factor_authentications')->where('user_id', $this->userId('budi@example.test'))->value('confirmed_at'),
        );

        $session = $this->sessionCookie($confirm);
        self::assertNotSame('', $session, 'Sesi dibuat setelah pendaftaran ulang dikonfirmasi.');
        self::assertSame(200, $this->get('/dashboard', $session)->getStatusCode(), 'Dashboard harus bisa diakses lagi setelah pemulihan.');
        self::assertSame(200, $this->get('/two-factor', $session)->getStatusCode());
    }

    public function testTwoFactorResetRevokesEveryRememberedDevice(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');
        $this->enrollTwoFactor();

        $remember = $this->app->container()->get(RememberMe::class);
        $laptop = $remember->issue($this->user('budi@example.test'));
        $phone = $remember->issue($this->user('budi@example.test'));
        $tokens = fn (): int => (int) $this->connection->table('remember_tokens')
            ->where('user_id', $this->userId('budi@example.test'))
            ->count();
        self::assertSame(2, $tokens(), 'Dua perangkat harus punya token masing-masing.');

        $reset = new CommandTester(new TwoFactorResetCommand());
        self::assertSame(0, $reset->execute(['email' => 'budi@example.test']), $reset->getDisplay());

        self::assertSame(0, $tokens(), 'Semua token "Ingat saya" pengguna harus dicabut.');

        // Every remembered device stays out: no session, and no shortcut to enrollment.
        foreach ([$laptop, $phone] as $cookie) {
            $dashboard = $this->get('/dashboard', '', $cookie);
            self::assertSame(302, $dashboard->getStatusCode(), 'Perangkat yang diingat tidak boleh kembali.');
            self::assertSame('/login', $dashboard->getHeaderLine('Location'));

            $enroll = $this->get('/two-factor/enroll', '', $cookie);
            self::assertSame(303, $enroll->getStatusCode(), 'Cookie lama tidak boleh memulai pendaftaran.');
            self::assertSame('/login', $enroll->getHeaderLine('Location'));
        }

        // Password is still the only way back, and it forces enrollment again.
        $login = $this->get('/login', '');
        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('/two-factor/enroll', $response->getHeaderLine('Location'));
        self::assertSame(200, $this->get('/two-factor/enroll', $this->sessionCookie($response))->getStatusCode());
    }

    public function testDisablingTwoFactorFreesAPendingEnrollmentSession(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');

        $login = $this->get('/login', '');
        $pending = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $pending->getStatusCode(), (string) $pending->getBody());
        self::assertSame('/two-factor/enroll', $pending->getHeaderLine('Location'));
        $cookie = $this->sessionCookie($pending);

        // Support turns the feature off while a browser still holds a pending enrollment.
        $this->disableTwoFactor();

        $enroll = $this->get('/two-factor/enroll', $cookie);
        self::assertSame(303, $enroll->getStatusCode(), 'Pending lama tidak boleh menampilkan halaman pendaftaran.');
        self::assertSame('/login', $enroll->getHeaderLine('Location'), 'Pending harus dibersihkan, bukan diulang.');
        self::assertSame(302, $this->get('/dashboard', $cookie)->getStatusCode());

        // A fresh login goes straight through, without the enrollment detour.
        $again = $this->get('/login', '');
        $ok = $this->post('/login', [
            '_token' => $this->csrf($again),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($again));

        self::assertSame(303, $ok->getStatusCode(), (string) $ok->getBody());
        self::assertSame('/', $ok->getHeaderLine('Location'));
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($ok))->getStatusCode());
    }

    public function testRememberMeCookieCannotSkipMandatoryEnrollment(): void
    {
        $this->enableTwoFactor();
        $this->makeSystem('budi@example.test');

        $remember = $this->app->container()->get(RememberMe::class)->issue($this->user('budi@example.test'));
        $tokens = fn (): int => (int) $this->connection->table('remember_tokens')
            ->where('user_id', $this->userId('budi@example.test'))
            ->count();
        self::assertSame(1, $tokens());

        $redirect = $this->get('/dashboard', '', $remember);
        self::assertSame(302, $redirect->getStatusCode());
        self::assertSame('/two-factor/enroll', $redirect->getHeaderLine('Location'));

        $cookie = $this->sessionCookie($redirect);
        self::assertNotSame('', $cookie);

        // The browser keeps sending the remember cookie to the enrollment page; that must
        // not redirect again in a loop.
        $page = $this->get('/two-factor/enroll', $cookie, $remember);
        self::assertSame(200, $page->getStatusCode());
        self::assertSame(302, $this->get('/dashboard', $cookie)->getStatusCode(), 'Cookie remember tidak boleh membuat sesi login.');
        self::assertSame(1, $tokens(), 'Membuka halaman pendaftaran tidak boleh membuat token baru.');

        self::assertSame(1, preg_match('/class="secret">([A-Z2-7]+)</', (string) $page->getBody(), $matches));
        $secret = $matches[1];

        $confirm = $this->post('/two-factor/enroll', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($secret, time()),
        ], $cookie, $remember);

        self::assertSame(200, $confirm->getStatusCode(), (string) $confirm->getBody());
        self::assertStringContainsString('2FA aktif', (string) $confirm->getBody());
        self::assertSame(10, preg_match_all('/[A-Z2-9]{5}-[A-Z2-9]{5}/', (string) $confirm->getBody(), $codes));

        self::assertSame(1, $tokens(), 'Alur cookie tidak boleh membuat token remember tambahan.');
        self::assertSame('', $this->rememberCookie($confirm), 'Cookie remember lama tidak perlu diterbitkan ulang.');

        $session = $this->sessionCookie($confirm);
        self::assertNotSame('', $session, 'Sesi login baru dibuat setelah kode dikonfirmasi.');
        self::assertNotSame($cookie, $session, 'ID sesi harus berganti saat login.');
        self::assertSame(200, $this->get('/dashboard', $session)->getStatusCode());
        self::assertNotNull(
            $this->connection->table('two_factor_authentications')->where('user_id', $this->userId('budi@example.test'))->value('confirmed_at'),
        );
    }

    public function testLoginWithTwoFactorNeedsAValidCodeAndRejectsReplays(): void
    {
        $this->enableTwoFactor();
        [$secret] = $this->enrollTwoFactor();

        $challengeCookie = $this->passwordStep();
        self::assertSame(302, $this->get('/dashboard', $challengeCookie)->getStatusCode(), 'Belum boleh ada sesi sebelum kode.');

        $challenge = $this->get('/two-factor-challenge', $challengeCookie);
        self::assertSame(200, $challenge->getStatusCode());

        $wrong = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($challenge),
            'code' => '000000',
        ], $challengeCookie);
        self::assertSame(422, $wrong->getStatusCode());
        self::assertSame(302, $this->get('/dashboard', $challengeCookie)->getStatusCode());

        $code = TwoFactor::code($secret, time());
        $ok = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($challenge),
            'code' => $code,
        ], $challengeCookie);

        self::assertSame(303, $ok->getStatusCode(), (string) $ok->getBody());
        $session = $this->sessionCookie($ok);
        self::assertSame(200, $this->get('/dashboard', $session)->getStatusCode());

        // Same code, second login: the recorded time step must reject it.
        $secondChallenge = $this->passwordStep();
        $secondPage = $this->get('/two-factor-challenge', $secondChallenge);
        $replay = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($secondPage),
            'code' => $code,
        ], $secondChallenge);

        self::assertSame(422, $replay->getStatusCode(), 'Kode yang sudah dipakai tidak boleh diterima.');
        self::assertSame(302, $this->get('/dashboard', $secondChallenge)->getStatusCode());
    }

    public function testRecoveryCodeWorksOnlyOnce(): void
    {
        $this->enableTwoFactor();
        [, $codes] = $this->enrollTwoFactor();

        $challengeCookie = $this->passwordStep();
        $page = $this->get('/two-factor-challenge', $challengeCookie);

        $used = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($page),
            'recovery_code' => strtolower($codes[0]),
        ], $challengeCookie);

        self::assertSame(303, $used->getStatusCode(), (string) $used->getBody());
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($used))->getStatusCode());
        self::assertSame(9, $this->twoFactor()->remainingRecoveryCodes($this->user('budi@example.test')));

        $second = $this->passwordStep();
        $secondPage = $this->get('/two-factor-challenge', $second);
        $reuse = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($secondPage),
            'recovery_code' => $codes[0],
        ], $second);

        self::assertSame(422, $reuse->getStatusCode());
        self::assertSame(9, $this->twoFactor()->remainingRecoveryCodes($this->user('budi@example.test')));
    }

    public function testRememberMeCookieCannotBypassTwoFactor(): void
    {
        $this->enableTwoFactor();
        [$secret] = $this->enrollTwoFactor();

        $remember = $this->app->container()->get(RememberMe::class)->issue($this->user('budi@example.test'));

        $redirect = $this->get('/dashboard', '', $remember);
        self::assertSame(302, $redirect->getStatusCode());
        self::assertSame('/two-factor-challenge', $redirect->getHeaderLine('Location'));

        $cookie = $this->sessionCookie($redirect);
        self::assertNotSame('', $cookie);
        // The browser still sends the remember cookie to the challenge page; that must not
        // redirect again in a loop.
        $page = $this->get('/two-factor-challenge', $cookie, $remember);
        self::assertSame(200, $page->getStatusCode());

        $ok = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($secret, time()),
        ], $cookie, $remember);

        self::assertSame(303, $ok->getStatusCode(), (string) $ok->getBody());
        self::assertSame(200, $this->get('/dashboard', $this->sessionCookie($ok))->getStatusCode());
    }

    public function testTooManyWrongChallengeAnswersEndThePendingLogin(): void
    {
        $this->enableTwoFactor();
        [$secret] = $this->enrollTwoFactor();

        $challengeCookie = $this->passwordStep();
        $page = $this->get('/two-factor-challenge', $challengeCookie);
        $token = $this->csrf($page);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            self::assertSame(422, $this->post('/two-factor-challenge', [
                '_token' => $token,
                'code' => '000000',
            ], $challengeCookie)->getStatusCode());
        }

        $locked = $this->post('/two-factor-challenge', ['_token' => $token, 'code' => '000000'], $challengeCookie);
        self::assertSame(429, $locked->getStatusCode());
        self::assertStringContainsString('Terlalu banyak percobaan', (string) $locked->getBody());

        $afterLock = $this->post('/two-factor-challenge', [
            '_token' => $token,
            'code' => TwoFactor::code($secret, time()),
        ], $challengeCookie);
        self::assertSame(303, $afterLock->getStatusCode());
        self::assertSame('/login', $afterLock->getHeaderLine('Location'), 'Tantangan yang hangus harus kembali ke login.');
    }

    public function testFailedTwoFactorCodesAreLimitedPerUserAndIpAcrossNewLogins(): void
    {
        $this->enableTwoFactor();
        [$secret] = $this->enrollTwoFactor();

        $firstCookie = $this->passwordStep();
        $firstPage = $this->get('/two-factor-challenge', $firstCookie);
        $firstToken = $this->csrf($firstPage);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            self::assertSame(422, $this->post('/two-factor-challenge', [
                '_token' => $firstToken,
                'code' => '000000',
            ], $firstCookie)->getStatusCode());
        }

        // Login ulang membuat sesi pending baru, tetapi hitungan gagal per pengguna+IP tetap.
        $secondCookie = $this->passwordStep();
        $secondPage = $this->get('/two-factor-challenge', $secondCookie);
        $blocked = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($secondPage),
            'code' => '000000',
        ], $secondCookie);

        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));
        self::assertStringContainsString('Terlalu banyak percobaan', (string) $blocked->getBody());
        self::assertSame(302, $this->get('/dashboard', $secondCookie)->getStatusCode());

        // Kode benar pun ditolak selama jendela blokir masih aktif.
        $thirdCookie = $this->passwordStep();
        $thirdPage = $this->get('/two-factor-challenge', $thirdCookie);
        $stillBlocked = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($thirdPage),
            'code' => TwoFactor::code($secret, time()),
        ], $thirdCookie);

        self::assertSame(429, $stillBlocked->getStatusCode());
        self::assertNotSame('', $stillBlocked->getHeaderLine('Retry-After'));
        self::assertSame(302, $this->get('/dashboard', $thirdCookie)->getStatusCode());
    }

    public function testDisablingTwoFactorNeedsThePassword(): void
    {
        $this->enableTwoFactor();
        [$secret] = $this->enrollTwoFactor();

        $this->fullTwoFactorLogin($secret);

        $page = $this->get('/two-factor');
        self::assertSame(200, $page->getStatusCode());
        self::assertStringContainsString('2FA aktif', (string) $page->getBody());
        self::assertStringContainsString('Sisa kode pemulihan: 10', (string) $page->getBody());

        $wrong = $this->post('/two-factor/disable', [
            '_token' => $this->csrf($page),
            'password' => 'PasswordSalah1',
        ]);
        self::assertSame(422, $wrong->getStatusCode());
        self::assertTrue($this->twoFactor()->isEnabledFor($this->user('budi@example.test')));

        $ok = $this->post('/two-factor/disable', [
            '_token' => $this->csrf($page),
            'password' => 'CorrectHorse1',
        ]);
        self::assertSame(200, $ok->getStatusCode());
        self::assertStringContainsString('2FA dimatikan', (string) $ok->getBody());
        self::assertFalse($this->twoFactor()->isEnabledFor($this->user('budi@example.test')));

        $this->cookie = '';
        $login = $this->get('/login');
        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/', $response->getHeaderLine('Location'));
    }

    public function testRegeneratingRecoveryCodesNeedsACurrentCodeAndReplacesTheOldSet(): void
    {
        $this->enableTwoFactor();
        [$secret] = $this->enrollTwoFactor();
        $before = $this->twoFactor()->remainingRecoveryCodes($this->user('budi@example.test'));

        $this->fullTwoFactorLogin($secret);
        $page = $this->get('/two-factor');

        $wrong = $this->post('/two-factor/recovery-codes', ['_token' => $this->csrf($page), 'code' => '000000']);
        self::assertSame(422, $wrong->getStatusCode());
        self::assertSame($before, $this->twoFactor()->remainingRecoveryCodes($this->user('budi@example.test')));

        $ok = $this->post('/two-factor/recovery-codes', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($secret, time() + 30),
        ]);

        self::assertSame(200, $ok->getStatusCode(), (string) $ok->getBody());
        self::assertStringContainsString('Kode pemulihan baru dibuat', (string) $ok->getBody());
        self::assertSame($before, $this->twoFactor()->remainingRecoveryCodes($this->user('budi@example.test')));
    }

    public function testTwoFactorResetCommandClearsOneUserAndLeavesTheOtherAlone(): void
    {
        $this->enableTwoFactor();
        $this->enrollTwoFactor('budi@example.test');
        $this->createUser('Sari', 'sari@example.test', 'CorrectHorse2');
        $this->enrollTwoFactor('sari@example.test');

        $this->app->container()->get(RememberMe::class)->issue($this->user('budi@example.test'));
        self::assertSame(1, $this->connection->table('remember_tokens')
            ->where('user_id', $this->userId('budi@example.test'))->count());

        $tester = new CommandTester(new TwoFactorResetCommand());

        self::assertSame(2, $tester->execute(['email' => '  ']));
        self::assertStringContainsString('Email pengguna wajib diisi', $tester->getDisplay());

        self::assertSame(1, $tester->execute(['email' => 'tidak-ada@example.test']));
        self::assertStringContainsString('tidak ditemukan', $tester->getDisplay());

        self::assertSame(0, $tester->execute(['email' => 'BUDI@example.test']), $tester->getDisplay());
        self::assertStringContainsString('2FA untuk budi@example.test direset', $tester->getDisplay());

        self::assertFalse($this->twoFactor()->isEnabledFor($this->user('budi@example.test')));
        self::assertTrue($this->twoFactor()->isEnabledFor($this->user('sari@example.test')), 'Pengguna lain tidak boleh tersentuh.');
        self::assertSame(0, $this->connection->table('remember_tokens')
            ->where('user_id', $this->userId('budi@example.test'))->count(), 'Token "Ingat saya" harus dicabut.');

        // Running it again is safe and reports that nothing was active.
        self::assertSame(0, $tester->execute(['email' => 'budi@example.test']));
        self::assertStringContainsString('tidak aktif', $tester->getDisplay());

        // Login no longer asks for a code.
        $this->cookie = '';
        $login = $this->get('/login');
        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('/', $response->getHeaderLine('Location'));
    }

    public function testForgotPasswordRequestsAreThrottledPerAddress(): void
    {
        $page = $this->get('/forgot-password');
        self::assertSame(200, $page->getStatusCode());
        $cookie = $this->sessionCookie($page);
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $page->getBody(), $matches));

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $allowed = $this->post('/forgot-password', [
                '_token' => $matches[1],
                'email' => 'tidak-ada@example.test',
            ], $cookie);

            self::assertSame(200, $allowed->getStatusCode(), 'Permintaan ke-' . $attempt . ' harus lolos.');
        }

        $blocked = $this->post('/forgot-password', [
            '_token' => $matches[1],
            'email' => 'tidak-ada@example.test',
        ], $cookie);

        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));
        self::assertSame(0, (int) $this->connection->table('password_reset_tokens')->count());
    }

    public function testRegisterSubmissionsAreThrottledPerAddress(): void
    {
        $this->enableVerification();

        $page = $this->get('/register');
        self::assertSame(200, $page->getStatusCode());
        $cookie = $this->sessionCookie($page);
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $page->getBody(), $matches));

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $rejected = $this->post('/register', [
                '_token' => $matches[1],
                'name' => 'Tamu ' . $attempt,
                'email' => 'pendaftar' . $attempt . '@example.test',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ], $cookie);

            self::assertSame(422, $rejected->getStatusCode(), 'Permintaan ke-' . $attempt . ' harus diproses, bukan dibatasi.');
        }

        $blocked = $this->post('/register', [
            '_token' => $matches[1],
            'name' => 'Tamu Terlalu Banyak',
            'email' => 'terlalu-banyak@example.test',
            'password' => 'PasswordPanjang1',
            'password_confirmation' => 'PasswordPanjang1',
        ], $cookie);

        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));
        self::assertSame(0, (int) $this->connection->table('users')->where('email', 'like', 'pendaftar%')->count());
        self::assertNull($this->connection->table('users')->where('email', 'terlalu-banyak@example.test')->value('id'));
    }

    public function testResetPasswordSubmissionsAreThrottledPerAddress(): void
    {
        $token = str_repeat('a', 64);
        $page = $this->get('/reset-password/' . $token . '?email=budi@example.test');
        self::assertSame(200, $page->getStatusCode());
        $cookie = $this->sessionCookie($page);
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $page->getBody(), $matches));

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $rejected = $this->post('/reset-password', [
                '_token' => $matches[1],
                'token' => $token,
                'email' => 'budi@example.test',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ], $cookie);

            self::assertSame(422, $rejected->getStatusCode(), 'Percobaan ke-' . $attempt . ' harus ditolak, bukan dibatasi.');
        }

        $blocked = $this->post('/reset-password', [
            '_token' => $matches[1],
            'token' => $token,
            'email' => 'budi@example.test',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ], $cookie);

        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));
    }

    public function testLoginAttemptRecordsTheForwardedVisitorAddressBehindATrustedProxy(): void
    {
        $this->enableTrustedProxy();

        $page = $this->get('/login');
        self::assertSame(200, $page->getStatusCode());

        $response = $this->post('/login', [
            '_token' => $this->csrf($page),
            'email' => 'budi@example.test',
            'password' => 'SalahSekali1',
        ], $this->sessionCookie($page), '', ['X-Forwarded-For' => '203.0.113.9, 127.0.0.1']);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('203.0.113.9', $this->connection->table('login_attempts')
            ->where('email', 'budi@example.test')
            ->where('success', 0)
            ->value('ip'));
    }

    public function testMailTestCommandSendsOnlyThroughTheMailTransport(): void
    {
        $tester = new CommandTester(new MailTestCommand());

        self::assertSame(2, $tester->execute(['email' => 'bukan-email']));
        self::assertStringContainsString('tidak valid', $tester->getDisplay());

        self::assertSame(8, $tester->execute(['email' => 'budi@example.test']));
        self::assertStringContainsString('MAIL_TRANSPORT=mail', $tester->getDisplay());
        self::assertStringContainsString('"array"', $tester->getDisplay());

        self::assertSame([], $this->mailer()->messages(), 'Tidak ada email yang boleh terkirim.');
    }

    private function disableTwoFactor(): void
    {
        $path = $this->project . '/config/auth.php';
        /** @var array<string, mixed> $config */
        $config = require $path;
        $twoFactor = is_array($config['two_factor'] ?? null) ? $config['two_factor'] : [];
        $twoFactor['enabled'] = false;
        $config['two_factor'] = $twoFactor;

        file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n");

        $this->app = $this->boot();
    }

    private function enableTwoFactor(bool $requireSystemRoles = true): void
    {
        $path = $this->project . '/config/auth.php';
        /** @var array<string, mixed> $config */
        $config = require $path;
        $config['two_factor'] = [
            'enabled' => true,
            'issuer' => 'SmileCore Test',
            'window' => 1,
            'recovery_codes' => 10,
            'pending_minutes' => 5,
            'require_system_roles' => $requireSystemRoles,
        ];

        file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n");

        $this->app = $this->boot();
    }

    /**
     * Gives one user a role with `is_system`, the documented super-admin marker.
     */
    private function makeSystem(string $email): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $roleId = $this->connection->table('roles')->insertGetId([
            'name' => 'super-admin',
            'label' => 'Super Admin',
            'is_system' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->connection->table('user_role')->insert([
            'user_id' => $this->userId($email),
            'role_id' => $roleId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @return array{0: string, 1: list<string>} secret, recovery codes
     */
    private function enrollTwoFactor(string $email = 'budi@example.test'): array
    {
        $twoFactor = $this->twoFactor();
        $user = $this->user($email);
        $secret = $twoFactor->beginEnrollment($user);
        $codes = $twoFactor->confirmEnrollment($user, TwoFactor::code($secret, time()));

        self::assertIsArray($codes);

        return [$secret, $codes];
    }

    private function twoFactor(): TwoFactor
    {
        return $this->app->container()->get(TwoFactor::class);
    }

    private function user(string $email): User
    {
        $class = $this->app->container()->get(Auth::class)->userModel();
        $user = $class::query()->where('email', $email)->first();

        self::assertInstanceOf(User::class, $user);

        return $user;
    }

    private function userId(string $email): int
    {
        return (int) $this->connection->table('users')->where('email', $email)->value('id');
    }

    public function testProfileCanBeUpdatedButEmailMustStayUnique(): void
    {
        $this->createUser('Sari Dewi', 'sari@example.test', 'CorrectHorse2');
        $this->loginAs('budi@example.test', 'CorrectHorse1');

        $page = $this->get('/account/profile');
        self::assertSame(200, $page->getStatusCode(), (string) $page->getBody());
        self::assertStringContainsString('Profil saya', (string) $page->getBody());

        $duplicate = $this->post('/account/profile', [
            '_token' => $this->csrf($page),
            'name' => 'Budi Baru',
            'email' => 'SARI@example.test',
        ]);

        self::assertSame(422, $duplicate->getStatusCode());
        self::assertStringContainsString('Email sudah dipakai akun lain.', (string) $duplicate->getBody());
        self::assertSame('budi@example.test', $this->connection->table('users')->where('id', $this->userId('budi@example.test'))->value('email'));

        $updated = $this->post('/account/profile', [
            '_token' => $this->csrf($page),
            'name' => 'Budi Baru',
            'email' => 'BUDI.BARU@example.test',
        ]);

        self::assertSame(303, $updated->getStatusCode(), (string) $updated->getBody());
        self::assertSame('/account/profile?status=updated', $updated->getHeaderLine('Location'));

        $row = $this->connection->table('users')->where('email', 'budi.baru@example.test')->first();
        self::assertIsArray($row);
        self::assertSame('Budi Baru', $row['name']);
        self::assertSame('budi.baru@example.test', $row['email']);
        self::assertSame(200, $this->get('/dashboard')->getStatusCode(), 'Sesi tetap aktif setelah profil diubah.');
    }

    public function testPasswordChangeNeedsCurrentPasswordAndSignsOutOtherDevices(): void
    {
        $this->loginAs('budi@example.test', 'CorrectHorse1');
        $first = $this->cookie;
        $second = $this->loginInFreshBrowser('budi@example.test', 'CorrectHorse1');

        $page = $this->get('/account/password', $first);
        self::assertSame(200, $page->getStatusCode(), (string) $page->getBody());
        self::assertStringContainsString('Ubah password', (string) $page->getBody());

        $wrongCurrent = $this->post('/account/password', [
            '_token' => $this->csrf($page),
            'current_password' => 'PasswordSalah1',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ], $first);
        self::assertSame(422, $wrongCurrent->getStatusCode());
        self::assertStringContainsString('Password saat ini salah.', (string) $wrongCurrent->getBody());

        $weak = $this->post('/account/password', [
            '_token' => $this->csrf($page),
            'current_password' => 'CorrectHorse1',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $first);
        self::assertSame(422, $weak->getStatusCode());
        self::assertStringContainsString('terlalu umum', (string) $weak->getBody());

        $changed = $this->post('/account/password', [
            '_token' => $this->csrf($page),
            'current_password' => 'CorrectHorse1',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ], $first);

        self::assertSame(303, $changed->getStatusCode(), (string) $changed->getBody());
        self::assertSame('/account/password?status=updated', $changed->getHeaderLine('Location'));

        $newCookie = $this->sessionCookie($changed);
        self::assertNotSame('', $newCookie);
        self::assertSame(200, $this->get('/dashboard', $newCookie)->getStatusCode(), 'Perangkat ini tetap masuk setelah ganti password.');
        self::assertSame(302, $this->get('/dashboard', $second)->getStatusCode(), 'Perangkat lain harus keluar.');
        self::assertSame(1, $this->authSessionCount());
        self::assertTrue((new PasswordHasher())->verify('PasswordBaru123', (string) $this->connection->table('users')->where('email', 'budi@example.test')->value('password')));

        $this->cookie = '';
        $this->token = '';
        $this->assertLoginRejected('CorrectHorse1');
        $this->loginAs('budi@example.test', 'PasswordBaru123');
    }

    public function testLoginHistoryShowsSuccessesAndFailuresForTheAccount(): void
    {
        $this->createUser('Sari Dewi', 'sari@example.test', 'CorrectHorse2');
        $this->cookie = '';
        $this->token = '';

        $login = $this->get('/login');
        $wrong = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => 'sari@example.test',
            'password' => 'PasswordSalah1',
        ], $this->sessionCookie($login), '', ['User-Agent' => 'SmileTest/1.0']);
        self::assertSame(422, $wrong->getStatusCode());

        $sariSession = $this->loginInFreshBrowser('sari@example.test', 'CorrectHorse2');

        $history = $this->get('/account/login-history', $sariSession);
        self::assertSame(200, $history->getStatusCode(), (string) $history->getBody());
        self::assertStringContainsString('Riwayat login', (string) $history->getBody());
        self::assertStringContainsString('Gagal', (string) $history->getBody());
        self::assertStringContainsString('Berhasil', (string) $history->getBody());

        $rows = $this->connection->table('login_histories')->where('user_id', $this->userId('sari@example.test'))->orderBy('id', 'asc')->get();
        self::assertCount(2, $rows);
        self::assertSame(0, (int) $rows[0]['success']);
        self::assertSame('SmileTest/1.0', $rows[0]['user_agent']);
        self::assertSame(1, (int) $rows[1]['success']);
        self::assertSame(0, (int) $this->connection->table('login_histories')->where('user_id', $this->userId('budi@example.test'))->count());
        self::assertSame(302, $this->get('/account/login-history', '')->getStatusCode());
    }

    private function csrf(ResponseInterface $response): string
    {
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $response->getBody(), $matches));

        return $matches[1];
    }

    /**
     * Starts a login with the right password and returns the session cookie that carries
     * the pending two-factor challenge.
     */
    private function passwordStep(string $email = 'budi@example.test', string $password = 'CorrectHorse1'): string
    {
        $this->cookie = '';
        $this->token = '';

        $login = $this->get('/login');
        self::assertSame(200, $login->getStatusCode());

        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => $email,
            'password' => $password,
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('/two-factor-challenge', $response->getHeaderLine('Location'));

        return $this->sessionCookie($response);
    }

    private function fullTwoFactorLogin(string $secret): string
    {
        $cookie = $this->passwordStep();
        $page = $this->get('/two-factor-challenge', $cookie);

        $response = $this->post('/two-factor-challenge', [
            '_token' => $this->csrf($page),
            'code' => TwoFactor::code($secret, time()),
        ], $cookie);

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        $this->cookie = $this->sessionCookie($response);

        return $this->cookie;
    }

    /**
     * Starts a second login without the cookie of the current test browser.
     */
    private function loginInFreshBrowser(string $email, string $password = 'CorrectHorse1'): string
    {
        $login = $this->get('/login', '');
        self::assertSame(200, $login->getStatusCode());

        $response = $this->post('/login', [
            '_token' => $this->csrf($login),
            'email' => $email,
            'password' => $password,
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());

        return $this->sessionCookie($response);
    }

    private function authSessionCount(): int
    {
        return (int) $this->connection->table('auth_sessions')->count();
    }

    private function loginAs(string $email, string $password): void
    {
        $this->cookie = '';
        $this->token = '';

        $login = $this->get('/login');
        self::assertSame(200, $login->getStatusCode());
        $this->captureSession($login);

        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches);
        $this->token = $matches[1];

        $response = $this->post('/login', [
            '_token' => $this->token,
            'email' => $email,
            'password' => $password,
        ]);

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());
        $this->cookie = $this->sessionCookie($response);
    }

    private function assertLoginRejected(string $password): void
    {
        $login = $this->get('/login');
        $this->captureSession($login);
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches);

        $response = $this->post('/login', [
            '_token' => $matches[1],
            'email' => 'budi@example.test',
            'password' => $password,
        ]);

        self::assertSame(422, $response->getStatusCode());
    }

    private function get(string $uri, ?string $cookie = null, string $remember = ''): ResponseInterface
    {
        $request = new ServerRequest('GET', $uri, [], null, '1.1', ['REMOTE_ADDR' => '127.0.0.1']);

        $cookie = $cookie ?? $this->cookie;
        $cookies = [];

        if ($cookie !== '') {
            $cookies['smile_session'] = $cookie;
        }

        if ($remember !== '') {
            $cookies['smile_remember'] = $remember;
        }

        if ($cookies !== []) {
            $request = $request->withCookieParams($cookies);
        }

        return $this->kernel()->handle($request);
    }

    private function rememberCookie(ResponseInterface $response): string
    {
        foreach ($response->getHeader('Set-Cookie') as $header) {
            if (preg_match('/smile_remember=([a-f0-9]{32}%3A[a-f0-9]{64})/', $header, $matches) === 1) {
                return rawurldecode($matches[1]);
            }
        }

        return '';
    }

    /**
     * @return array{0: string, 1: string} session cookie, remember cookie
     */
    private function loginWithRemember(): array
    {
        $login = $this->get('/login');
        self::assertSame(200, $login->getStatusCode());
        self::assertStringContainsString('name="remember" value="1"', (string) $login->getBody());
        preg_match('/name="_token" value="([a-f0-9]+)"/', (string) $login->getBody(), $matches);
        $this->token = $matches[1];

        $response = $this->post('/login', [
            '_token' => $this->token,
            'email' => 'budi@example.test',
            'password' => 'CorrectHorse1',
            'remember' => '1',
        ], $this->sessionCookie($login));

        self::assertSame(303, $response->getStatusCode(), (string) $response->getBody());

        $remember = $this->rememberCookie($response);
        self::assertNotSame('', $remember, 'Cookie remember tidak dikirim.');

        return [$this->sessionCookie($response), $remember];
    }

    private function enableTrustedProxy(): void
    {
        $path = $this->project . '/config/http.php';
        /** @var array<string, mixed> $config */
        $config = require $path;
        $config['trusted_proxies'] = ['127.0.0.1'];
        $middleware = is_array($config['middleware'] ?? null) ? $config['middleware'] : [];
        $config['middleware'] = array_values(array_unique([TrustProxies::class, ...$middleware]));

        file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n");

        $this->app = $this->boot();
    }

    private function enableVerification(bool $registration = true): void
    {
        $path = $this->project . '/config/auth.php';
        /** @var array<string, mixed> $config */
        $config = require $path;
        $config['verification'] = ['enabled' => true, 'expires_minutes' => 60];
        $config['registration'] = $registration;

        file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n");

        $this->app = $this->boot();
    }

    private function verificationTokenFromMail(string $email): string
    {
        foreach (array_reverse($this->mailer()->messages()) as $sent) {
            if ($sent['to'] !== $email) {
                continue;
            }

            $url = (string) ($sent['message']->actionUrl ?? '');

            if (preg_match('#/email/verify/(\S+)$#', $url, $matches) === 1) {
                return $matches[1];
            }
        }

        return '';
    }

    private function mailer(): ArrayMailer
    {
        $mailer = $this->app->container()->get(Mailer::class);

        self::assertInstanceOf(ArrayMailer::class, $mailer);

        return $mailer;
    }

    /**
     * @param array<string, string> $body
     * @param array<string, string> $headers
     */
    private function post(
        string $uri,
        array $body,
        ?string $cookie = null,
        string $remember = '',
        array $headers = [],
    ): ResponseInterface {
        $request = (new ServerRequest(
            'POST',
            $uri,
            ['Content-Type' => 'application/x-www-form-urlencoded'] + $headers,
            null,
            '1.1',
            ['REMOTE_ADDR' => '127.0.0.1'],
        ))->withParsedBody($body);

        $cookie = $cookie ?? $this->cookie;
        $cookies = [];

        if ($cookie !== '') {
            $cookies['smile_session'] = $cookie;
        }

        if ($remember !== '') {
            $cookies['smile_remember'] = $remember;
        }

        if ($cookies !== []) {
            $request = $request->withCookieParams($cookies);
        }

        return $this->kernel()->handle($request);
    }

    private function kernel(): Kernel
    {
        return $this->app->container()->get(Kernel::class);
    }

    private function captureSession(ResponseInterface $response): void
    {
        $this->cookie = $this->sessionCookie($response);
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

    private function createUser(string $name, string $email, string $password): void
    {
        $class = $this->app->container()->get(Auth::class)->userModel();

        $class::create([
            'name' => $name,
            'email' => $email,
            'password' => (new PasswordHasher())->hash($password),
        ]);
    }

    private function grant(string $role, string $permission, bool $system = false): void
    {
        $connection = $this->connection;

        $roleId = $connection->table('roles')->insertGetId([
            'name' => $role,
            'label' => $role,
            'is_system' => $system ? 1 : 0,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        if ($permission === '') {
            return;
        }

        $permissionId = $connection->table('permissions')->insertGetId([
            'name' => $permission,
            'group' => explode('.', $permission)[0],
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $connection->table('role_permission')->insert([
            'role_id' => $roleId,
            'permission_id' => $permissionId,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function assignRole(string $email, string $role): void
    {
        $connection = $this->connection;

        $userId = $connection->table('users')->where('email', $email)->value('id');
        $roleId = $connection->table('roles')->where('name', $role)->value('id');

        if ($role === 'SuperAdmin') {
            $roleId = $connection->table('roles')->insertGetId([
                'name' => 'SuperAdmin',
                'label' => 'Super Admin',
                'is_system' => 1,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $connection->table('user_role')->insert([
            'user_id' => (int) $userId,
            'role_id' => (int) $roleId,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function truncate(string $table): void
    {
        try {
            $this->connection->table($table)->truncate();
        } catch (\Throwable) {
            // Table does not exist yet; the migration will create it.
        }
    }

    private function dropAuthTables(): void
    {
        $schema = $this->connection->pdo();

        foreach (['api_tokens', 'remember_tokens', 'two_factor_authentications', 'auth_sessions', 'login_histories', 'user_role', 'role_permission', 'permissions', 'roles', 'login_attempts', 'password_reset_tokens', 'users'] as $table) {
            $schema->exec('DROP TABLE IF EXISTS `' . $table . '`');
        }

        try {
            $schema->exec("DELETE FROM `migrations` WHERE migration LIKE '%create_auth_tables%'");
        } catch (\PDOException) {
            // Repository table does not exist yet.
        }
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

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/auth-test\"\n}\n");

        TempProject::writeFile($this->project, 'vendor/autoload.php', <<<PHP
<?php
require '{$root}/vendor/autoload.php';

spl_autoload_register(static function (string \$class): void {
    \$map = [
        'App\\\\\\\\' => __DIR__ . '/../app/',
        'Database\\\\\\\\Factories\\\\\\\\' => __DIR__ . '/../database/factories/',
        'Database\\\\\\\\Seeders\\\\\\\\' => __DIR__ . '/../database/seeders/',
    ];

    foreach (\$map as \$prefix => \$directory) {
        if (!str_starts_with(\$class, \$prefix)) {
            continue;
        }

        \$file = \$directory . str_replace('\\\\\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';

        if (is_file(\$file)) {
            require \$file;
        }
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
            'name' => 'SmileCore Auth Test',
            'env' => 'local',
            'debug' => true,
            'url' => 'http://127.0.0.1:8000',
            'key' => str_repeat('a', 64),
            'timezone' => 'UTC',
            'locale' => 'id',
        ]);
        TempProject::writeConfig($this->project, 'database', [
            'default' => 'mysql',
            'connections' => ['mysql' => DatabaseTestCase::databaseConfig()],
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

    $router->get('/admin/students', static fn (): \Psr\Http\Message\ResponseInterface => Response::html('<h1>Daftar siswa</h1>'))
        ->middleware('can:students.view');

    $router->get('/admin/students/create', static fn (): \Psr\Http\Message\ResponseInterface => Response::html('<h1>Tambah siswa</h1>'))
        ->middleware('can:students.create');

    $router->get('/verified-only', static fn (): \Psr\Http\Message\ResponseInterface => Response::html('<h1>Terverifikasi</h1>'))
        ->middleware(\SmileCore\Auth\Middleware\Verified::class);
};
PHP);
    }
}
