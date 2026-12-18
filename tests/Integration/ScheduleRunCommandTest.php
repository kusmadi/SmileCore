<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\ScheduleRunCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class ScheduleRunCommandTest extends TestCase
{
    private string $workspace;

    private string $previousDirectory;

    /**
     * @var list<string>
     */
    private array $projects = [];

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-schedule-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);
        $this->previousDirectory = (string) getcwd();
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);

        foreach ($this->projects as $project) {
            TempProject::remove($project);
        }

        TempProject::remove($this->workspace);

        parent::tearDown();
    }

    public function testDryRunShowsDueTasksAndSkipsFutureOnes(): void
    {
        chdir($this->project([
            ['name' => 'versi', 'cron' => '* * * * *', 'command' => 'version'],
            ['name' => 'nanti', 'cron' => '0 0 31 2 *', 'command' => 'version'],
        ]));

        $tester = new CommandTester(new ScheduleRunCommand());

        self::assertSame(0, $tester->execute(['--dry-run' => true]), $tester->getDisplay());
        self::assertStringContainsString('Akan dijalankan: versi [* * * * *] version', $tester->getDisplay());
        self::assertStringNotContainsString('nanti', $tester->getDisplay());
    }

    public function testRunsDueTaskAndReportsOutput(): void
    {
        chdir($this->project([
            ['name' => 'versi', 'cron' => '* * * * *', 'command' => 'version'],
        ]));

        $tester = new CommandTester(new ScheduleRunCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertStringContainsString('[versi] OK: version (exit 0)', $tester->getDisplay());
        self::assertStringContainsString('SmileCore', $tester->getDisplay());
    }

    public function testFailedAndTimedOutTasksReturnFailure(): void
    {
        chdir($this->project([
            ['name' => 'gagal', 'cron' => '* * * * *', 'command' => 'tidak:ada'],
            ['name' => 'tidur', 'cron' => '* * * * *', 'command' => 'sleep 5', 'timeout' => 1],
        ]));

        $tester = new CommandTester(new ScheduleRunCommand());

        self::assertSame(1, $tester->execute(['--task' => 'gagal']), $tester->getDisplay());
        self::assertStringContainsString('[gagal] GAGAL: tidak:ada', $tester->getDisplay());

        $timeout = new CommandTester(new ScheduleRunCommand());
        self::assertSame(1, $timeout->execute(['--task' => 'tidur']), $timeout->getDisplay());
        self::assertStringContainsString('Timeout setelah 1 detik.', $timeout->getDisplay());
    }

    public function testTaskFilterForceDisabledAndInvalidConfig(): void
    {
        chdir($this->project([
            ['name' => 'versi', 'cron' => '0 0 31 2 *', 'command' => 'version'],
            ['name' => 'mati', 'cron' => '* * * * *', 'command' => 'version', 'enabled' => false],
        ]));

        $tester = new CommandTester(new ScheduleRunCommand());
        self::assertSame(0, $tester->execute(['--dry-run' => true]), $tester->getDisplay());
        self::assertStringContainsString('Tidak ada task yang jatuh tempo.', $tester->getDisplay());

        $forced = new CommandTester(new ScheduleRunCommand());
        self::assertSame(0, $forced->execute(['--task' => 'versi', '--force' => true]), $forced->getDisplay());
        self::assertStringContainsString('[versi] OK: version', $forced->getDisplay());

        $unknown = new CommandTester(new ScheduleRunCommand());
        self::assertSame(2, $unknown->execute(['--task' => 'tidak-ada']));

        chdir($this->project([
            ['name' => 'rusak', 'cron' => '99 * * * *', 'command' => 'version'],
        ]));
        $invalid = new CommandTester(new ScheduleRunCommand());
        self::assertSame(3, $invalid->execute([]));
        self::assertStringContainsString('di luar rentang', $invalid->getDisplay());

        chdir($this->workspace);
        $outside = new CommandTester(new ScheduleRunCommand());
        self::assertSame(3, $outside->execute([]));
    }

    /**
     * @param list<array<string, mixed>> $tasks
     */
    private function project(array $tasks): string
    {
        $project = TempProject::create();
        $this->projects[] = $project;
        $root = dirname(__DIR__, 2);

        TempProject::writeFile($project, 'composer.json', "{\n    \"name\": \"smilecodes/schedule-test\"\n}\n");
        TempProject::writeFile($project, 'vendor/autoload.php', "<?php\n\nrequire " . var_export($root . '/vendor/autoload.php', true) . ";\n");
        TempProject::writeFile($project, 'smile', "<?php\n\nif ((\$argv[1] ?? null) === 'sleep') {\n    sleep((int) (\$argv[2] ?? 1));\n    exit(0);\n}\n\nrequire __DIR__ . '/vendor/autoload.php';\n\n"
            . "exit((new \\SmileCore\\Cli\\Application())->run());\n");
        TempProject::writeFile($project, 'bootstrap/app.php', "<?php\n\ndeclare(strict_types=1);\n\n"
            . "use SmileCore\\Foundation\\Application;\n\nreturn new Application(dirname(__DIR__));\n");
        TempProject::writeConfig($project, 'schedule', ['tasks' => $tasks]);

        return $project;
    }
}
