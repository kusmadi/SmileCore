<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\ApiDocsCommand;
use SmileCore\Cli\Command\BakeCommand;
use SmileCore\Cli\Support\ExitCode;
use SmileCore\Foundation\Version;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Menutup gap audit ADR-0016: command `api:docs` dan alur
 * `bake crud --api` → `api:docs --check` diuji end-to-end tanpa shell.
 */
final class ApiDocsCommandTest extends TestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        $this->writeProjectFiles();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
    }

    public function testWritesOpenApiFromRegisteredRoutesAndChecksIt(): void
    {
        $tester = new CommandTester(new ApiDocsCommand());
        $exitCode = $tester->execute(['--output' => 'docs/openapi.json']);

        self::assertSame(ExitCode::SUCCESS, $exitCode, $tester->getDisplay());

        $path = $this->project . '/docs/openapi.json';
        self::assertFileExists($path);

        $document = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($document);
        self::assertSame('3.1.0', $document['openapi'] ?? null);
        self::assertSame(Version::CURRENT, $document['info']['version'] ?? null);
        self::assertArrayHasKey('/api/v1/health', $document['paths'] ?? []);
        self::assertSame('health', $document['paths']['/api/v1/health']['get']['operationId'] ?? null);

        $check = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::SUCCESS, $check->execute(['--output' => 'docs/openapi.json', '--check' => true]));
        self::assertStringContainsString('sudah sinkron', $check->getDisplay());

        file_put_contents($path, (string) file_get_contents($path) . "\n");

        $stale = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::FAILURE, $stale->execute(['--output' => 'docs/openapi.json', '--check' => true]));
        self::assertStringContainsString('tidak sinkron', $stale->getDisplay());

        unlink($path);

        $missing = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::FAILURE, $missing->execute(['--output' => 'docs/openapi.json', '--check' => true]));
    }

    public function testPrintsJsonToStdoutWithoutOutputOption(): void
    {
        $tester = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::SUCCESS, $tester->execute([]));

        $document = json_decode($tester->getDisplay(), true);
        self::assertIsArray($document, $tester->getDisplay());
        self::assertArrayHasKey('/api/v1/health', $document['paths'] ?? []);
    }

    public function testRejectsUnknownVersionTraversalAndMissingProject(): void
    {
        $unknown = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::CONFIG, $unknown->execute(['--api-version' => 'v9']));
        self::assertStringContainsString('tidak terdefinisi', $unknown->getDisplay());

        $traversal = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::USAGE, $traversal->execute(['--output' => '../openapi.json']));
        self::assertStringContainsString('path file di dalam proyek', $traversal->getDisplay());

        $outside = sys_get_temp_dir() . '/smilecore-api-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0775, true);

        try {
            chdir($outside);

            $noProject = new CommandTester(new ApiDocsCommand());
            self::assertSame(ExitCode::CONFIG, $noProject->execute([]));
            self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $noProject->getDisplay());
        } finally {
            chdir($this->project);
            TempProject::remove($outside);
        }
    }

    public function testBakeCrudApiRouteAppearsInOpenApiAndCheckPasses(): void
    {
        $bake = new CommandTester(new BakeCommand());
        self::assertSame(ExitCode::SUCCESS, $bake->execute(['type' => 'crud', 'name' => 'Student', '--api' => true]), $bake->getDisplay());

        $write = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::SUCCESS, $write->execute(['--output' => 'docs/openapi.json']), $write->getDisplay());

        $document = json_decode((string) file_get_contents($this->project . '/docs/openapi.json'), true);
        self::assertIsArray($document);
        self::assertArrayHasKey('/api/v1/students', $document['paths'] ?? [], 'Route hasil bake crud --api harus muncul di OpenAPI.');
        self::assertArrayHasKey('/api/v1/students/{id}', $document['paths'] ?? []);

        $check = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::SUCCESS, $check->execute(['--output' => 'docs/openapi.json', '--check' => true]), $check->getDisplay());

        // Menambah route baru tanpa memperbarui dokumen harus menggagalkan --check.
        $another = new CommandTester(new BakeCommand());
        self::assertSame(ExitCode::SUCCESS, $another->execute(['type' => 'crud', 'name' => 'Teacher', '--api' => true]), $another->getDisplay());

        $stale = new CommandTester(new ApiDocsCommand());
        self::assertSame(ExitCode::FAILURE, $stale->execute(['--output' => 'docs/openapi.json', '--check' => true]));
    }

    private function writeProjectFiles(): void
    {
        $root = dirname(__DIR__, 2);

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/api-docs-test\"\n}\n");

        TempProject::writeFile($this->project, 'vendor/autoload.php', <<<PHP
<?php
require '{$root}/vendor/autoload.php';

spl_autoload_register(static function (string \$class): void {
    \$map = [
        'App\\\\\\\\' => __DIR__ . '/../app/',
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

use SmileCore\Api\ApiServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;

$app = new Application(dirname(__DIR__));
$app->register(new HttpServiceProvider($app));
$app->register(new ApiServiceProvider($app));

return $app;
PHP);

        TempProject::writeConfig($this->project, 'api', [
            'default_version' => 'v1',
            'versions' => [
                'v1' => [
                    'routes' => ['routes/api.php'],
                    'deprecated' => false,
                ],
            ],
            'middleware' => [],
            'openapi' => [
                'title' => 'Test API',
                'version' => Version::CURRENT,
                'description' => 'Fixture api:docs',
                'servers' => [['url' => 'http://localhost']],
                'security' => [],
                'schemas' => [],
                'operations' => [],
            ],
        ]);
        TempProject::writeConfig($this->project, 'http', [
            'middleware' => [],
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

        TempProject::writeFile($this->project, 'routes/web.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Routing\Router;

return function (Router $router): void {
};
PHP);

        TempProject::writeFile($this->project, 'routes/api.php', <<<'PHP'
<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use SmileCore\Api\ApiResponse;
use SmileCore\Routing\Router;

return function (Router $router): void {
    $router->get('/health', static function (): ResponseInterface {
        return ApiResponse::data(['status' => 'ok']);
    })->name('health');
};
PHP);

        TempProject::writeFile($this->project, 'database/schema/students.php', <<<'PHP'
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'timestamps' => true,
    'fields' => [
        'name' => ['type' => 'string', 'length' => 150, 'required' => true],
        'nis' => ['type' => 'string', 'length' => 20, 'unique' => true],
    ],
];
PHP);
    }
}
