<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\StorageLinkCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class StorageLinkCommandTest extends TestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/link-test\"\n}\n");
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);

        parent::tearDown();
    }

    public function testCreatesRelativeSymlinkAndIsIdempotent(): void
    {
        $tester = new CommandTester(new StorageLinkCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertDirectoryExists($this->project . '/storage/app/public');
        self::assertTrue(is_link($this->project . '/public/storage'));
        self::assertSame('../storage/app/public', readlink($this->project . '/public/storage'));
        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertStringContainsString('sudah ada', $tester->getDisplay());
    }

    public function testRefusesToReplaceRealDirectory(): void
    {
        mkdir($this->project . '/public/storage', 0775, true);
        file_put_contents($this->project . '/public/storage/keep.txt', 'x');
        $tester = new CommandTester(new StorageLinkCommand());

        self::assertSame(7, $tester->execute(['--force' => true]), $tester->getDisplay());
        self::assertFileExists($this->project . '/public/storage/keep.txt');
    }
}
