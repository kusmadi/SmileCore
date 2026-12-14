<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\MakeClassCommand;
use SmileCore\Support\Str;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The shared generator flow of MakeClassCommand: class name normalisation, stub rendering,
 * conflict protection, and hints. Concrete commands add only paths and stubs on top.
 */
final class MakeClassCommandTest extends TestCase
{
    private string $project;

    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-make-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/make-class-test\"\n}\n");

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

    public function testSharedFlowRendersTheStubAndPrintsHints(): void
    {
        $tester = new CommandTester($this->command());

        self::assertSame(0, $tester->execute(['name' => 'audit_trail']), $tester->getDisplay());

        $path = $this->project . '/app/Support/AuditTrailConcern.php';

        self::assertFileExists($path);

        $contents = (string) file_get_contents($path);
        self::assertStringContainsString('final class AuditTrailConcern', $contents);
        self::assertStringContainsString('<h1>AuditTrailConcern</h1>', $contents);
        self::assertStringNotContainsString('{{', $contents);
        self::assertStringContainsString('Concern dibuat: app/Support/AuditTrailConcern.php', $tester->getDisplay());
        self::assertStringContainsString('Daftarkan AuditTrailConcern di service provider.', $tester->getDisplay());
    }

    public function testSharedFlowRefusesToOverwrite(): void
    {
        $tester = new CommandTester($this->command());

        self::assertSame(0, $tester->execute(['name' => 'AuditTrail']));

        $path = $this->project . '/app/Support/AuditTrailConcern.php';
        file_put_contents($path, "<?php\n\n// diubah developer\n");

        self::assertSame(7, $tester->execute(['name' => 'AuditTrail']));
        self::assertStringContainsString('sudah ada', $tester->getDisplay());
        self::assertStringContainsString('diubah developer', (string) file_get_contents($path));
    }

    public function testSharedFlowRejectsInvalidNamesAndFailsOutsideAProject(): void
    {
        $tester = new CommandTester($this->command());

        self::assertSame(2, $tester->execute(['name' => '9lives']));
        self::assertStringContainsString('Nama kelas tidak valid', $tester->getDisplay());
        self::assertDirectoryDoesNotExist($this->project . '/app/Support');

        chdir($this->workspace);

        $outside = new CommandTester($this->command());

        self::assertSame(3, $outside->execute(['name' => 'AuditTrail']));
        self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $outside->getDisplay());
    }

    private function command(): MakeClassCommand
    {
        return new class () extends MakeClassCommand {
            protected function directory(): string
            {
                return 'app/Support';
            }

            protected function stub(): string
            {
                return 'controller';
            }

            protected function className(string $name): string
            {
                return self::withSuffix(Str::studly($name), 'Concern');
            }

            protected function label(): string
            {
                return 'Concern';
            }

            protected function argumentDescription(): string
            {
                return 'Nama concern, mis. AuditTrail';
            }

            protected function helpText(): string
            {
                return "Contoh:\n  php smile make:concern AuditTrail";
            }

            protected function hints(string $class): array
            {
                return [sprintf('Daftarkan %s di service provider.', $class)];
            }
        };
    }
}
