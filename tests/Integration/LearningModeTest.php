<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\BakeCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Acceptance gate PHASE 11: the student curriculum exists, its relative links resolve,
 * and the commands in the Data Siswa tutorial really generate the documented application.
 */
final class LearningModeTest extends TestCase
{
    private const MODULES = [
        '01-dasar-framework.md',
        '02-instalasi-dan-struktur.md',
        '03-routing-dan-controller.md',
        '04-database-model-migration.md',
        '05-relasi-dan-crud-bake.md',
        '06-autentikasi-dan-otorisasi.md',
        '07-rest-api.md',
        '08-frontend-svelte-aurora.md',
        '09-dashboard-admin.md',
        '10-landing-page.md',
        '11-keamanan-database.md',
        '12-deployment.md',
    ];

    private const TUTORIALS = [
        'buku-tamu.md',
        'data-siswa.md',
        'company-profile.md',
    ];

    private string $project = '';

    private string $previousDirectory = '';

    protected function tearDown(): void
    {
        if ($this->previousDirectory !== '') {
            chdir($this->previousDirectory);
        }

        if ($this->project !== '') {
            TempProject::remove($this->project);
        }
    }

    public function testStudentCurriculumAndIndexesExist(): void
    {
        $root = dirname(__DIR__, 2);

        self::assertFileExists($root . '/docs/learning/README.md');
        self::assertFileExists($root . '/docs/learning/exercises.md');
        self::assertFileExists($root . '/docs/README.md');
        self::assertFileExists($root . '/examples/README.md');
        self::assertFileExists($root . '/docs/architecture/adr/0014-educational-mode.md');

        $index = (string) file_get_contents($root . '/docs/learning/README.md');

        self::assertStringContainsString('01-dasar-framework.md', $index);

        foreach (self::MODULES as $module) {
            $path = $root . '/docs/learning/' . $module;
            self::assertFileExists($path, $module);

            $contents = (string) file_get_contents($path);
            self::assertStringContainsString('Latihan', $contents, $module . ' harus punya latihan');
            self::assertStringContainsString('Cek pemahaman', $contents, $module . ' harus punya cek pemahaman');
            self::assertStringContainsString($module, $index, $module . ' harus tertaut dari indeks');
        }

        foreach (self::TUTORIALS as $tutorial) {
            $path = $root . '/docs/learning/tutorials/' . $tutorial;
            self::assertFileExists($path, $tutorial);
            self::assertStringContainsString($tutorial, $index, $tutorial . ' harus tertaut dari indeks');
        }

        // Aplikasi yang dipakai tutorial pertama harus benar-benar ada di skeleton.
        foreach ([
            'app/Controllers/GuestbookController.php',
            'app/Services/Guestbook.php',
            'app/Models/GuestbookEntry.php',
            'resources/views/guestbook/index.php',
            'database/migrations/2026_11_28_000001_create_guestbook_entries.php',
        ] as $file) {
            self::assertFileExists($root . '/packages/appskeleton/' . $file, $file);
        }

        self::assertStringContainsString(
            'guestbook.store',
            (string) file_get_contents($root . '/packages/appskeleton/routes/web.php'),
        );
    }

    public function testEveryRelativeMarkdownLinkResolves(): void
    {
        $root = dirname(__DIR__, 2);

        $files = array_merge(
            glob($root . '/docs/learning/*.md') ?: [],
            glob($root . '/docs/learning/tutorials/*.md') ?: [],
            [$root . '/docs/README.md', $root . '/examples/README.md'],
        );

        self::assertNotEmpty($files);

        $checked = 0;

        foreach ($files as $file) {
            $markdown = (string) file_get_contents($file);

            preg_match_all('/\[[^\]]*\]\(([^)\s]+)\)/', $markdown, $matches);

            foreach ($matches[1] as $target) {
                // Tautan route absolut (/learning/, /examples/) diverifikasi oleh build VitePress.
                if (preg_match('#^(https?:|mailto:|tel:|/|\#)#i', $target) === 1) {
                    continue;
                }

                $path = rawurldecode((string) preg_replace('/[#?].*$/', '', $target));

                if ($path === '') {
                    continue;
                }

                $resolved = dirname($file) . '/' . $path;

                self::assertFileExists(
                    $resolved,
                    sprintf(
                        'Tautan rusak di %s: %s',
                        str_replace($root . '/', '', $file),
                        $target,
                    ),
                );

                $checked++;
            }
        }

        self::assertGreaterThan(20, $checked, 'Kurikulum harus saling tertaut.');
    }

    public function testDataSiswaTutorialCommandsGenerateTheDocumentedApplication(): void
    {
        $this->prepareTutorialProject();

        $tester = new CommandTester(new BakeCommand());

        $exitCode = $tester->execute([
            'type' => 'crud',
            'name' => 'Student',
            '--api' => true,
        ]);

        self::assertSame(0, $exitCode, $tester->getDisplay());

        foreach ([
            'app/Models/Student.php',
            'app/Services/StudentService.php',
            'app/Controllers/StudentController.php',
            'app/Http/Api/V1/StudentController.php',
            'app/Http/Api/V1/StudentResource.php',
            'resources/views/students/index.php',
            'resources/views/students/_form.php',
            'docs/openapi/students.json',
            'resources/views/layouts/app.php',
        ] as $file) {
            self::assertFileExists($this->project . '/' . $file, $file);
        }

        $migrations = glob($this->project . '/database/migrations/*_create_students_table.php') ?: [];
        self::assertCount(1, $migrations);

        $migration = (string) file_get_contents($migrations[0]);
        self::assertStringContainsString("'nis'", $migration);
        self::assertStringContainsString("'name'", $migration);
        self::assertStringContainsString("'status'", $migration);

        self::assertStringContainsString(
            '@bake:students begin',
            (string) file_get_contents($this->project . '/routes/web.php'),
        );
        self::assertStringContainsString(
            '@bake:students-api begin',
            (string) file_get_contents($this->project . '/routes/api.php'),
        );

        self::assertStringContainsString(
            'students.index',
            (string) file_get_contents($this->project . '/routes/web.php'),
        );

        $this->assertLintable($this->phpFiles());
    }

    private function prepareTutorialProject(): void
    {
        $this->project = TempProject::create();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/learning-test\"\n}\n");
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");

        TempProject::writeFile($this->project, 'config/http.php', <<<'PHP'
<?php

declare(strict_types=1);

return [
    'middleware' => [],
    'routes' => ['routes/web.php'],
];
PHP);

        $routes = <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Routing\Router;

return function (Router $router): void {
};
PHP;

        TempProject::writeFile($this->project, 'routes/web.php', $routes);
        TempProject::writeFile($this->project, 'routes/api.php', $routes);

        // Same field definition as docs/learning/tutorials/data-siswa.md.
        TempProject::writeFile($this->project, 'database/schema/students.php', <<<'PHP'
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
    }

    /**
     * @return list<string>
     */
    private function phpFiles(): array
    {
        $files = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->project, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @param list<string> $files
     */
    private function assertLintable(array $files): void
    {
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $output = [];
            $exitCode = 0;

            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $exitCode);

            self::assertSame(0, $exitCode, $file . "\n" . implode("\n", $output));
        }
    }
}
