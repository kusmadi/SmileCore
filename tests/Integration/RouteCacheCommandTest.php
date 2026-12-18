<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\RouteCacheCommand;
use SmileCore\Cli\Command\RouteClearCommand;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

final class RouteCacheCommandTest extends TestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        $root = dirname(__DIR__, 2);
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/route-cache-test\"\n}\n");
        TempProject::writeFile($this->project, 'vendor/autoload.php', "<?php\n\nrequire_once '" . $root . "/vendor/autoload.php';\n");
        TempProject::writeFile($this->project, 'bootstrap/app.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;

$app = new Application(dirname(__DIR__));
$app->register(new HttpServiceProvider($app));

return $app;
PHP);
        TempProject::writeConfig($this->project, 'http', [
            'middleware' => [],
            'routes' => ['routes/web.php'],
        ]);
        $this->writeRoutes(<<<'PHP'
    $router->get('/students/{id}', ['App\\Controllers\\StudentController', 'show'])
        ->name('students.show')
        ->where('id', '[0-9]+');
    $router->get('/about', ['App\\Controllers\\PageController', 'about'])->name('about');
PHP);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);

        parent::tearDown();
    }

    public function testCacheClearAndRecache(): void
    {
        $cache = new CommandTester(new RouteCacheCommand());
        self::assertSame(0, $cache->execute([]), $cache->getDisplay());
        self::assertStringContainsString('2 route', $cache->getDisplay());

        $target = $this->project . '/bootstrap/cache/routes.php';
        self::assertFileExists($target);
        $cached = require $target;
        self::assertIsArray($cached);
        self::assertCount(2, $cached);
        self::assertSame('/students/{id}', $cached[0]['path']);
        self::assertSame('students.show', $cached[0]['name']);
        self::assertSame(['id' => '[0-9]+'], $cached[0]['wheres']);

        $clear = new CommandTester(new RouteClearCommand());
        self::assertSame(0, $clear->execute([]), $clear->getDisplay());
        self::assertStringContainsString('Route cache dihapus.', $clear->getDisplay());
        self::assertFileDoesNotExist($target);

        $again = new CommandTester(new RouteClearCommand());
        self::assertSame(0, $again->execute([]), $again->getDisplay());
        self::assertStringContainsString('Tidak ada route cache.', $again->getDisplay());

        // Cache baru harus dibangun dari route files, bukan cache lama.
        self::assertSame(0, $cache->execute([]), $cache->getDisplay());
        self::assertSame(0, $clear->execute([]), $clear->getDisplay());
        self::assertFileDoesNotExist($target);
    }

    public function testClosureRouteRejectedAndOldCacheRemoved(): void
    {
        $cache = new CommandTester(new RouteCacheCommand());
        self::assertSame(0, $cache->execute([]), $cache->getDisplay());
        $target = $this->project . '/bootstrap/cache/routes.php';
        self::assertFileExists($target);

        $this->writeRoutes("    \$router->get('/closure', static fn (): string => 'ok');");
        $failing = new CommandTester(new RouteCacheCommand());
        self::assertSame(1, $failing->execute([]), $failing->getDisplay());
        self::assertStringContainsString('Closure', $failing->getDisplay());
        self::assertFileDoesNotExist($target);
    }

    private function writeRoutes(string $body): void
    {
        $source = "<?php\n\ndeclare(strict_types=1);\n\nuse SmileCore\\Routing\\Router;\n\nreturn function (Router \$router): void {\n" . $body . "\n};\n";
        TempProject::writeFile($this->project, 'routes/web.php', $source);
    }
}
