<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\NewCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class NewProjectTest extends TestCase
{
    private string $workspace;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-new-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->workspace);
    }

    public function testCreatesProjectFromSkeletonWithoutInstalling(): void
    {
        $tester = new CommandTester(new NewCommand());

        $exitCode = $tester->execute([
            'name' => 'demo-app',
            '--path' => $this->workspace,
            '--no-install' => true,
        ]);

        self::assertSame(0, $exitCode, $tester->getDisplay());
        self::assertDirectoryExists($this->workspace . '/demo-app');
        self::assertFileExists($this->workspace . '/demo-app/composer.json');
        self::assertFileExists($this->workspace . '/demo-app/bootstrap/app.php');
        self::assertFileExists($this->workspace . '/demo-app/public/index.php');
        self::assertFileExists($this->workspace . '/demo-app/.env');
        self::assertFileExists($this->workspace . '/demo-app/app/Providers/AppServiceProvider.php');
        self::assertTrue(is_executable($this->workspace . '/demo-app/smile'));
    }

    public function testRendersPlaceholdersAndGeneratesApplicationKey(): void
    {
        $tester = new CommandTester(new NewCommand());
        $tester->execute(['name' => 'demo', '--path' => $this->workspace, '--no-install' => true]);

        $project = $this->workspace . '/demo';
        $composer = (string) file_get_contents($project . '/composer.json');
        $env = (string) file_get_contents($project . '/.env');

        self::assertStringNotContainsString('{{', $composer);
        self::assertStringContainsString('smilecore/framework', $composer);

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($composer, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('smilecodes/demo', $decoded['name']);

        /** @var list<array{type: string, url: string, options: array{symlink: bool}}> $repositories */
        $repositories = $decoded['repositories'];
        $urls = array_column($repositories, 'url');

        self::assertNotEmpty($urls);
        self::assertTrue(
            array_filter($urls, static fn (string $url): bool => str_ends_with($url, '/packages/framework')) !== [],
            'Path repository untuk smilecore/framework tidak ditemukan: ' . implode(', ', $urls),
        );
        self::assertStringNotContainsString('appskeleton', implode(',', $urls));

        self::assertMatchesRegularExpression('/^APP_KEY=[a-f0-9]{64}$/m', $env);
        self::assertStringContainsString('APP_NAME="Demo"', $env);
    }

    public function testGeneratedPhpFilesAreSyntacticallyValid(): void
    {
        $tester = new CommandTester(new NewCommand());
        $tester->execute(['name' => 'demo', '--path' => $this->workspace, '--no-install' => true]);

        $project = $this->workspace . '/demo';
        $files = [
            $project . '/bootstrap/app.php',
            $project . '/public/index.php',
            $project . '/config/app.php',
            $project . '/app/Providers/AppServiceProvider.php',
            $project . '/smile',
        ];

        foreach ($files as $file) {
            $output = [];
            $exitCode = 0;
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $exitCode);

            self::assertSame(0, $exitCode, $file . ': ' . implode("\n", $output));
        }
    }

    public function testRefusesToOverwriteExistingDirectory(): void
    {
        $tester = new CommandTester(new NewCommand());
        $tester->execute(['name' => 'demo', '--path' => $this->workspace, '--no-install' => true]);

        $exitCode = $tester->execute(['name' => 'demo', '--path' => $this->workspace, '--no-install' => true]);

        self::assertSame(7, $exitCode);
    }

    public function testRejectsInvalidProjectName(): void
    {
        $tester = new CommandTester(new NewCommand());

        $exitCode = $tester->execute(['name' => '../escape', '--path' => $this->workspace, '--no-install' => true]);

        self::assertSame(2, $exitCode);
    }
}
