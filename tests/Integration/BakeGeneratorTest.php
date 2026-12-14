<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\Response as Psr7Response;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Cli\Command\MakeControllerCommand;
use SmileCore\Cli\Command\MakeMiddlewareCommand;
use SmileCore\Cli\Command\MakeModelCommand;
use SmileCore\Cli\Command\MakeRequestCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class BakeGeneratorTest extends TestCase
{
    private string $workspace;

    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-bake-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/bake-test\"\n}\n");

        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
        TempProject::remove($this->workspace);
    }

    public function testMakeModelGeneratesAModelWithDerivedTable(): void
    {
        $tester = new CommandTester(new MakeModelCommand());

        $exitCode = $tester->execute(['name' => 'ClassRoom']);

        self::assertSame(0, $exitCode, $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Models/ClassRoom.php');

        $contents = (string) file_get_contents($this->project . '/app/Models/ClassRoom.php');

        self::assertStringContainsString('namespace App\\Models;', $contents);
        self::assertStringContainsString('final class ClassRoom extends Model', $contents);
        self::assertStringContainsString('class_rooms', $contents);
        self::assertStringNotContainsString('{{', $contents);
        self::assertStringContainsString('Tabel default: class_rooms', $tester->getDisplay());
    }

    public function testMakeControllerGeneratesARunnableController(): void
    {
        $tester = new CommandTester(new MakeControllerCommand());

        // Nama unik: kelas yang sudah dimuat test lain tidak dapat dideklarasikan ulang.
        self::assertSame(0, $tester->execute(['name' => 'PostArticle']), $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Controllers/PostArticleController.php');

        $contents = (string) file_get_contents($this->project . '/app/Controllers/PostArticleController.php');
        self::assertStringContainsString('final class PostArticleController', $contents);
        self::assertStringContainsString("Response::html('<h1>PostArticle</h1>')", $contents);

        require $this->project . '/app/Controllers/PostArticleController.php';

        /** @var class-string $controller */
        $controller = 'App\\Controllers\\PostArticleController';
        $response = (new $controller())->index();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('PostArticle', (string) $response->getBody());
    }

    public function testMakeRequestGeneratesRulesContainer(): void
    {
        $tester = new CommandTester(new MakeRequestCommand());

        self::assertSame(0, $tester->execute(['name' => 'StoreStudent']), $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Requests/StoreStudentRequest.php');

        require $this->project . '/app/Requests/StoreStudentRequest.php';

        /** @var class-string $request */
        $request = 'App\\Requests\\StoreStudentRequest';

        self::assertSame([], (new $request())->rules());
        self::assertSame([], (new $request())->messages());
    }

    public function testMakeMiddlewareGeneratesPsr15Middleware(): void
    {
        $tester = new CommandTester(new MakeMiddlewareCommand());

        self::assertSame(0, $tester->execute(['name' => 'EnsureAdmin']), $tester->getDisplay());
        self::assertFileExists($this->project . '/app/Middleware/EnsureAdminMiddleware.php');

        require $this->project . '/app/Middleware/EnsureAdminMiddleware.php';

        /** @var class-string $middleware */
        $middleware = 'App\\Middleware\\EnsureAdminMiddleware';

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'lanjut');
            }
        };

        $response = (new $middleware())->process(new ServerRequest('GET', '/'), $handler);

        self::assertSame('lanjut', (string) $response->getBody());
    }

    public function testExistingSuffixIsNotDuplicated(): void
    {
        $controller = new CommandTester(new MakeControllerCommand());
        $middleware = new CommandTester(new MakeMiddlewareCommand());
        $request = new CommandTester(new MakeRequestCommand());

        self::assertSame(0, $controller->execute(['name' => 'TeacherController']));
        self::assertSame(0, $middleware->execute(['name' => 'EnsureTokenMiddleware']));
        self::assertSame(0, $request->execute(['name' => 'UpdateTeacherRequest']));

        self::assertFileExists($this->project . '/app/Controllers/TeacherController.php');
        self::assertFileExists($this->project . '/app/Middleware/EnsureTokenMiddleware.php');
        self::assertFileExists($this->project . '/app/Requests/UpdateTeacherRequest.php');
        self::assertFileDoesNotExist($this->project . '/app/Controllers/TeacherControllerController.php');
        self::assertFileDoesNotExist($this->project . '/app/Middleware/EnsureTokenMiddlewareMiddleware.php');
    }

    public function testGeneratedFilesAreSyntacticallyValid(): void
    {
        $commands = [
            [new MakeModelCommand(), 'Invoice', 'app/Models/Invoice.php'],
            [new MakeControllerCommand(), 'Invoice', 'app/Controllers/InvoiceController.php'],
            [new MakeRequestCommand(), 'StoreInvoice', 'app/Requests/StoreInvoiceRequest.php'],
            [new MakeMiddlewareCommand(), 'EnsurePaid', 'app/Middleware/EnsurePaidMiddleware.php'],
        ];

        foreach ($commands as [$command, $name, $relative]) {
            $tester = new CommandTester($command);

            self::assertSame(0, $tester->execute(['name' => $name]), $tester->getDisplay());

            $output = [];
            $exitCode = 0;
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($this->project . '/' . $relative) . ' 2>&1', $output, $exitCode);

            self::assertSame(0, $exitCode, $relative . ': ' . implode("\n", $output));
        }
    }

    public function testRefusesToOverwriteExistingFile(): void
    {
        $tester = new CommandTester(new MakeModelCommand());

        self::assertSame(0, $tester->execute(['name' => 'Payment']));

        $path = $this->project . '/app/Models/Payment.php';
        file_put_contents($path, "<?php\n\n// diubah developer\n");

        self::assertSame(7, $tester->execute(['name' => 'Payment']));
        self::assertStringContainsString('diubah developer', (string) file_get_contents($path));
    }

    public function testRejectsInvalidClassName(): void
    {
        $tester = new CommandTester(new MakeControllerCommand());

        self::assertSame(2, $tester->execute(['name' => 'bad/name']));
        self::assertDirectoryDoesNotExist($this->project . '/app/Controllers');
    }

    public function testFailsOutsideAProject(): void
    {
        chdir($this->workspace);

        $tester = new CommandTester(new MakeModelCommand());

        self::assertSame(3, $tester->execute(['name' => 'Student']));
        self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $tester->getDisplay());
    }
}
