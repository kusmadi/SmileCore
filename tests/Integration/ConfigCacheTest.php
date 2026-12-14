<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\ConfigCacheCommand;
use SmileCore\Cli\Command\ConfigClearCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `config:cache`/`config:clear` write and remove bootstrap/cache/config.php, the file
 * Application prefers over config/*.php at boot.
 */
final class ConfigCacheTest extends TestCase
{
    private string $project;

    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-config-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/config-test\"\n}\n");
        TempProject::writeConfig($this->project, 'cache', ['driver' => 'file']);

        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
        TempProject::remove($this->workspace);

        parent::tearDown();
    }

    public function testCacheWritesResolvedConfigWithRestrictedPermissions(): void
    {
        $tester = new CommandTester(new ConfigCacheCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertStringContainsString('Config cache dibuat: bootstrap/cache/config.php (2 file config).', $tester->getDisplay());

        $target = $this->project . '/bootstrap/cache/config.php';

        self::assertFileExists($target);
        self::assertSame(0640, fileperms($target) & 0777);

        /** @var array<string, mixed> $cached */
        $cached = require $target;

        self::assertSame('Test App', $cached['app']['name']);
        self::assertSame('file', $cached['cache']['driver']);

        $contents = (string) file_get_contents($target);
        self::assertStringContainsString('Jangan diedit manual', $contents);
    }

    public function testCacheCreatesTheCacheDirectoryWhenMissing(): void
    {
        rmdir($this->project . '/bootstrap/cache');

        $tester = new CommandTester(new ConfigCacheCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertFileExists($this->project . '/bootstrap/cache/config.php');
    }

    public function testClearRemovesTheCacheAndIsIdempotent(): void
    {
        $cache = new CommandTester(new ConfigCacheCommand());
        $clear = new CommandTester(new ConfigClearCommand());

        self::assertSame(0, $cache->execute([]));

        self::assertSame(0, $clear->execute([]), $clear->getDisplay());
        self::assertStringContainsString('Config cache dihapus.', $clear->getDisplay());
        self::assertFileDoesNotExist($this->project . '/bootstrap/cache/config.php');

        self::assertSame(0, $clear->execute([]));
        self::assertStringContainsString('Tidak ada config cache.', $clear->getDisplay());
    }

    public function testBothCommandsFailOutsideAProject(): void
    {
        chdir($this->workspace);

        self::assertSame(3, (new CommandTester(new ConfigCacheCommand()))->execute([]));

        $clear = new CommandTester(new ConfigClearCommand());

        self::assertSame(3, $clear->execute([]));
        self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $clear->getDisplay());
    }
}
