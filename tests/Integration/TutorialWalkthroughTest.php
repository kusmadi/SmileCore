<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Cli\Command\BakeCommand;
use SmileCore\Cli\Command\DbSeedCommand;
use SmileCore\Cli\Command\MigrateCommand;
use SmileCore\Cli\Command\NewCommand;
use SmileCore\Cli\Project\Bootstrapper;
use SmileCore\Database\Migration\Migrator;
use SmileCore\Foundation\Application;
use SmileCore\Http\Kernel;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Throwable;

/**
 * Walks through the PHASE 11 tutorials exactly as a student would: `smile new`, configure
 * the database, `smile migrate`, `smile db:seed` / `smile bake`, then HTTP requests to the
 * running application (including CSRF, validation, CRUD, and the generated API).
 *
 * Composer install is replaced by a small autoload shim (the same technique used by the
 * other project-level integration tests) so the suite does not need network access.
 *
 * Each walkthrough boots a project with its own `App\Models\Student`; PHP classes cannot be
 * redeclared, so the test runs in a separate process from other generated-project tests.
 */
final class TutorialWalkthroughTest extends DatabaseTestCase
{
    /**
     * @var array<string, array{0: string|null, 1: string|null}>
     */
    private array $envBackup = [];

    private string $workspace = '';

    private string $previousDirectory = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupEnvironment();
        $this->applyDatabaseEnvironment();

        $this->workspace = sys_get_temp_dir() . '/smilecore-tutorial-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->previousDirectory = (string) getcwd();
    }

    protected function tearDown(): void
    {
        if ($this->previousDirectory !== '') {
            chdir($this->previousDirectory);
        }

        if ($this->workspace !== '') {
            TempProject::remove($this->workspace);
        }

        try {
            $this->cleanDatabase(
                ['guestbook_entries', 'students', 'notifications', 'jobs', 'failed_jobs', 'api_tokens'],
                ['%guestbook_entries%', '%create_students_table%', '%create_notifications_table%', '%create_jobs_table%', '%create_failed_jobs%', '%create_api_tokens_table%'],
            );
        } catch (Throwable) {
            // Database opsional: setUp() sudah skip bila server tidak tersedia.
        }

        $this->restoreEnvironment();

        parent::tearDown();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBukuTamuTutorialWorksEndToEnd(): void
    {
        $project = $this->createTutorialProject('bukutamu');

        $this->cleanDatabase(
            ['guestbook_entries', 'notifications', 'jobs', 'failed_jobs', 'api_tokens'],
            ['%guestbook_entries%', '%create_notifications_table%', '%create_jobs_table%', '%create_failed_jobs%', '%create_api_tokens_table%'],
        );

        $this->runCommand(new MigrateCommand(), [], 'migrate Buku Tamu');
        self::assertTrue($this->schema->hasTable('guestbook_entries'));

        $this->runCommand(new DbSeedCommand(), [], 'db:seed Buku Tamu');
        self::assertSame(2, $this->countRows('guestbook_entries'));

        $app = (new Bootstrapper())->boot($project);

        // 1. Halaman daftar: form + dua entri contoh.
        $index = $this->get($app, '/tamu');
        self::assertSame(200, $index->getStatusCode(), (string) $index->getBody());

        $body = (string) $index->getBody();
        self::assertStringContainsString('Budi', $body);
        self::assertStringContainsString('Sari', $body);

        $cookie = $this->sessionCookie($index);
        $token = $this->csrfToken($body);

        // 2. Kirim entri baru seperti form di tutorial.
        $created = $this->post($app, '/tamu', [
            '_token' => $token,
            'name' => 'Rina',
            'message' => 'Halo dari tutorial Buku Tamu.',
        ], $cookie);

        self::assertSame(303, $created->getStatusCode(), (string) $created->getBody());
        self::assertSame(3, $this->countRows('guestbook_entries'));

        $row = $this->connection->table('guestbook_entries')->where('name', 'Rina')->first();
        self::assertIsArray($row);
        self::assertSame('Halo dari tutorial Buku Tamu.', (string) $row['message']);

        // 3. Validasi server: nama terlalu pendek ditolak dengan 422.
        $invalid = $this->post($app, '/tamu', [
            '_token' => $token,
            'name' => 'R',
            'message' => 'Pesan yang cukup panjang.',
        ], $cookie);

        self::assertSame(422, $invalid->getStatusCode());
        self::assertStringContainsString('Nama minimal 2 karakter.', (string) $invalid->getBody());
        self::assertSame(3, $this->countRows('guestbook_entries'));

        // 4. Hapus entri lewat tombol Hapus (POST + CSRF).
        $deleted = $this->post($app, '/tamu/' . (int) $row['id'] . '/delete', [
            '_token' => $token,
        ], $cookie);

        self::assertSame(303, $deleted->getStatusCode());
        self::assertSame(2, $this->countRows('guestbook_entries'));

        // 5. ID non-angka ditolak oleh constraint route.
        self::assertSame(404, $this->get($app, '/tamu/abc/delete')->getStatusCode());

        $this->cleanDatabase(
            ['guestbook_entries', 'notifications', 'jobs', 'failed_jobs', 'api_tokens'],
            ['%guestbook_entries%', '%create_notifications_table%', '%create_jobs_table%', '%create_failed_jobs%', '%create_api_tokens_table%'],
        );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDataSiswaTutorialWorksEndToEnd(): void
    {
        $project = $this->createTutorialProject('datasiswa');

        $this->cleanDatabase(
            ['students', 'notifications', 'jobs', 'failed_jobs', 'api_tokens'],
            ['%create_students_table%', '%create_notifications_table%', '%create_jobs_table%', '%create_failed_jobs%', '%create_api_tokens_table%'],
        );

        // Schema persis seperti docs/learning/tutorials/data-siswa.md.
        TempProject::writeFile($project, 'database/schema/students.php', <<<'PHP'
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'nis' => ['type' => 'string', 'length' => 20, 'unique' => true],
        'name' => ['type' => 'string', 'length' => 120, 'index' => true],
        'gender' => ['type' => 'enum', 'values' => ['L', 'P'], 'default' => 'L'],
        'class_room' => ['type' => 'string', 'length' => 20, 'index' => true],
        'birth_date' => ['type' => 'date', 'nullable' => true],
        'phone' => ['type' => 'string', 'length' => 30, 'nullable' => true],
        'address' => ['type' => 'text', 'nullable' => true],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive', 'graduated'], 'default' => 'active'],
    ],
];
PHP);

        $this->runCommand(new BakeCommand(), ['type' => 'crud', 'name' => 'Student', '--api' => true], 'bake crud Student --api');
        self::assertFileExists($project . '/app/Controllers/StudentController.php');
        self::assertFileExists($project . '/app/Http/Api/V1/StudentController.php');

        $this->runCommand(new MigrateCommand(), [], 'migrate Data Siswa');
        self::assertTrue($this->schema->hasTable('students'));

        $app = (new Bootstrapper())->boot($project);

        // 1. Halaman daftar kosong + form tambah.
        $index = $this->get($app, '/students');
        self::assertSame(200, $index->getStatusCode(), (string) $index->getBody());

        $cookie = $this->sessionCookie($index);

        // Token CSRF ada di form tambah, sesuai alur tutorial (klik "Tambah").
        $createForm = $this->get($app, '/students/create', $cookie);
        self::assertSame(200, $createForm->getStatusCode(), (string) $createForm->getBody());
        $token = $this->csrfToken((string) $createForm->getBody());

        // 2. Tambah siswa lewat form web.
        $created = $this->post($app, '/students', [
            '_token' => $token,
            'nis' => '2026001',
            'name' => 'Budi Santoso',
            'gender' => 'L',
            'class_room' => 'X IPA 1',
            'birth_date' => '2010-05-01',
            'phone' => '081200000001',
            'address' => 'Jl. Melati No. 10',
            'status' => 'active',
        ], $cookie);

        self::assertSame(303, $created->getStatusCode(), (string) $created->getBody());
        self::assertSame(1, $this->countRows('students'));

        // 3. Pencarian di daftar web.
        $search = $this->get($app, '/students?q=Budi', $cookie);
        self::assertSame(200, $search->getStatusCode());
        self::assertStringContainsString('Budi Santoso', (string) $search->getBody());

        $row = $this->connection->table('students')->where('nis', '2026001')->first();
        self::assertIsArray($row);

        // 4. Ubah siswa tanpa mengubah NIS-nya sendiri (unique harus mengabaikan dirinya).
        $updated = $this->post($app, '/students/' . (int) $row['id'], [
            '_token' => $token,
            'nis' => '2026001',
            'name' => 'Budi Santoso Putra',
            'gender' => 'L',
            'class_room' => 'X IPA 1',
            'birth_date' => '2010-05-01',
            'phone' => '081200000001',
            'address' => 'Jl. Melati No. 10',
            'status' => 'active',
        ], $cookie);

        self::assertSame(303, $updated->getStatusCode(), (string) $updated->getBody());

        $renamed = $this->connection->table('students')->where('id', (int) $row['id'])->first();
        self::assertIsArray($renamed);
        self::assertSame('Budi Santoso Putra', (string) $renamed['name']);

        // 5. NIS ganda ditolak dengan 422, bukan 500.
        $duplicate = $this->post($app, '/students', [
            '_token' => $token,
            'nis' => '2026001',
            'name' => 'Siswa Lain',
            'gender' => 'P',
            'class_room' => 'X IPA 2',
        ], $cookie);

        self::assertSame(422, $duplicate->getStatusCode(), (string) $duplicate->getBody());
        self::assertSame(1, $this->countRows('students'));

        // 6. API daftar mengembalikan envelope + pagination.
        $list = $this->get($app, '/api/v1/students');
        self::assertSame(200, $list->getStatusCode(), (string) $list->getBody());

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $list->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('data', $payload);
        self::assertArrayHasKey('meta', $payload);
        self::assertStringContainsString('Budi Santoso', (string) $list->getBody());

        // 7. API detail yang tidak ada memakai envelope error 404.
        $missing = $this->get($app, '/api/v1/students/999999');
        self::assertSame(404, $missing->getStatusCode(), (string) $missing->getBody());
        self::assertStringContainsString('"error"', (string) $missing->getBody());

        // 8. API menolak body tidak valid dengan 422.
        $apiInvalid = $this->json($app, 'POST', '/api/v1/students', ['name' => '']);
        self::assertSame(422, $apiInvalid->getStatusCode(), (string) $apiInvalid->getBody());

        $this->cleanDatabase(
            ['students', 'notifications', 'jobs', 'failed_jobs', 'api_tokens'],
            ['%create_students_table%', '%create_notifications_table%', '%create_jobs_table%', '%create_failed_jobs%', '%create_api_tokens_table%'],
        );
    }

    private function createTutorialProject(string $name): string
    {
        $tester = new CommandTester(new NewCommand());

        $exitCode = $tester->execute([
            'name' => $name,
            '--path' => $this->workspace,
            '--no-install' => true,
        ]);

        self::assertSame(0, $exitCode, $tester->getDisplay());

        $project = $this->workspace . '/' . $name;
        self::assertFileExists($project . '/.env');

        $this->writeAutoloadShim($project);
        $this->configureProjectDatabase($project);

        chdir($project);

        return $project;
    }

    /**
     * `smile new --no-install` is documented, but the generated project still needs an
     * autoloader. In the test we point at the monorepo vendor and map the application
     * namespaces, exactly like the other project-level integration tests.
     */
    private function writeAutoloadShim(string $project): void
    {
        $root = dirname(__DIR__, 2);

        TempProject::writeFile($project, 'vendor/autoload.php', <<<PHP
<?php

require '{$root}/vendor/autoload.php';

spl_autoload_register(static function (string \$class): void {
    \$map = [
        'App\\\\' => __DIR__ . '/../app/',
        'Database\\\\Factories\\\\' => __DIR__ . '/../database/factories/',
        'Database\\\\Seeders\\\\' => __DIR__ . '/../database/seeders/',
    ];

    foreach (\$map as \$prefix => \$directory) {
        if (!str_starts_with(\$class, \$prefix)) {
            continue;
        }

        \$file = \$directory . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';

        if (is_file(\$file)) {
            require \$file;
        }
    }
});
PHP);
    }

    private function configureProjectDatabase(string $project): void
    {
        $envPath = $project . '/.env';
        $env = (string) file_get_contents($envPath);

        $lines = array_filter(
            explode("\n", $env),
            static fn (string $line): bool => !str_starts_with($line, 'DB_'),
        );

        $config = self::databaseConfig();

        $lines[] = 'DB_CONNECTION=mysql';
        $lines[] = 'DB_HOST=' . $config['host'];
        $lines[] = 'DB_PORT=' . $config['port'];
        $lines[] = 'DB_DATABASE=' . $config['database'];
        $lines[] = 'DB_USERNAME=' . $config['username'];
        $lines[] = 'DB_PASSWORD=' . $config['password'];

        $env = implode("\n", $lines);
        $env = (string) preg_replace('/^APP_URL=.*$/m', 'APP_URL=http://127.0.0.1:8000', $env);
        $env = (string) preg_replace('/^SESSION_DRIVER=.*$/m', 'SESSION_DRIVER=file', $env);

        file_put_contents($envPath, rtrim($env, "\n") . "\n");
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function runCommand(Command $command, array $arguments, string $label): string
    {
        $tester = new CommandTester($command);
        $exitCode = $tester->execute($arguments);

        self::assertSame(0, $exitCode, $label . " gagal:\n" . $tester->getDisplay());

        return $tester->getDisplay();
    }

    private function kernel(Application $app): Kernel
    {
        return $app->container()->get(Kernel::class);
    }

    private function get(Application $app, string $uri, ?string $cookie = null): ResponseInterface
    {
        $request = new ServerRequest('GET', $uri);

        if ($cookie !== null) {
            $request = $request->withCookieParams(['smile_session' => $cookie]);
        }

        return $this->kernel($app)->handle($request);
    }

    /**
     * @param array<string, string> $body
     */
    private function post(Application $app, string $uri, array $body, ?string $cookie = null): ResponseInterface
    {
        $request = (new ServerRequest('POST', $uri))->withParsedBody($body);

        if ($cookie !== null) {
            $request = $request->withCookieParams(['smile_session' => $cookie]);
        }

        return $this->kernel($app)->handle($request);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function json(Application $app, string $method, string $uri, array $payload): ResponseInterface
    {
        $request = (new ServerRequest($method, $uri, ['Content-Type' => 'application/json']))
            ->withParsedBody([])
            ->withBody(Utils::streamFor((string) json_encode($payload, JSON_THROW_ON_ERROR)));

        return $this->kernel($app)->handle($request);
    }

    private function csrfToken(string $html): string
    {
        if (preg_match('/name="_token" value="([^"]+)"/', $html, $matches) !== 1) {
            self::fail('Form tidak memuat token CSRF; tutorial tidak dapat dilanjutkan.');
        }

        return $matches[1];
    }

    private function sessionCookie(ResponseInterface $response): string
    {
        if (preg_match('/smile_session=([a-f0-9]{40})/', $response->getHeaderLine('Set-Cookie'), $matches) !== 1) {
            self::fail('Respons tidak mengirim cookie session; tutorial tidak dapat dilanjutkan.');
        }

        return $matches[1];
    }

    private function countRows(string $table): int
    {
        return $this->connection->table($table)->count();
    }

    /**
     * @param list<string> $tables
     * @param list<string> $migrationPatterns
     */
    private function cleanDatabase(array $tables, array $migrationPatterns): void
    {
        foreach ($tables as $table) {
            $this->schema->dropIfExists($table);
        }

        if (!$this->schema->hasTable(Migrator::REPOSITORY)) {
            return;
        }

        foreach ($migrationPatterns as $pattern) {
            $this->connection->table(Migrator::REPOSITORY)
                ->where('migration', 'like', $pattern)
                ->delete();
        }
    }

    private function backupEnvironment(): void
    {
        foreach ($this->environmentKeys() as $key) {
            $this->envBackup[$key] = [
                array_key_exists($key, $_ENV) ? (string) $_ENV[$key] : null,
                array_key_exists($key, $_SERVER) ? (string) $_SERVER[$key] : null,
            ];
        }
    }

    private function applyDatabaseEnvironment(): void
    {
        $config = self::databaseConfig();

        $values = [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $config['host'],
            'DB_PORT' => (string) $config['port'],
            'DB_DATABASE' => (string) $config['database'],
            'DB_USERNAME' => (string) $config['username'],
            'DB_PASSWORD' => (string) $config['password'],
            'APP_ENV' => 'local',
            'APP_DEBUG' => 'true',
            'APP_URL' => 'http://127.0.0.1:8000',
            'SESSION_DRIVER' => 'file',
        ];

        foreach ($values as $key => $value) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    private function restoreEnvironment(): void
    {
        foreach ($this->envBackup as $key => [$env, $server]) {
            if ($env === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $env;
            }

            if ($server === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $server;
            }
        }

        $this->envBackup = [];
    }

    /**
     * @return list<string>
     */
    private function environmentKeys(): array
    {
        return [
            'DB_CONNECTION',
            'DB_HOST',
            'DB_PORT',
            'DB_DATABASE',
            'DB_USERNAME',
            'DB_PASSWORD',
            'APP_ENV',
            'APP_DEBUG',
            'APP_URL',
            'SESSION_DRIVER',
        ];
    }
}
