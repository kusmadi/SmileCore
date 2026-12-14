<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Cli\Command\BakeCommand;
use SmileCore\Database\Migration\Migrator;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Foundation\Application;
use SmileCore\Foundation\Version;
use SmileCore\Http\Kernel;
use SmileCore\Smile\FieldSet;
use SmileCore\Smile\Introspector;
use SmileCore\Smile\SchemaFile;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;
use Throwable;

/**
 * Acceptance gate from SmileCore.md PHASE 4 / blueprint §8.6:
 * generate → lint → migrate → run the generated CRUD and API.
 */
final class BakeCrudTest extends DatabaseTestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = TempProject::create();
        $this->writeProjectFiles();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        $this->dropGeneratedTables();
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        $this->dropGeneratedTables();
        TempProject::remove($this->project);

        parent::tearDown();
    }

    public function testBakeCrudGeneratesLintableCodeThatMigratesAndServesCrudAndApi(): void
    {
        $tester = new CommandTester(new BakeCommand());

        $exitCode = $tester->execute(['type' => 'crud', 'name' => 'Student', '--api' => true]);

        self::assertSame(0, $exitCode, $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Models/Student.php');
        self::assertFileExists($this->project . '/app/Services/StudentService.php');
        self::assertFileExists($this->project . '/app/Controllers/StudentController.php');
        self::assertFileExists($this->project . '/app/Http/Api/V1/StudentController.php');
        self::assertFileExists($this->project . '/resources/views/students/index.php');
        self::assertFileExists($this->project . '/resources/views/students/_form.php');
        self::assertFileExists($this->project . '/docs/openapi/students.json');
        $openapi = json_decode((string) file_get_contents($this->project . '/docs/openapi/students.json'), true);
        self::assertIsArray($openapi);
        self::assertSame(Version::CURRENT, $openapi['info']['version'] ?? null, 'OpenAPI hasil Bake harus memakai versi framework.');
        self::assertFileExists($this->project . '/resources/views/layouts/app.php');
        self::assertNotEmpty(glob($this->project . '/database/migrations/*_create_students_table.php') ?: []);

        $this->assertLintable($this->generatedPhpFiles());

        $app = $this->boot();
        $applied = $app->container()->get(Migrator::class)->run();
        self::assertNotEmpty($applied, 'Migration hasil generate harus dapat dijalankan.');
        self::assertTrue($this->schema->hasTable('students'));

        $response = $this->get($app, '/students');
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertStringContainsString('Tambah Student', (string) $response->getBody());

        $create = $this->get($app, '/students/create');
        self::assertSame(200, $create->getStatusCode());
        self::assertStringContainsString('name="_token"', (string) $create->getBody());

        $created = $this->post($app, '/students', [
            'name' => 'Budi',
            'nis' => 'A001',
            'status' => 'active',
            'birth_date' => '2010-05-01',
            'score' => '88.50',
            'meta' => '{"kelas":"A"}',
        ]);

        self::assertSame(303, $created->getStatusCode());
        self::assertSame(1, $this->connection->table('students')->count());

        $storedMeta = $this->connection->table('students')->where('id', 1)->value('meta');
        self::assertSame(['kelas' => 'A'], json_decode((string) $storedMeta, true));

        // JSON di form web datang sebagai teks; service memvalidasi sebelum menyimpan.
        $invalidJson = $this->post($app, '/students', [
            'name' => 'Rusak',
            'nis' => 'A009',
            'meta' => 'bukan json',
        ]);
        self::assertSame(422, $invalidJson->getStatusCode());
        self::assertStringContainsString('JSON yang valid', (string) $invalidJson->getBody());
        self::assertSame(1, $this->connection->table('students')->count());

        self::assertStringContainsString('Budi', (string) $this->get($app, '/students')->getBody());
        self::assertStringContainsString('Detail Student', (string) $this->get($app, '/students/1')->getBody());
        self::assertStringContainsString('Ubah Student', (string) $this->get($app, '/students/1/edit')->getBody());

        $invalid = $this->post($app, '/students', ['name' => '', 'status' => 'bukan-pilihan']);
        self::assertSame(422, $invalid->getStatusCode());
        self::assertStringContainsString('wajib diisi', (string) $invalid->getBody());

        self::assertSame(303, $this->post($app, '/students/1', [
            'name' => 'Budi Santoso',
            'nis' => 'A001',
            'status' => 'inactive',
            'birth_date' => '2010-05-01',
            'score' => '90.25',
        ])->getStatusCode());
        self::assertSame('Budi Santoso', $this->connection->table('students')->where('id', 1)->value('name'));

        foreach (range(2, 21) as $index) {
            $this->connection->table('students')->insert([
                'name' => 'Siswa ' . $index,
                'nis' => 'N' . $index,
                'status' => 'active',
                'created_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $filtered = $this->getQuery($app, '/students', ['q' => 'Budi', 'status' => 'inactive']);
        self::assertSame(200, $filtered->getStatusCode());
        self::assertStringContainsString('Budi Santoso', (string) $filtered->getBody());

        $secondPage = $this->getQuery($app, '/students', ['page' => '2']);
        self::assertSame(200, $secondPage->getStatusCode());
        self::assertStringContainsString('Halaman 2 dari', (string) $secondPage->getBody());

        $api = $this->getQuery($app, '/api/v1/students', ['q' => 'Budi']);
        self::assertSame(200, $api->getStatusCode());
        $payload = json_decode((string) $api->getBody(), true);
        self::assertIsArray($payload);
        self::assertSame('Budi Santoso', $payload['data'][0]['name']);
        self::assertSame(1, $payload['meta']['total']);

        $apiCreated = $this->json($app, 'POST', '/api/v1/students', [
            'name' => 'Citra',
            'nis' => 'A002',
            'status' => 'active',
            'meta' => ['kelas' => 'B', 'poin' => 3],
        ]);
        self::assertSame(201, $apiCreated->getStatusCode(), (string) $apiCreated->getBody());
        $apiPayload = json_decode((string) $apiCreated->getBody(), true);
        self::assertSame(['kelas' => 'B', 'poin' => 3], $apiPayload['data']['meta']);
        self::assertStringContainsString("'api/*'", (string) file_get_contents($this->project . '/config/security.php'));

        $apiRejected = $this->json($app, 'POST', '/api/v1/students', ['name' => '']);
        self::assertSame(422, $apiRejected->getStatusCode());

        $apiId = (int) json_decode((string) $apiCreated->getBody(), true)['data']['id'];
        self::assertSame(204, $this->delete($app, '/api/v1/students/' . $apiId)->getStatusCode());
        self::assertSame(404, $this->get($app, '/api/v1/students/' . $apiId)->getStatusCode());

        self::assertSame(303, $this->post($app, '/students/1/delete', [])->getStatusCode());
        self::assertSame(0, $this->connection->table('students')->where('id', 1)->count());
    }

    public function testBakeRefusesToOverwriteDeveloperChangesAndDryRunWritesNothing(): void
    {
        $dryRun = new CommandTester(new BakeCommand());
        self::assertSame(0, $dryRun->execute(['type' => 'crud', 'name' => 'Teacher', '--dry-run' => true]));
        self::assertStringContainsString('Rencana', $dryRun->getDisplay());
        self::assertFileDoesNotExist($this->project . '/app/Models/Teacher.php');

        $tester = new CommandTester(new BakeCommand());
        self::assertSame(0, $tester->execute(['type' => 'crud', 'name' => 'Student']));

        $controller = $this->project . '/app/Controllers/StudentController.php';
        file_put_contents($controller, (string) file_get_contents($controller) . "\n// diubah developer\n");

        $conflict = new CommandTester(new BakeCommand());
        self::assertSame(7, $conflict->execute(['type' => 'crud', 'name' => 'Student']));
        self::assertStringContainsString('Konflik', $conflict->getDisplay());
        self::assertStringContainsString('diubah developer', (string) file_get_contents($controller));

        $forced = new CommandTester(new BakeCommand());
        self::assertSame(0, $forced->execute(['type' => 'crud', 'name' => 'Student', '--force' => true]));
        self::assertNotEmpty(glob($controller . '.bak.*') ?: []);
        self::assertStringNotContainsString('diubah developer', (string) file_get_contents($controller));

        $relation = new CommandTester(new BakeCommand());
        self::assertSame(0, $relation->execute([
            'type' => 'relation',
            'name' => 'Student',
            'related' => 'belongsTo',
            'relatedName' => 'ClassRoom',
        ]), $relation->getDisplay());

        $model = (string) file_get_contents($this->project . '/app/Models/Student.php');
        self::assertStringContainsString('public function classRoom()', $model);
        self::assertStringContainsString('belongsTo(\\App\\Models\\ClassRoom::class)', $model);

        $this->assertLintable(['app/Models/Student.php']);

        $again = new CommandTester(new BakeCommand());
        self::assertSame(0, $again->execute([
            'type' => 'relation',
            'name' => 'Student',
            'related' => 'hasMany',
            'relatedName' => 'Attendance',
        ]));
        self::assertStringContainsString('public function attendance()', (string) file_get_contents($this->project . '/app/Models/Student.php'));

        $outside = sys_get_temp_dir() . '/smilecore-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0775, true);

        try {
            chdir($outside);
            $noProject = new CommandTester(new BakeCommand());
            self::assertSame(3, $noProject->execute(['type' => 'crud', 'name' => 'Student']));
        } finally {
            chdir($this->project);
            TempProject::remove($outside);
        }

        $invalidType = new CommandTester(new BakeCommand());
        self::assertSame(2, $invalidType->execute(['type' => 'delete-everything', 'name' => 'Student']));

        $noType = new CommandTester(new BakeCommand());
        self::assertSame(2, $noType->execute([], ['interactive' => false]));
    }

    public function testBakeScaffoldIntrospectsAnExistingTableAndRunsIt(): void
    {
        $this->schema->dropIfExists('bake_products');
        $this->schema->create('bake_products', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->index();
            $table->decimal('price', 8, 2)->default(0);
            $table->boolean('active')->default(1);
            $table->enum('status', ['draft', 'live'])->default('draft');
            $table->json('meta')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->timestamps();
        });

        $tester = new CommandTester(new BakeCommand());
        $exitCode = $tester->execute(['type' => 'scaffold', 'name' => 'bake_products', '--api' => true]);

        self::assertSame(0, $exitCode, $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Models/BakeProduct.php');
        self::assertSame([], glob($this->project . '/database/migrations/*bake_products*') ?: []);

        $model = (string) file_get_contents($this->project . '/app/Models/BakeProduct.php');
        self::assertStringContainsString("'price'", $model);
        self::assertStringContainsString("'status'", $model);
        self::assertStringContainsString("'category_id'", $model);
        self::assertStringContainsString("'meta' => 'array'", $model);

        $schema = (new SchemaFile($this->project))->load('bake_products');
        self::assertInstanceOf(FieldSet::class, $schema);
        self::assertSame(['name', 'price', 'active', 'status', 'meta', 'category_id'], $schema->fillable());

        $this->assertLintable($this->generatedPhpFiles());

        self::assertStringContainsString("'routes/api.php'", (string) file_get_contents($this->project . '/config/http.php'));

        $app = $this->boot();
        self::assertSame(200, $this->get($app, '/bake-products')->getStatusCode());

        $created = $this->post($app, '/bake-products', ['name' => 'Produk A']);
        self::assertSame(303, $created->getStatusCode(), (string) $created->getBody());

        $row = $this->connection->table('bake_products')->where('name', 'Produk A')->first();
        self::assertIsArray($row);
        self::assertSame('0.00', (string) $row['price']);
        self::assertSame('draft', (string) $row['status']);

        $api = $this->get($app, '/api/v1/bake-products');
        self::assertSame(200, $api->getStatusCode());
        self::assertStringContainsString('Produk A', (string) $api->getBody());

        $fromDatabase = new CommandTester(new BakeCommand());
        self::assertSame(0, $fromDatabase->execute([
            'type' => 'model',
            'name' => 'BakeProduct',
            '--from-db' => true,
            '--table' => 'bake_products',
            '--dry-run' => true,
        ]), $fromDatabase->getDisplay());
        self::assertStringContainsString('app/Models/BakeProduct.php', $fromDatabase->getDisplay());
    }

    public function testBakeWritesForeignKeyAndOnDeleteCascadeActuallyDeletesChildren(): void
    {
        // Bake tidak mengurutkan migration, jadi tabel induk harus dibuat lebih dulu.
        $this->schema->create('class_rooms', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
        });

        TempProject::writeFile($this->project, 'database/schema/students.php', <<<'PHP'
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'timestamps' => true,
    'fields' => [
        'name' => ['type' => 'string', 'length' => 150, 'required' => true],
        'class_room_id' => [
            'type' => 'foreignId',
            'nullable' => true,
            'references' => 'class_rooms.id',
            'onDelete' => 'cascade',
        ],
    ],
];
PHP);

        $tester = new CommandTester(new BakeCommand());
        self::assertSame(0, $tester->execute(['type' => 'crud', 'name' => 'Student']), $tester->getDisplay());

        $migrations = glob($this->project . '/database/migrations/*_create_students_table.php') ?: [];
        self::assertCount(1, $migrations);

        $migration = (string) file_get_contents($migrations[0]);
        self::assertStringContainsString(
            "\$table->foreign('class_room_id')->references('id')->on('class_rooms')->onDelete('cascade');",
            $migration,
        );

        $this->assertLintable($this->generatedPhpFiles());

        $app = $this->boot();
        $app->container()->get(Migrator::class)->run();
        self::assertTrue($this->schema->hasTable('students'));

        $roomId = $this->connection->table('class_rooms')->insertGetId(['name' => 'Kelas A']);
        $this->connection->table('students')->insert(['name' => 'Budi', 'class_room_id' => $roomId]);
        self::assertSame(1, $this->connection->table('students')->where('class_room_id', $roomId)->count());

        $this->connection->table('class_rooms')->where('id', $roomId)->delete();

        self::assertSame(
            0,
            $this->connection->table('students')->where('class_room_id', $roomId)->count(),
            'ON DELETE CASCADE harus menghapus baris anak saat induknya dihapus.',
        );

        // Introspeksi membaca kembali foreign key beserta aksi delete-nya.
        $introspected = (new Introspector($this->connection))->table('students');
        $foreignKey = array_values(array_filter(
            $introspected->fields,
            static fn ($field): bool => $field->name === 'class_room_id',
        ))[0] ?? null;

        self::assertNotNull($foreignKey);
        self::assertSame('class_rooms.id', $foreignKey->references);
        self::assertSame('cascade', $foreignKey->onDelete);
    }

    public function testBakeScaffoldMapsJsonColumnToArrayCast(): void
    {
        $this->schema->dropIfExists('bake_events');
        $this->schema->create('bake_events', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        $tester = new CommandTester(new BakeCommand());
        $exitCode = $tester->execute(['type' => 'scaffold', 'name' => 'bake_events']);

        self::assertSame(0, $exitCode, $tester->getDisplay());

        $model = (string) file_get_contents($this->project . '/app/Models/BakeEvent.php');
        self::assertStringContainsString("'payload' => 'array'", $model);
        self::assertStringContainsString("'name'", $model);
    }

    /**
     * Writes the minimum application the generated code needs. Database credentials come from
     * the same SMILE_TEST_DB_* variables as every other database test.
     */
    private function writeProjectFiles(): void
    {
        $root = dirname(__DIR__, 2);

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/bake-test\"\n}\n");

        TempProject::writeFile($this->project, 'vendor/autoload.php', <<<PHP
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

        TempProject::writeFile($this->project, 'bootstrap/app.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;

$app = new Application(dirname(__DIR__));
$app->register(new DatabaseServiceProvider($app));
$app->register(new HttpServiceProvider($app));

return $app;
PHP);

        TempProject::writeConfig($this->project, 'database', [
            'default' => 'mysql',
            'connections' => ['mysql' => self::databaseConfig()],
        ]);
        TempProject::writeConfig($this->project, 'http', [
            'middleware' => [
                \SmileCore\Http\Middleware\StartSession::class,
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
            'cookie' => 'smile_session',
            'path' => '/',
            'lifetime' => 7200,
            'same_site' => 'Lax',
            'http_only' => true,
            'secure' => false,
        ]);

        $routes = <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Routing\Router;

return function (Router $router): void {
};
PHP;

        TempProject::writeFile($this->project, 'routes/web.php', $routes);
        TempProject::writeFile($this->project, 'routes/api.php', $routes);

        TempProject::writeFile($this->project, 'database/schema/students.php', <<<'PHP'
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'timestamps' => true,
    'fields' => [
        'name' => ['type' => 'string', 'length' => 150, 'required' => true, 'index' => true],
        'nis' => ['type' => 'string', 'length' => 20, 'unique' => true],
        'class_room_id' => ['type' => 'foreignId', 'nullable' => true],
        'meta' => ['type' => 'json', 'nullable' => true],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive'], 'default' => 'active'],
        'birth_date' => ['type' => 'date', 'nullable' => true],
        'score' => ['type' => 'decimal', 'length' => 5, 'scale' => 2, 'nullable' => true],
    ],
];
PHP);
    }

    private function boot(): Application
    {
        require_once $this->project . '/vendor/autoload.php';

        $app = new Application($this->project);
        $app->register(new \SmileCore\Database\DatabaseServiceProvider($app));
        $app->register(new \SmileCore\Http\HttpServiceProvider($app));

        return $app->boot();
    }

    /**
     * @param list<string> $paths
     */
    private function assertLintable(array $paths): void
    {
        foreach ($paths as $relative) {
            $output = [];
            $exitCode = 0;

            exec(
                escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($this->project . '/' . $relative) . ' 2>&1',
                $output,
                $exitCode,
            );

            self::assertSame(0, $exitCode, $relative . ': ' . implode("\n", $output));
        }
    }

    /**
     * @return list<string>
     */
    private function generatedPhpFiles(): array
    {
        $files = [
            'app/Models/Student.php',
            'app/Models/BakeProduct.php',
            'app/Services/StudentService.php',
            'app/Controllers/StudentController.php',
            'app/Http/Api/V1/StudentController.php',
            'app/Http/Api/V1/StudentResource.php',
            'app/Exceptions/ValidationException.php',
            'resources/views/students/index.php',
            'resources/views/students/show.php',
            'resources/views/students/create.php',
            'resources/views/students/edit.php',
            'resources/views/students/_form.php',
            'resources/views/layouts/app.php',
            'routes/web.php',
            'routes/api.php',
            'config/http.php',
        ];

        foreach (glob($this->project . '/database/migrations/*.php') ?: [] as $migration) {
            $files[] = 'database/migrations/' . basename($migration);
        }

        return array_values(array_filter(
            $files,
            fn (string $file): bool => is_file($this->project . '/' . $file),
        ));
    }

    private function get(Application $app, string $uri): ResponseInterface
    {
        return $this->kernel($app)->handle(new ServerRequest('GET', $uri));
    }

    /**
     * @param array<string, string> $query
     */
    private function getQuery(Application $app, string $uri, array $query): ResponseInterface
    {
        return $this->kernel($app)->handle((new ServerRequest('GET', $uri))->withQueryParams($query));
    }

    /**
     * @param array<string, mixed> $body
     */
    private function post(Application $app, string $uri, array $body): ResponseInterface
    {
        $request = (new ServerRequest('POST', $uri))->withParsedBody($body);

        return $this->kernel($app)->handle($request);
    }

    private function delete(Application $app, string $uri): ResponseInterface
    {
        return $this->kernel($app)->handle(new ServerRequest('DELETE', $uri));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function json(Application $app, string $method, string $uri, array $payload): ResponseInterface
    {
        $request = (new ServerRequest($method, $uri, ['Content-Type' => 'application/json']))
            ->withParsedBody([]) // meniru $_POST kosong pada request JSON nyata
            ->withBody(Utils::streamFor((string) json_encode($payload, JSON_THROW_ON_ERROR)));

        return $this->kernel($app)->handle($request);
    }

    private function kernel(Application $app): Kernel
    {
        return $app->container()->get(Kernel::class);
    }

    private function dropGeneratedTables(): void
    {
        try {
            $this->schema->dropIfExists('students');
            $this->schema->dropIfExists('class_rooms');
            $this->schema->dropIfExists('bake_products');
            $this->schema->dropIfExists('bake_events');

            if ($this->schema->hasTable(Migrator::REPOSITORY)) {
                $this->connection->table(Migrator::REPOSITORY)
                    ->where('migration', 'like', '%create_students_table')
                    ->delete();
            }
        } catch (Throwable) {
            // The database is optional for a few assertions; setUp() already skips when absent.
        }
    }
}
