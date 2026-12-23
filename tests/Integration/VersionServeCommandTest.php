<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\ServeCommand;
use SmileCore\Cli\Command\VersionCommand;
use SmileCore\Foundation\Version;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `version` reports the framework and boots the detected application; `serve` validates
 * its options before handing control to the PHP built-in server.
 */
final class VersionServeCommandTest extends TestCase
{
    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-version-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->previousDirectory = (string) getcwd();
        chdir($this->workspace);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->workspace);

        parent::tearDown();
    }

    public function testVersionReportsFrameworkAndPhpVersionOutsideAProject(): void
    {
        $tester = new CommandTester(new VersionCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());

        $display = $tester->getDisplay();

        self::assertStringContainsString('SmileCore ' . Version::current(), $display);
        self::assertStringContainsString('PHP       ' . PHP_VERSION, $display);
        self::assertStringContainsString('Proyek    tidak terdeteksi', $display);
    }

    public function testVersionJsonBootsTheDetectedProject(): void
    {
        $project = $this->bootableProject();
        chdir($project);

        try {
            $tester = new CommandTester(new VersionCommand());

            self::assertSame(0, $tester->execute(['--json' => true]), $tester->getDisplay());

            /** @var array<string, mixed> $payload */
            $payload = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

            self::assertSame(Version::current(), $payload['smilecore']);
            self::assertSame(PHP_VERSION, $payload['php']);
            self::assertSame(realpath($project), $payload['project']);
            self::assertSame('Test App', $payload['app_name']);
            self::assertSame('local', $payload['app_env']);
            self::assertSame([], $payload['warnings']);
        } finally {
            chdir($this->workspace);
            TempProject::remove($project);
        }
    }

    public function testVersionReportsAProjectThatCannotBoot(): void
    {
        $project = TempProject::create();
        TempProject::writeFile($project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($project, 'composer.json', "{\n    \"name\": \"smilecodes/broken\"\n}\n");
        chdir($project);

        try {
            $tester = new CommandTester(new VersionCommand());

            self::assertSame(0, $tester->execute(['--json' => true]), $tester->getDisplay());

            /** @var array{app_name: mixed, app_env: mixed, warnings: list<string>} $payload */
            $payload = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

            self::assertNull($payload['app_name']);
            self::assertNull($payload['app_env']);
            self::assertCount(1, $payload['warnings']);
            self::assertStringContainsString('vendor/autoload.php tidak ditemukan', $payload['warnings'][0]);
        } finally {
            chdir($this->workspace);
            TempProject::remove($project);
        }
    }

    public function testDevRouterSetsNosniffForStaticFiles(): void
    {
        $router = (string) file_get_contents(dirname(__DIR__, 2) . '/packages/cli/resources/dev-router.php');

        self::assertStringContainsString("header('X-Content-Type-Options: nosniff');", $router);
        self::assertStringContainsString("header_remove('X-Powered-By');", $router);
        self::assertStringContainsString("header('Cache-Control: no-store", $router);
    }

    public function testServeFailsOutsideAProjectAndRejectsInvalidOptions(): void
    {
        $outside = new CommandTester(new ServeCommand());

        self::assertSame(3, $outside->execute([]));
        self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $outside->getDisplay());

        $project = $this->bootableProject();
        chdir($project);

        try {
            $invalidHost = new CommandTester(new ServeCommand());

            self::assertSame(2, $invalidHost->execute(['--host' => 'bad host']));
            self::assertStringContainsString('Host tidak valid.', $invalidHost->getDisplay());

            $invalidPort = new CommandTester(new ServeCommand());

            self::assertSame(2, $invalidPort->execute(['--port' => '99999']));
            self::assertStringContainsString('Port harus angka 1–65535.', $invalidPort->getDisplay());
        } finally {
            chdir($this->workspace);
            TempProject::remove($project);
        }
    }

    /**
     * A temporary project whose bootstrap/app.php returns a bootable Application.
     */
    private function bootableProject(): string
    {
        $project = TempProject::create();
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';

        TempProject::writeFile($project, 'vendor/autoload.php', "<?php\n\nrequire " . var_export($autoload, true) . ";\n");
        TempProject::writeFile($project, 'bootstrap/app.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            use SmileCore\Foundation\Application;

            return Application::create(dirname(__DIR__));
            PHP);
        TempProject::writeFile($project, 'composer.json', "{\n    \"name\": \"smilecodes/version-test\"\n}\n");

        return $project;
    }
}
