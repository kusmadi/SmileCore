<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Tests\Support\TempProject;

/**
 * The published `smilecore/app` template must be valid for `composer create-project`
 * without any post-processing by the user: a real version, no monorepo placeholders, no
 * `repositories` block, and a post-create script that writes `.env`.
 */
final class AppTemplateBuildTest extends TestCase
{
    private string $output;

    protected function setUp(): void
    {
        $this->output = sys_get_temp_dir() . '/smilecore-app-template-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->output);
    }

    public function testBuildProducesAnInstallableProjectTemplate(): void
    {
        [$exit, $display] = $this->build();

        self::assertSame(0, $exit, $display);
        self::assertFileExists($this->output . '/composer.json');
        self::assertFileExists($this->output . '/scripts/post-create-project.php');
        self::assertFileExists($this->output . '/.env.example');
        self::assertFileExists($this->output . '/smile');

        /** @var array<string, mixed> $manifest */
        $manifest = json_decode((string) file_get_contents($this->output . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $framework = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/packages/framework/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('smilecore/app', $manifest['name']);
        self::assertSame('project', $manifest['type']);
        self::assertSame('MIT', $manifest['license']);
        self::assertSame($framework['version'], $manifest['version']);
        self::assertSame($framework['version'], $manifest['require']['smilecore/framework']);
        self::assertSame(['@php scripts/post-create-project.php'], $manifest['scripts']['post-create-project-cmd']);
        self::assertArrayNotHasKey('repositories', $manifest, 'Template rilis tidak boleh menunjuk repositori monorepo.');
        self::assertFileDoesNotExist($this->output . '/composer.lock');

        foreach ($this->files($this->output) as $file) {
            self::assertStringNotContainsString('{{', (string) file_get_contents($file), 'Placeholder tersisa di ' . $file);
        }

        self::assertStringContainsString('APP_NAME=', (string) file_get_contents($this->output . '/.env.example'));
        self::assertStringContainsString('APP_KEY=', (string) file_get_contents($this->output . '/.env.example'));
    }

    public function testPostCreateScriptFillsTheEnvironmentAndIsIdempotent(): void
    {
        [$exit, $display] = $this->build();
        self::assertSame(0, $exit, $display);

        $project = sys_get_temp_dir() . '/demo-sekolah-' . bin2hex(random_bytes(4));
        $this->copyTree($this->output, $project);

        try {
            [$scriptExit, $scriptOutput] = $this->execute($project, [PHP_BINARY, 'scripts/post-create-project.php']);
            self::assertSame(0, $scriptExit, $scriptOutput);
            self::assertFileExists($project . '/.env');
            self::assertDirectoryExists($project . '/storage/logs');
            self::assertDirectoryExists($project . '/bootstrap/cache');

            $env = (string) file_get_contents($project . '/.env');
            self::assertSame(1, preg_match('/^APP_NAME="?([^"\n]+)"?$/m', $env, $name));
            self::assertSame(str_replace(['-', '_'], ' ', basename($project)), $name[1]);
            self::assertSame(1, preg_match('/^APP_KEY=([a-f0-9]{64})$/m', $env, $key));

            // A second run must keep the key and the name.
            [$again, $againOutput] = $this->execute($project, [PHP_BINARY, 'scripts/post-create-project.php']);
            self::assertSame(0, $again, $againOutput);

            $updated = (string) file_get_contents($project . '/.env');
            self::assertSame(1, preg_match('/^APP_KEY=([a-f0-9]{64})$/m', $updated, $keyAfter));
            self::assertSame($key[1], $keyAfter[1]);
        } finally {
            TempProject::remove($project);
        }
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function build(): array
    {
        return $this->execute(dirname(__DIR__, 2), [
            PHP_BINARY,
            'tools/build-app-template.php',
            '--output=' . $this->output,
        ]);
    }

    /**
     * @param list<string> $command
     *
     * @return array{0: int, 1: string}
     */
    private function execute(string $cwd, array $command): array
    {
        $process = proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $cwd,
            ['PHPRC' => (string) getenv('PHPRC')] + $_ENV,
        );

        if (!is_resource($process)) {
            self::fail('Perintah tidak dapat dijalankan.');
        }

        $output = (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        return [proc_close($process), $output];
    }

    private function copyTree(string $source, string $target): void
    {
        if (!is_dir($target)) {
            mkdir($target, 0775, true);
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            $destination = $target . '/' . substr($item->getPathname(), strlen($source) + 1);

            if ($item->isDir()) {
                if (!is_dir($destination)) {
                    mkdir($destination, 0775, true);
                }

                continue;
            }

            if (!is_dir(dirname($destination))) {
                mkdir(dirname($destination), 0775, true);
            }

            copy($item->getPathname(), $destination);
        }
    }

    /**
     * @return list<string>
     */
    private function files(string $directory): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $files[] = $item->getPathname();
            }
        }

        sort($files);

        return $files;
    }
}
