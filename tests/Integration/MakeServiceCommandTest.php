<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\MakeRequestCommand;
use SmileCore\Cli\Command\MakeServiceCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class MakeServiceCommandTest extends TestCase
{
    private string $project;

    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-make-service-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/make-service-test\"\n}\n");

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

    public function testCreatesServiceWithoutDuplicateSuffix(): void
    {
        $tester = new CommandTester(new MakeServiceCommand());

        self::assertSame(0, $tester->execute(['name' => 'student']), $tester->getDisplay());

        $path = $this->project . '/app/Services/StudentService.php';
        self::assertFileExists($path);

        $contents = (string) file_get_contents($path);
        self::assertStringContainsString('final class StudentService', $contents);
        self::assertStringContainsString('namespace App\\Services;', $contents);
        self::assertStringNotContainsString('{{', $contents);
        self::assertStringContainsString('Service dibuat: app/Services/StudentService.php', $tester->getDisplay());

        $again = new CommandTester(new MakeServiceCommand());
        self::assertSame(7, $again->execute(['name' => 'StudentService']));
        self::assertStringContainsString('sudah ada', $again->getDisplay());

        self::assertFalse(is_file($this->project . '/app/Services/StudentServiceService.php'));
    }

    public function testRequestExtendsFormRequestAndValidates(): void
    {
        $tester = new CommandTester(new MakeRequestCommand());

        self::assertSame(0, $tester->execute(['name' => 'StoreStudent']), $tester->getDisplay());

        $contents = (string) file_get_contents($this->project . '/app/Requests/StoreStudentRequest.php');
        self::assertStringContainsString('use SmileCore\\Validation\\FormRequest;', $contents);
        self::assertStringContainsString('final class StoreStudentRequest extends FormRequest', $contents);
        self::assertStringContainsString('public function rules(): array', $contents);
        self::assertStringContainsString('public function messages(): array', $contents);
    }
}
