<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Http\Kernel;
use SmileCore\Http\Middleware\RequestId;
use SmileCore\Http\Middleware\RequestLog;
use SmileCore\Http\Middleware\SecurityHeaders;
use SmileCore\Http\Middleware\StartSession;
use SmileCore\Http\Middleware\VerifyCsrfToken;
use SmileCore\Tests\Support\Http\TestGuestbookController;
use SmileCore\Tests\Support\Http\ThrowingMiddleware;
use SmileCore\Tests\Support\TempProject;

final class HttpKernelTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $temporary = [];

    protected function setUp(): void
    {
        TestGuestbookController::$entries = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->temporary as $directory) {
            TempProject::remove($directory);
        }

        $this->temporary = [];
    }

    public function testRendersViewWithLayoutAndEscapedOutput(): void
    {
        $response = $this->kernel()->handle(new ServerRequest('GET', '/'));

        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('SmileCore', $body);
        self::assertStringNotContainsString('<script>alert(1)</script>', $body);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body);
    }

    public function testIssuesHttpOnlySessionCookie(): void
    {
        $response = $this->kernel()->handle(new ServerRequest('GET', '/tamu'));

        $cookie = $response->getHeaderLine('Set-Cookie');

        self::assertMatchesRegularExpression('/smile_session=[a-f0-9]{40}/', $cookie);
        self::assertStringContainsString('HttpOnly', $cookie);
        self::assertStringContainsString('SameSite=Lax', $cookie);
    }

    public function testRejectsPostWithoutCsrfToken(): void
    {
        [$kernel, $sessionId] = $this->session();

        $response = $kernel->handle($this->post('/tamu', $sessionId, [
            'name' => 'Budi',
            'message' => 'Halo dunia',
        ]));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame([], TestGuestbookController::$entries);
    }

    public function testRejectsPostWithWrongCsrfToken(): void
    {
        [$kernel, $sessionId] = $this->session();

        $response = $kernel->handle($this->post('/tamu', $sessionId, [
            '_token' => str_repeat('0', 64),
            'name' => 'Budi',
            'message' => 'Halo dunia',
        ]));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame([], TestGuestbookController::$entries);
    }

    public function testCreatesEntryThenShowsItInTheList(): void
    {
        [$kernel, $sessionId, $token] = $this->session();

        $created = $kernel->handle($this->post('/tamu', $sessionId, [
            '_token' => $token,
            'name' => 'Budi',
            'message' => 'Halo dari test <b>tebal</b>',
        ]));

        self::assertSame(303, $created->getStatusCode());
        self::assertSame('/tamu', $created->getHeaderLine('Location'));
        self::assertCount(1, TestGuestbookController::$entries);

        $list = $kernel->handle($this->get('/tamu', $sessionId));
        $body = (string) $list->getBody();

        self::assertStringContainsString('Budi', $body);
        self::assertStringContainsString('Halo dari test &lt;b&gt;tebal&lt;/b&gt;', $body);
        self::assertStringNotContainsString('<b>tebal</b>', $body);
    }

    public function testAcceptsCsrfTokenFromHeader(): void
    {
        [$kernel, $sessionId, $token] = $this->session();

        $request = $this->post('/tamu', $sessionId, [
            'name' => 'Sari',
            'message' => 'Lewat header',
        ])->withHeader('X-CSRF-TOKEN', $token);

        $response = $kernel->handle($request);

        self::assertSame(303, $response->getStatusCode());
        self::assertCount(1, TestGuestbookController::$entries);
    }

    public function testUnknownPathReturns404Page(): void
    {
        $response = $this->kernel()->handle(new ServerRequest('GET', '/tidak-ada'));

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('Halaman tidak ditemukan', (string) $response->getBody());
    }

    public function testErrorsUseJsonWhenRequested(): void
    {
        $request = (new ServerRequest('GET', '/tidak-ada'))->withHeader('Accept', 'application/json');

        $response = $this->kernel()->handle($request);
        $payload = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame(404, $payload['error']['status']);
    }

    public function testWrongMethodReturns405WithAllowHeader(): void
    {
        $response = $this->kernel()->handle(new ServerRequest('GET', '/submit'));

        self::assertSame(405, $response->getStatusCode());
        self::assertStringContainsString('POST', $response->getHeaderLine('Allow'));
    }

    public function testUncaughtExceptionIsHiddenWhenDebugIsOff(): void
    {
        $kernel = $this->kernel(['debug' => false]);
        $response = $kernel->handle(new ServerRequest('GET', '/boom'));

        $body = (string) $response->getBody();

        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('detail rahasia', $body);
        self::assertStringNotContainsString('RuntimeException', $body);
        self::assertStringContainsString('Terjadi kesalahan', $body);
    }

    public function testUncaughtExceptionIsDetailedWhenDebugIsOn(): void
    {
        $response = $this->kernel(['debug' => true])->handle(new ServerRequest('GET', '/boom'));

        $body = (string) $response->getBody();

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('detail rahasia', $body);
        self::assertStringContainsString('RuntimeException', $body);
    }

    public function testErrorResponseKeepsTheLoggedStatusAndRequestId(): void
    {
        $base = $this->project();
        TempProject::writeConfig($base, 'http', [
            'middleware' => [RequestId::class, RequestLog::class, SecurityHeaders::class],
            'routes' => ['routes/web.php'],
        ]);

        $app = Application::create($base);
        $app->register(new HttpServiceProvider($app));
        $app->boot();
        $kernel = $app->container()->get(Kernel::class);

        $response = $kernel->handle(new ServerRequest('GET', '/tidak-ada'));

        self::assertSame(404, $response->getStatusCode());

        $requestId = $response->getHeaderLine('X-Request-ID');

        self::assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $requestId);

        $line = trim((string) file_get_contents($base . '/storage/logs/request.log'));

        self::assertStringContainsString('GET /tidak-ada status=404', $line);
        self::assertStringContainsString('request_id=' . $requestId, $line);
    }

    public function testGlobalMiddlewareErrorKeepsTheSameRequestIdInResponseAndLogs(): void
    {
        $base = $this->project();
        TempProject::writeConfig($base, 'http', [
            'middleware' => [RequestId::class, RequestLog::class, ThrowingMiddleware::class],
            'routes' => ['routes/web.php'],
        ]);

        $app = Application::create($base);
        $app->register(new HttpServiceProvider($app));
        $app->boot();
        $kernel = $app->container()->get(Kernel::class);

        $response = $kernel->handle(
            (new ServerRequest('GET', '/'))->withHeader(RequestId::HEADER, 'trace-12345678'),
        );

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('trace-12345678', $response->getHeaderLine(RequestId::HEADER));

        $requestLog = trim((string) file_get_contents($base . '/storage/logs/request.log'));
        $errorLog = trim((string) file_get_contents($base . '/storage/logs/app.log'));

        self::assertStringContainsString('status=500', $requestLog);
        self::assertStringContainsString('request_id=trace-12345678', $requestLog);
        self::assertStringContainsString('request_id=trace-12345678', $errorLog);
    }

    public function testSecurityHeadersArePresent(): void
    {
        $response = $this->kernel()->handle(new ServerRequest('GET', '/'));

        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        self::assertSame('strict-origin-when-cross-origin', $response->getHeaderLine('Referrer-Policy'));
    }

    public function testRouteMiddlewareRuns(): void
    {
        $response = $this->kernel()->handle(new ServerRequest('GET', '/blocked'));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('blocked', (string) $response->getBody());
    }

    /**
     * Boots a project and returns the kernel plus its container.
     *
     * @param array<string, mixed> $appConfig
     */
    private function kernel(array $appConfig = []): Kernel
    {
        $base = $this->project($appConfig);
        $app = Application::create($base);
        $app->register(new HttpServiceProvider($app));
        $app->boot();

        return $app->container()->get(Kernel::class);
    }

    /**
     * @return array{0: Kernel, 1: string, 2: string} kernel, session id, csrf token
     */
    private function session(): array
    {
        $kernel = $this->kernel();
        $response = $kernel->handle(new ServerRequest('GET', '/tamu'));

        $body = (string) $response->getBody();
        $cookie = $response->getHeaderLine('Set-Cookie');

        self::assertSame(1, preg_match('/smile_session=([a-f0-9]{40})/', $cookie, $cookieMatch));
        self::assertSame(1, preg_match('/name="_token" value="([a-f0-9]{64})"/', $body, $tokenMatch));

        return [$kernel, $cookieMatch[1], $tokenMatch[1]];
    }

    private function get(string $path, string $sessionId): ServerRequestInterface
    {
        return (new ServerRequest('GET', $path))->withCookieParams(['smile_session' => $sessionId]);
    }

    /**
     * @param array<string, string> $body
     */
    private function post(string $path, string $sessionId, array $body): ServerRequestInterface
    {
        return (new ServerRequest('POST', $path, ['Content-Type' => 'application/x-www-form-urlencoded']))
            ->withCookieParams(['smile_session' => $sessionId])
            ->withParsedBody($body);
    }

    /**
     * @param array<string, mixed> $appConfig
     */
    private function project(array $appConfig = []): string
    {
        $base = TempProject::create($appConfig);
        $this->temporary[] = $base;

        TempProject::writeConfig($base, 'http', [
            'middleware' => [StartSession::class, VerifyCsrfToken::class, SecurityHeaders::class],
            'routes' => ['routes/web.php'],
        ]);
        TempProject::writeConfig($base, 'session', [
            'driver' => 'array',
            'name' => 'smile_session',
            'lifetime' => 60,
            'path' => '/',
            'domain' => '',
            'secure' => null,
            'same_site' => 'Lax',
        ]);

        TempProject::writeFile($base, 'routes/web.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            use SmileCore\Routing\Router;
            use SmileCore\Tests\Support\Http\BlockingMiddleware;
            use SmileCore\Tests\Support\Http\TestGuestbookController;
            use SmileCore\Tests\Support\Http\TestHomeController;

            return function (Router $router): void {
                $router->get('/', [TestHomeController::class, 'index'])->name('home');
                $router->get('/tamu', [TestGuestbookController::class, 'index'])->name('guestbook.index');
                $router->post('/tamu', [TestGuestbookController::class, 'store'])->name('guestbook.store');
                $router->post('/submit', [TestGuestbookController::class, 'store'])->name('submit');
                $router->get('/boom', [TestGuestbookController::class, 'boom']);
                $router->get('/user/{id}', [TestGuestbookController::class, 'show'])->where('id', '\d+');
                $router->get('/blocked', [TestGuestbookController::class, 'show'])
                    ->middleware(BlockingMiddleware::class);
            };
            PHP);

        TempProject::writeFile($base, 'resources/views/layouts/test.php', <<<'PHP'
            <!doctype html>
            <html lang="id">
            <head><title><?= $this->e($this->section('title', 'Test')) ?></title></head>
            <body>
            <header>SmileCore</header>
            <main><?= $this->raw($content) ?></main>
            </body>
            </html>
            PHP);

        TempProject::writeFile($base, 'resources/views/home.php', <<<'PHP'
            <?php $this->layout('layouts.test'); ?>
            <?php $this->start('title'); ?>Beranda<?php $this->stop(); ?>
            <h1><?= $this->e($name) ?></h1>
            PHP);

        TempProject::writeFile($base, 'resources/views/guestbook/index.php', <<<'PHP'
            <?php $this->layout('layouts.test'); ?>
            <h1>Buku Tamu</h1>
            <form method="post" action="/tamu"><?= $this->raw($csrfField) ?></form>
            <ul>
            <?php foreach ($entries as $entry): ?>
                <li><?= $this->e($entry['name']) ?>: <?= $this->e($entry['message']) ?></li>
            <?php endforeach; ?>
            </ul>
            PHP);

        return $base;
    }
}
