<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use SmileCore\Api\ApiServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Http\Kernel;
use SmileCore\Tests\Support\TempProject;

final class ApiEngineTest extends TestCase
{
    private string $base = '';

    private Kernel $kernel;

    protected function setUp(): void
    {
        $this->base = TempProject::create(['debug' => false]);
        TempProject::writeConfig($this->base, 'http', ['middleware' => [], 'routes' => []]);
        TempProject::writeConfig($this->base, 'api', [
            'default_version' => 'v1',
            'versions' => [
                'v1' => ['routes' => ['routes/api.php']],
                'v0' => [
                    'routes' => ['routes/api.php'],
                    'deprecated' => true,
                    'sunset' => 'Wed, 31 Dec 2027 23:59:59 GMT',
                ],
            ],
            'middleware' => [],
            'openapi' => ['title' => 'Test API'],
        ]);

        TempProject::writeFile($this->base, 'routes/api.php', <<<'PHP'
<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use SmileCore\Api\ApiException;
use SmileCore\Api\ApiResponse;
use SmileCore\Routing\Router;
use SmileCore\Validation\ValidationException;

return function (Router $router): void {
    $router->get('/health', static fn (): ResponseInterface => ApiResponse::data(['status' => 'ok']))->name('health');

    $router->post('/things', static function (): ResponseInterface {
        throw ValidationException::withErrors(['name' => ['Nama wajib diisi.']]);
    })->name('things.store');

    $router->get('/teapot', static function (): ResponseInterface {
        throw new ApiException('teapot', 'Tidak bisa', 418, ['reason' => 'test']);
    })->name('teapot');

    $router->get('/fail', static function (): ResponseInterface {
        throw new RuntimeException('pesan rahasia internal');
    })->name('fail');
};
PHP);

        $app = Application::create($this->base);
        $app->register(new HttpServiceProvider($app));
        $app->register(new ApiServiceProvider($app));
        $app->boot();

        $kernel = $app->container()->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);
        $this->kernel = $kernel;
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testHealthReturnsVersionedEnvelope(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v1/health'));
        $payload = $this->payload($response);
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('v1', $response->getHeaderLine('X-API-Version'));
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame('ok', $payload['data']['status']);
        self::assertStringNotContainsString('meta', $body);
    }

    public function testDeprecatedVersionSendsSunsetHeaders(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v0/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('v0', $response->getHeaderLine('X-API-Version'));
        self::assertSame('true', $response->getHeaderLine('Deprecation'));
        self::assertSame('Wed, 31 Dec 2027 23:59:59 GMT', $response->getHeaderLine('Sunset'));
    }

    public function testValidationErrorsUseTheApiEnvelope(): void
    {
        $response = $this->kernel->handle(new ServerRequest('POST', '/api/v1/things'));
        $payload = $this->payload($response);
        $requestId = $response->getHeaderLine('X-Request-ID');

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('validation_failed', $payload['error']['code']);
        self::assertSame('Nama wajib diisi.', $payload['error']['details']['name'][0]);
        self::assertNotSame('', $requestId);
        self::assertSame($requestId, $payload['error']['request_id']);
    }

    public function testApiExceptionKeepsItsCodeAndDetails(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v1/teapot'));
        $payload = $this->payload($response);

        self::assertSame(418, $response->getStatusCode());
        self::assertSame('teapot', $payload['error']['code']);
        self::assertSame('test', $payload['error']['details']['reason']);
    }

    public function testUnknownApiPathReturnsConsistentNotFoundError(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v1/tidak-ada'));
        $payload = $this->payload($response);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('not_found', $payload['error']['code']);
        self::assertIsString($payload['error']['request_id']);
    }

    public function testUncaughtExceptionIsHiddenFromApiClients(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v1/fail'));
        $payload = $this->payload($response);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('http_error', $payload['error']['code']);
        self::assertStringNotContainsString('pesan rahasia internal', (string) $response->getBody());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(\Psr\Http\Message\ResponseInterface $response): array
    {
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded);

        return $decoded;
    }
}
