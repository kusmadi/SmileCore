<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\LogRotateCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class LogRotateCommandTest extends TestCase
{
    private string $project;

    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-logrotate-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/log-test\"\n}\n");
        if (!is_dir($this->project . '/storage/logs')) {
            mkdir($this->project . '/storage/logs', 0775, true);
        }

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

    public function testRotatesBySizeAndKeepsConfiguredArchivesWithRestrictedPermissions(): void
    {
        $log = $this->project . '/storage/logs/app.log';
        file_put_contents($log, str_repeat('a', 50));
        $tester = new CommandTester(new LogRotateCommand());

        self::assertSame(0, $tester->execute(['--max-bytes' => '10', '--days' => '999', '--keep' => '2']));
        self::assertStringContainsString('Dirotasi: storage/logs/app.log -> storage/logs/app.log.1', $tester->getDisplay());
        self::assertSame('', (string) file_get_contents($log));
        self::assertSame(str_repeat('a', 50), (string) file_get_contents($log . '.1'));
        self::assertSame(0640, fileperms($log) & 0777);
        self::assertSame(0640, fileperms($log . '.1') & 0777);

        file_put_contents($log, str_repeat('b', 20));
        self::assertSame(0, $tester->execute(['--max-bytes' => '10', '--keep' => '2']));
        self::assertSame(str_repeat('b', 20), (string) file_get_contents($log . '.1'));
        self::assertSame(str_repeat('a', 50), (string) file_get_contents($log . '.2'));

        file_put_contents($log, str_repeat('c', 20));
        self::assertSame(0, $tester->execute(['--max-bytes' => '10', '--keep' => '2']));
        self::assertSame(str_repeat('c', 20), (string) file_get_contents($log . '.1'));
        self::assertSame(str_repeat('b', 20), (string) file_get_contents($log . '.2'));
        self::assertFileDoesNotExist($log . '.3');
    }

    public function testRotatesByAgeAndDryRunChangesNothing(): void
    {
        $log = $this->project . '/storage/logs/request.log';
        file_put_contents($log, 'old line');
        touch($log, time() - 3 * 86400);
        $tester = new CommandTester(new LogRotateCommand());

        self::assertSame(0, $tester->execute(['--days' => '2', '--max-bytes' => '100000', '--dry-run' => true]));
        self::assertStringContainsString('Akan rotasi: storage/logs/request.log', $tester->getDisplay());
        self::assertFileDoesNotExist($log . '.1');
        self::assertSame('old line', (string) file_get_contents($log));

        self::assertSame(0, $tester->execute(['--days' => '2', '--max-bytes' => '100000']));
        self::assertFileExists($log . '.1');
        self::assertSame('old line', (string) file_get_contents($log . '.1'));
    }

    public function testRejectsInvalidOptionsAndWorksOutsideProject(): void
    {
        $tester = new CommandTester(new LogRotateCommand());

        self::assertSame(2, $tester->execute(['--keep' => '0']));
        self::assertStringContainsString('bilangan bulat >= 1', $tester->getDisplay());

        chdir($this->workspace);
        self::assertSame(3, $tester->execute([]));
    }
}
