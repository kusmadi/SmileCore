<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\UploadedFile;
use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\BakeCommand;
use SmileCore\Cli\Command\MakeAdminCommand;
use SmileCore\Cli\Command\MakeDashboardCommand;
use SmileCore\Smile\FieldSet;
use SmileCore\Smile\GenerationPlan;
use SmileCore\Storage\StorageManager;
use SmileCore\Storage\Upload;
use SmileCore\Tests\Support\TempProject;
use SmileCore\UiGenerator\UiGenerator;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Acceptance gate from SmileCore.md PHASE 8:
 * "Developer dapat membuat admin interface melalui CLI."
 *
 * Verifies the generated admin shell, dashboard, CRUD pages and admin API routes
 * without Node: the plans are inspected as text, PHP output is linted, and the
 * Svelte compile is covered by the manual build documented in docs/ui-generator.md.
 */
final class UiGeneratorTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/ui-test\"\n}\n");
        TempProject::writeFile($this->project, 'config/http.php', "<?php\n\nreturn [\n    'routes' => [\n        'routes/web.php',\n    ],\n];\n");

        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
    }

    public function testMakeAdminRequiresAuthAndGeneratesAnAdminPanel(): void
    {
        $command = new CommandTester(new MakeAdminCommand());
        $exitCode = $command->execute(['--title' => 'Admin Sekolah', '--theme' => 'aurora-dark']);

        self::assertSame(8, $exitCode, $command->getDisplay());
        self::assertStringContainsString('php smile auth:install', $command->getDisplay());
        self::assertDirectoryDoesNotExist($this->project . '/resources/js/admin');

        $this->installAuth();

        $exitCode = $command->execute(['--title' => 'Admin Sekolah', '--theme' => 'aurora-dark']);

        self::assertSame(0, $exitCode, $command->getDisplay());

        foreach ([
            'resources/js/admin/package.json',
            'resources/js/admin/vite.config.ts',
            'resources/js/admin/tsconfig.json',
            'resources/js/admin/index.html',
            'resources/js/admin/src/main.ts',
            'resources/js/admin/src/bootstrap.ts',
            'resources/js/admin/src/api.ts',
            'resources/js/admin/src/navigation.ts',
            'resources/js/admin/src/routing.ts',
            'resources/js/admin/src/App.svelte',
            'resources/js/admin/src/pages/Dashboard.svelte',
            'resources/js/admin/src/pages/Profile.svelte',
            'resources/js/admin/src/pages/Settings.svelte',
            'resources/js/admin/src/pages/Notifications.svelte',
            'resources/js/admin/src/pages/NotFound.svelte',
            'app/Controllers/AdminController.php',
            'app/Http/Api/V1/DashboardController.php',
            'resources/views/admin.php',
            'routes/admin.php',
            'config/dashboard.php',
        ] as $path) {
            self::assertFileExists($this->project . '/' . $path, $path);
        }

        $app = (string) file_get_contents($this->project . '/resources/js/admin/src/App.svelte');
        self::assertStringContainsString('AppShell', $app);
        self::assertStringContainsString("import { matchRoute } from './routing';", $app);
        self::assertStringNotContainsString('@bake:', $app);

        $package = (string) file_get_contents($this->project . '/resources/js/admin/package.json');
        self::assertStringContainsString('file:../../../vendor/smilecore/theme-aurora', $package);
        self::assertStringNotContainsString('tailwind', strtolower($package));

        $config = (string) file_get_contents($this->project . '/config/dashboard.php');
        self::assertStringContainsString("'title' => 'Dasbor'", $config);
        self::assertStringContainsString("'metrics' =>", $config);

        $http = (string) file_get_contents($this->project . '/config/http.php');
        self::assertStringContainsString('routes/admin.php', $http);

        $this->assertNoPlaceholders($this->project . '/resources/js/admin');
        $this->assertNoPlaceholders($this->project . '/app');
        $this->assertNoPlaceholders($this->project . '/routes');
        $this->assertLintable($this->project . '/app');
        $this->assertLintable($this->project . '/routes');
        $this->assertLintable($this->project . '/resources/views');
    }

    public function testCrudUiAddsPagesRoutesNavigationAndPermissions(): void
    {
        $this->installAuth();
        TempProject::writeFile($this->project, 'database/schema/students.php', <<<'PHP'
<?php

return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'name' => ['type' => 'string', 'length' => 120],
        'email' => ['type' => 'string', 'length' => 150, 'nullable' => true],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive']],
        'active' => ['type' => 'boolean'],
        'score' => ['type' => 'decimal', 'length' => 5, 'scale' => 2],
    ],
];
PHP);

        $command = new CommandTester(new BakeCommand());
        $exitCode = $command->execute(['type' => 'crud', 'name' => 'Student', '--ui' => true]);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertStringContainsString('permission students.view', $command->getDisplay());

        foreach ([
            'resources/js/admin/src/pages/StudentList.svelte',
            'resources/js/admin/src/pages/StudentForm.svelte',
            'resources/js/admin/src/pages/StudentDetail.svelte',
            'resources/js/admin/src/pages/Student.routes.ts',
            'resources/js/admin/src/navigation/students.ts',
            'routes/admin/students.php',
            'app/Http/Api/V1/StudentController.php',
            'app/Services/StudentService.php',
        ] as $path) {
            self::assertFileExists($this->project . '/' . $path, $path);
        }

        $list = (string) file_get_contents($this->project . '/resources/js/admin/src/pages/StudentList.svelte');
        self::assertStringContainsString("const base = '/admin/api/students';", $list);
        self::assertStringContainsString('rowActions', $list);
        self::assertStringContainsString("can('students.create')", $list);
        self::assertStringContainsString('showFooter={false}', $list);

        $routes = (string) file_get_contents($this->project . '/resources/js/admin/src/pages/Student.routes.ts');
        self::assertStringContainsString('/^\\/students\\/create$/', $routes);
        self::assertStringContainsString('/^\\/students\\/([^/]+)\\/edit$/', $routes);

        $navigation = (string) file_get_contents($this->project . '/resources/js/admin/src/navigation/students.ts');
        self::assertStringContainsString("permission: 'students.view'", $navigation);

        $routeFile = (string) file_get_contents($this->project . '/routes/admin/students.php');
        self::assertStringContainsString("'/admin/api/students'", $routeFile);
        self::assertStringContainsString('can:students.view', $routeFile);
        self::assertStringContainsString('Authenticate::class', $routeFile);
        self::assertStringNotContainsString("'/api/students'", $routeFile);

        $form = (string) file_get_contents($this->project . '/resources/js/admin/src/pages/StudentForm.svelte');
        self::assertStringContainsString('type="email"', $form);
        self::assertStringContainsString('<Switch', $form);
        self::assertStringContainsString('<Select', $form);
        self::assertStringContainsString('errors[\'name\']?.[0]', $form);

        $detail = (string) file_get_contents($this->project . '/resources/js/admin/src/pages/StudentDetail.svelte');
        self::assertStringContainsString("can('students.update')", $detail);
        self::assertStringContainsString("can('students.delete')", $detail);

        $http = (string) file_get_contents($this->project . '/config/http.php');
        self::assertStringContainsString('routes/admin/students.php', $http);
        self::assertStringContainsString('routes/admin.php', $http);

        $this->assertNoPlaceholders($this->project . '/resources/js/admin');
        $this->assertNoPlaceholders($this->project . '/app');
        $this->assertNoPlaceholders($this->project . '/routes');
        $this->assertLintable($this->project . '/app');
        $this->assertLintable($this->project . '/routes');
    }

    public function testCrudUiRendersRelationsJsonFileAndRichTextAndKeepsDeveloperFiles(): void
    {
        $this->installAuth();
        TempProject::writeFile($this->project, 'database/schema/students.php', <<<'PHP'
<?php

return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'name' => ['type' => 'string', 'length' => 120],
        'class_room_id' => ['type' => 'foreignId', 'nullable' => true, 'references' => 'class_rooms.id'],
        'meta' => ['type' => 'json', 'nullable' => true],
        'photo' => ['type' => 'file', 'nullable' => true],
        'bio' => ['type' => 'richText', 'nullable' => true],
    ],
];
PHP);

        $command = new CommandTester(new BakeCommand());
        self::assertSame(0, $command->execute(['type' => 'crud', 'name' => 'Student', '--ui' => true]), $command->getDisplay());

        self::assertFileExists($this->project . '/app/Http/Api/V1/StudentOptionsController.php');
        self::assertFileExists($this->project . '/app/Http/Api/V1/StudentUploadController.php');

        $form = (string) file_get_contents($this->project . '/resources/js/admin/src/pages/StudentForm.svelte');

        // Relasi: dropdown dari endpoint opsi, bukan input angka.
        self::assertStringContainsString("options={relations['class_room_id'] ?? []}", $form);
        self::assertStringContainsString("bind:value={form['class_room_id']}", $form);
        self::assertStringContainsString('/options/', $form);
        self::assertStringNotContainsString('type="number" id="field-class_room_id"', $form);

        // JSON: editor teks dengan format dan parsing sebelum dikirim.
        self::assertStringContainsString("formatJson('meta')", $form);
        self::assertStringContainsString('JSON.parse(rawMeta)', $form);
        self::assertStringContainsString('JSON tidak valid', $form);

        // Upload berkas dan rich text.
        self::assertStringContainsString('<FileUpload', $form);
        self::assertStringContainsString("uploadField('photo'", $form);
        self::assertStringContainsString("markdown('bio'", $form);
        self::assertStringContainsString('readBootstrap', $form);

        $routes = (string) file_get_contents($this->project . '/routes/admin/students.php');
        self::assertStringContainsString("'/admin/api/students/options/{field}'", $routes);
        self::assertStringContainsString('StudentOptionsController::class', $routes);
        self::assertStringContainsString("'/admin/api/students/upload'", $routes);
        self::assertStringContainsString('StudentUploadController::class', $routes);

        $options = (string) file_get_contents($this->project . '/app/Http/Api/V1/StudentOptionsController.php');
        self::assertStringContainsString("'class_room_id' => ['table' => 'class_rooms', 'label' => 'name']", $options);
        self::assertStringContainsString('->limit(200)', $options);

        $list = (string) file_get_contents($this->project . '/resources/js/admin/src/pages/StudentList.svelte');
        self::assertStringContainsString("JSON.stringify(row['meta'])", $list);

        $this->assertNoPlaceholders($this->project . '/resources/js/admin');
        $this->assertNoPlaceholders($this->project . '/app');
        $this->assertNoPlaceholders($this->project . '/routes');
        $this->assertLintable($this->project . '/app');
        $this->assertLintable($this->project . '/routes');

        // Upload benar-benar menyimpan berkas lewat Upload framework.
        require_once $this->project . '/app/Http/Api/V1/StudentUploadController.php';

        $storage = new StorageManager([
            'default' => 'private',
            'disks' => ['private' => ['driver' => 'local', 'root' => 'storage/app']],
        ], $this->project);
        $controller = new \App\Http\Api\V1\StudentUploadController(new Upload($storage, ['directory' => 'uploads']));
        $temporary = (string) tempnam(sys_get_temp_dir(), 'smile-upload');
        $contents = (string) base64_decode(self::PNG, true);
        file_put_contents($temporary, $contents);

        try {
            $request = (new ServerRequest('POST', '/admin/api/students/upload'))->withUploadedFiles([
                'file' => new UploadedFile($temporary, strlen($contents), UPLOAD_ERR_OK, 'foto.png', 'image/png'),
            ]);

            $response = $controller($request);
            $payload = json_decode((string) $response->getBody(), true);

            self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
            self::assertStringStartsWith('students/', (string) $payload['data']['path']);
            self::assertFileExists($this->project . '/storage/app/' . $payload['data']['path']);

            $missing = $controller(new ServerRequest('POST', '/admin/api/students/upload'));
            self::assertSame(422, $missing->getStatusCode());
        } finally {
            @unlink($temporary);
        }

        // Perilaku tidak menimpa tetap berlaku untuk berkas baru hasil generator.
        self::assertSame(0, $command->execute(['type' => 'crud', 'name' => 'Student', '--ui' => true]), $command->getDisplay());

        $formPath = $this->project . '/resources/js/admin/src/pages/StudentForm.svelte';
        file_put_contents($formPath, (string) file_get_contents($formPath) . "\n<!-- diubah developer -->\n");

        self::assertSame(7, $command->execute(['type' => 'crud', 'name' => 'Student', '--ui' => true]), $command->getDisplay());
        self::assertStringContainsString('diubah developer', (string) file_get_contents($formPath));

        self::assertSame(0, $command->execute(['type' => 'crud', 'name' => 'Student', '--ui' => true, '--force' => true]), $command->getDisplay());
        self::assertNotEmpty(glob($formPath . '.bak.*') ?: []);
        self::assertStringNotContainsString('diubah developer', (string) file_get_contents($formPath));
    }

    public function testDashboardCanBeGeneratedStandaloneAndKeepsDeveloperConfig(): void
    {
        $this->installAuth();

        $command = new CommandTester(new MakeDashboardCommand());
        $exitCode = $command->execute(['--title' => 'Ringkasan Sekolah']);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertFileExists($this->project . '/resources/js/admin/src/App.svelte');
        self::assertFileExists($this->project . '/app/Http/Api/V1/DashboardController.php');

        $config = $this->project . '/config/dashboard.php';
        self::assertFileExists($config);
        self::assertStringContainsString("'title' => 'Ringkasan Sekolah'", (string) file_get_contents($config));

        // Developer edits are never overwritten (config is optional).
        TempProject::writeFile($this->project, 'config/dashboard.php', "<?php\n\nreturn ['title' => 'Milik developer'];\n");
        $exitCode = $command->execute(['--title' => 'Lain', '--force' => true]);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertStringContainsString('Milik developer', (string) file_get_contents($config));

        $controller = (string) file_get_contents($this->project . '/app/Http/Api/V1/DashboardController.php');
        self::assertStringContainsString('private function count(array $metric): int', $controller);
        self::assertStringNotContainsString('SELECT *', $controller);
        self::assertStringContainsString('max(1, min(24,', $controller);
        self::assertStringContainsString('max(1, min(20,', $controller);
    }

    public function testDryRunWritesNothingAndConflictsRequireForce(): void
    {
        $this->installAuth();

        $command = new CommandTester(new MakeAdminCommand());
        $exitCode = $command->execute(['--dry-run' => true]);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertStringContainsString('Rencana (tidak ada file ditulis)', $command->getDisplay());
        self::assertDirectoryDoesNotExist($this->project . '/resources/js/admin');
        self::assertFileDoesNotExist($this->project . '/bake.lock');

        self::assertSame(0, $command->execute([]), $command->getDisplay());

        TempProject::writeFile(
            $this->project,
            'resources/js/admin/src/App.svelte',
            (string) file_get_contents($this->project . '/resources/js/admin/src/App.svelte') . "\n<!-- diubah developer -->\n",
        );

        $exitCode = $command->execute([]);

        self::assertSame(7, $exitCode, $command->getDisplay());
        self::assertStringContainsString('resources/js/admin/src/App.svelte', $command->getDisplay());

        $exitCode = $command->execute(['--force' => true]);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertNotEmpty(glob($this->project . '/resources/js/admin/src/App.svelte.bak.*') ?: []);
    }

    public function testPlanApiStaysInsideTheBakeContract(): void
    {
        $fields = FieldSet::fromArray([
            'table' => 'class_rooms',
            'model' => 'ClassRoom',
            'fields' => [
                'name' => ['type' => 'string', 'length' => 80],
            ],
        ]);

        $plan = (new UiGenerator($this->project))->crud($fields);

        self::assertInstanceOf(GenerationPlan::class, $plan);
        self::assertFalse($plan->isEmpty());

        $paths = array_map(static fn ($file): string => $file->path, $plan->files());

        self::assertContains('resources/js/admin/src/pages/ClassRoomList.svelte', $paths);
        self::assertContains('routes/admin/class_rooms.php', $paths);
    }

    private function installAuth(): void
    {
        TempProject::writeFile($this->project, 'config/auth.php', "<?php\n\nreturn [];\n");
    }

    private function assertNoPlaceholders(string $directory): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $item) {
            if (!$item->isFile()) {
                continue;
            }

            $contents = (string) file_get_contents($item->getPathname());

            self::assertDoesNotMatchRegularExpression('/\{\{[A-Z_]+\}\}/', $contents, $item->getPathname());
        }
    }

    private function assertLintable(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
        );
        $files = [];

        foreach ($iterator as $item) {
            if ($item->isFile() && $item->getExtension() === 'php') {
                $files[] = $item->getPathname();
            }
        }

        self::assertNotEmpty($files);

        foreach ($files as $file) {
            exec('php -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);
            self::assertSame(0, $status, implode("\n", $output));
            $output = [];
        }
    }
}
