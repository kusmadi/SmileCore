<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\AuthInstallCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class AuthInstallTest extends TestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/auth-install-test\"\n}\n");
        TempProject::writeFile($this->project, 'bootstrap/app.php', <<<'PHP'
<?php

declare(strict_types=1);

$app = new stdClass();

return $app;
PHP);
        TempProject::writeConfig($this->project, 'http', [
            'middleware' => [],
            'routes' => ['routes/web.php'],
        ]);
        TempProject::writeFile($this->project, 'routes/web.php', "<?php\n\nreturn static function (): void {};\n");
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);

        parent::tearDown();
    }

    public function testInstallerWritesAuthFilesAndIsIdempotent(): void
    {
        $tester = new CommandTester(new AuthInstallCommand());
        self::assertSame(0, $tester->execute([]), $tester->getDisplay());

        foreach ([
            'config/auth.php',
            'routes/auth.php',
            'app/Models/User.php',
            'resources/views/auth/login.php',
            'resources/views/auth/forgot.php',
            'resources/views/auth/reset.php',
        ] as $file) {
            self::assertFileExists($this->project . '/' . $file);
        }

        $migrations = glob($this->project . '/database/migrations/*_create_auth_tables.php') ?: [];
        self::assertCount(1, $migrations);

        $bootstrap = (string) file_get_contents($this->project . '/bootstrap/app.php');
        self::assertSame(1, substr_count($bootstrap, 'AuthServiceProvider'));

        $http = (string) file_get_contents($this->project . '/config/http.php');
        self::assertStringContainsString('routes/auth.php', $http);

        $installed = array_merge(
            $migrations,
            glob($this->project . '/config/auth.php') ?: [],
            glob($this->project . '/routes/auth.php') ?: [],
            glob($this->project . '/app/Models/User.php') ?: [],
        );

        $this->assertLintable($installed);

        $second = new CommandTester(new AuthInstallCommand());
        self::assertSame(0, $second->execute([]), $second->getDisplay());
        self::assertStringContainsString('Dilewati (sudah ada): config/auth.php', $second->getDisplay());
        self::assertStringContainsString('Dilewati (sudah ada): routes/auth.php', $second->getDisplay());

        self::assertSame(1, substr_count((string) file_get_contents($this->project . '/bootstrap/app.php'), 'AuthServiceProvider'));
        self::assertSame(1, substr_count((string) file_get_contents($this->project . '/config/http.php'), 'routes/auth.php'));
    }

    public function testInstallerWithUiWritesSvelteFilesAndRoute(): void
    {
        $tester = new CommandTester(new AuthInstallCommand());

        self::assertSame(0, $tester->execute(['--ui' => true]), $tester->getDisplay());
        foreach ([
            'resources/views/auth/svelte.php',
            'resources/js/auth/package.json',
            'resources/js/auth/vite.config.ts',
            'resources/js/auth/index.html',
            'resources/js/auth/src/main.ts',
            'resources/js/auth/src/app.css',
            'resources/js/auth/src/App.svelte',
        ] as $file) {
            self::assertFileExists($this->project . '/' . $file, $file);
        }

        $routes = (string) file_get_contents($this->project . '/routes/auth.php');
        self::assertStringContainsString('UiController::class', $routes);
        self::assertStringContainsString("->name('auth.ui')", $routes);
        self::assertStringContainsString('resources/js/auth', $tester->getDisplay());
    }

    public function testInstallerCanEnableRegistrationAndRejectsUnknownFeature(): void
    {
        $tester = new CommandTester(new AuthInstallCommand());

        self::assertSame(2, $tester->execute(['--features' => 'login,teleport']));
        self::assertSame(0, $tester->execute(['--preset' => 'full']));
        self::assertStringContainsString("'registration' => true", (string) file_get_contents($this->project . '/config/auth.php'));
    }

    /**
     * @param list<string> $files
     */
    private function assertLintable(array $files): void
    {
        foreach ($files as $file) {
            exec(sprintf('php -l %s 2>&1', escapeshellarg($file)), $output, $code);
            self::assertSame(0, $code, implode("\n", $output));
        }
    }
}
