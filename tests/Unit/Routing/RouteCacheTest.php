<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Routing\Router;
use SmileCore\Tests\Support\TempProject;

final class RouteCacheTest extends TestCase
{
    public function testExportAndImportPreserveMethodPathActionNameMiddlewareAndWheres(): void
    {
        $router = new Router();
        $router->get('/students/{id}', ['App\\Controllers\\StudentController', 'show'])
            ->name('students.show')
            ->where('id', '[0-9]+')
            ->middleware('auth', 'throttle:10,1');
        $exported = $router->export();

        self::assertSame('/students/{id}', $exported[0]['path']);
        self::assertSame('students.show', $exported[0]['name']);
        self::assertSame(['id' => '[0-9]+'], $exported[0]['wheres']);

        $restored = new Router();
        $restored->import($exported);

        self::assertCount(1, $restored->routes());
        self::assertSame('students.show', $restored->routeByName('students.show')->getName());
        self::assertSame(['auth', 'throttle:10,1'], $restored->routeByName('students.show')->middlewareList());
        self::assertSame(['id' => '[0-9]+'], $restored->routeByName('students.show')->wheres());
    }

    public function testClosureRouteIsRejected(): void
    {
        $router = new Router();
        $router->get('/', static fn (): string => 'ok');

        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('Closure');

        $router->export();
    }

    public function testApplicationUsesCachedRoutesInsteadOfRouteFiles(): void
    {
        $base = TempProject::create();
        TempProject::writeConfig($base, 'http', ['routes' => ['routes/web.php']]);
        TempProject::writeFile($base, 'routes/web.php', "<?php\n\nreturn static function (\\SmileCore\\Routing\\Router \$router): void {\n    \$router->get('/dari-file', [\\App\\Controllers\\A::class, 'index']);\n};\n");
        TempProject::writeFile(
            $base,
            'bootstrap/cache/routes.php',
            "<?php\n\nreturn [[\n    'method' => 'GET',\n    'path' => '/dari-cache',\n    'action' => ['App\\\\Controllers\\\\B', 'index'],\n    'name' => 'cached',\n    'middleware' => [],\n    'wheres' => [],\n]];\n",
        );

        try {
            $app = new Application($base);
            $app->register(new HttpServiceProvider($app));
            $app->boot();
            $router = $app->container()->get(Router::class);

            self::assertSame(['cached'], array_map(static fn ($route): ?string => $route->getName(), $router->routes()));
            self::assertSame('/dari-cache', $router->routes()[0]->path);
        } finally {
            TempProject::remove($base);
        }
    }
}
