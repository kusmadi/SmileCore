<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\MakeJobCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class MakeJobCommandTest extends TestCase
{
    private string $project;

    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-job-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/job-test\"\n}\n");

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

    public function testGeneratesAJobWithTheConventionalSuffix(): void
    {
        $tester = new CommandTester(new MakeJobCommand());

        self::assertSame(0, $tester->execute(['name' => 'send_welcome_email']), $tester->getDisplay());

        $path = $this->project . '/app/Jobs/SendWelcomeEmailJob.php';

        self::assertFileExists($path);

        $contents = (string) file_get_contents($path);
        self::assertStringContainsString('namespace App\\Jobs;', $contents);
        self::assertStringContainsString('final class SendWelcomeEmailJob extends QueueableJob', $contents);
        self::assertStringNotContainsString('{{', $contents);
        self::assertStringContainsString('Kirim dengan: Queue::push(new App\\Jobs\\SendWelcomeEmailJob(...));', $tester->getDisplay());

        $output = [];
        $exitCode = 0;
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
    }

    public function testDoesNotDuplicateAnExistingSuffix(): void
    {
        $tester = new CommandTester(new MakeJobCommand());

        self::assertSame(0, $tester->execute(['name' => 'NightlyReportJob']), $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Jobs/NightlyReportJob.php');
        self::assertFileDoesNotExist($this->project . '/app/Jobs/NightlyReportJobJob.php');
    }

    public function testRefusesToOverwriteAnExistingJobAndRejectsInvalidNames(): void
    {
        $tester = new CommandTester(new MakeJobCommand());

        self::assertSame(0, $tester->execute(['name' => 'Invoice']));

        $path = $this->project . '/app/Jobs/InvoiceJob.php';
        file_put_contents($path, "<?php\n\n// diubah developer\n");

        self::assertSame(7, $tester->execute(['name' => 'Invoice']));
        self::assertStringContainsString('diubah developer', (string) file_get_contents($path));

        self::assertSame(2, $tester->execute(['name' => 'bad/name']));
        self::assertFileDoesNotExist($this->project . '/app/Jobs/BadNameJob.php');
    }

    public function testFailsOutsideAProject(): void
    {
        chdir($this->workspace);

        $tester = new CommandTester(new MakeJobCommand());

        self::assertSame(3, $tester->execute(['name' => 'Invoice']));
        self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $tester->getDisplay());
    }
}
