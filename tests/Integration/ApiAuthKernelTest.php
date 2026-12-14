<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Api\ApiServiceProvider;
use SmileCore\Auth\Api\ApiTokenStore;
use SmileCore\Auth\AuthServiceProvider;
use SmileCore\Auth\User;
use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Http\Kernel;
use SmileCore\Http\Middleware\StartSession;
use SmileCore\Http\Middleware\VerifyCsrfToken;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;

/**
 * Boots a real kernel with a DB-backed `auth.api` route, so the 401/403 the middleware
 * throws are verified through ExceptionRenderer as an API client sees them. The global
 * stack includes CSRF, so the Bearer bypass is exercised too.
 */
final class ApiAuthKernelTest extends DatabaseTestCase
{
    private string $base = '';

    private Kernel $kernel;

    private ApiTokenStore $tokens;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema->dropIfExists('api_kernel_tokens');
        $this->schema->dropIfExists('api_kernel_users');

        $this->schema->create('api_kernel_users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('email', 120)->unique();
            $table->string('password', 255);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        $this->schema->create('api_kernel_tokens', static function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('user_id')->index();
            $table->string('name', 120)->default('api');
            $table->string('token_hash', 64)->unique();
            $table->text('abilities');
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('expires_at')->nullable()->index();
            $table->timestamps();
        });

        $this->base = TempProject::create(['debug' => false]);
        TempProject::writeConfig($this->base, 'database', [
            'default' => 'mysql',
            'connections' => ['mysql' => self::databaseConfig()],
        ]);
        TempProject::writeConfig($this->base, 'http', [
            'middleware' => [StartSession::class, VerifyCsrfToken::class],
            'routes' => [],
        ]);
        TempProject::writeConfig($this->base, 'session', [
            'driver' => 'array',
            'name' => 'smile_session',
            'path' => '/',
            'lifetime' => 60,
            'same_site' => 'Lax',
            'http_only' => true,
            'secure' => false,
        ]);
        TempProject::writeConfig($this->base, 'api', [
            'default_version' => 'v1',
            'versions' => ['v1' => ['routes' => ['routes/api.php']]],
            'middleware' => [],
        ]);
        TempProject::writeConfig($this->base, 'auth', [
            'model' => ApiKernelTestUser::class,
            'tokens' => ['table' => 'api_kernel_tokens', 'touch_interval' => 60],
            'login' => ['max_attempts' => 5, 'decay_minutes' => 15],
            'password' => ['min_length' => 10],
            'reset' => ['expires_minutes' => 60],
            'redirects' => ['login' => '/login', 'home' => '/'],
        ]);
        TempProject::writeFile($this->base, 'routes/api.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            use Psr\Http\Message\ResponseInterface;
            use SmileCore\Api\ApiResponse;
            use SmileCore\Routing\Router;

            return function (Router $router): void {
                $router->get('/me', static fn (): ResponseInterface => ApiResponse::data(['id' => 1]))
                    ->middleware('auth.api:students.read');

                $router->post('/students', static fn (): ResponseInterface => ApiResponse::created(['id' => 1]))
                    ->middleware('auth.api:students.write');
            };
            PHP);

        $app = Application::create($this->base);
        $app->register(new DatabaseServiceProvider($app));
        $app->register(new HttpServiceProvider($app));
        $app->register(new ApiServiceProvider($app));
        $app->register(new AuthServiceProvider($app));
        $app->boot();

        $kernel = $app->container()->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);
        $this->kernel = $kernel;

        $store = $app->container()->get(ApiTokenStore::class);
        self::assertInstanceOf(ApiTokenStore::class, $store);
        $this->tokens = $store;
    }

    protected function tearDown(): void
    {
        $this->schema->dropIfExists('api_kernel_tokens');
        $this->schema->dropIfExists('api_kernel_users');
        TempProject::remove($this->base);

        parent::tearDown();
    }

    public function testMissingTokenReturnsUnauthorizedEnvelope(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v1/me'));

        $this->assertEnvelope($response, 401, 'unauthorized');
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testInvalidTokenReturnsUnauthorizedEnvelope(): void
    {
        $response = $this->kernel->handle($this->request('smile_' . str_repeat('b', 64)));

        $this->assertEnvelope($response, 401, 'unauthorized');
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testExpiredTokenReturnsUnauthorizedEnvelope(): void
    {
        $userId = $this->createUser();
        $issued = $this->tokens->issue($userId, 'mobile', ['students.read']);
        $this->connection->table('api_kernel_tokens')
            ->where('id', $issued->token->id)
            ->update(['expires_at' => gmdate('Y-m-d H:i:s', time() - 60)]);

        $this->assertEnvelope($this->kernel->handle($this->request($issued->plainText)), 401, 'unauthorized');
    }

    public function testTokenWithoutTheAbilityReturnsForbiddenEnvelope(): void
    {
        $issued = $this->tokens->issue($this->createUser(), 'mobile', ['students.write']);

        $this->assertEnvelope($this->kernel->handle($this->request($issued->plainText)), 403, 'forbidden');
    }

    public function testTokenWithTheAbilityReachesTheController(): void
    {
        $issued = $this->tokens->issue($this->createUser(), 'mobile', ['students.read']);

        $response = $this->kernel->handle($this->request($issued->plainText));
        $payload = $this->payload($response);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(1, $payload['data']['id']);
        self::assertArrayNotHasKey('error', $payload);
    }

    private function assertEnvelope(ResponseInterface $response, int $status, string $code): void
    {
        $payload = $this->payload($response);

        self::assertSame($status, $response->getStatusCode());
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame($code, $payload['error']['code']);
        self::assertIsString($payload['error']['message']);
        self::assertNotSame('', $payload['error']['request_id']);
        self::assertSame($response->getHeaderLine('X-Request-ID'), $payload['error']['request_id']);
        self::assertArrayNotHasKey('data', $payload);
    }

    public function testBearerPostBypassesCsrfOnAnAuthApiRoute(): void
    {
        $issued = $this->tokens->issue($this->createUser(), 'mobile', ['students.write']);

        $response = $this->kernel->handle($this->post($issued->plainText));
        $payload = $this->payload($response);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame(1, $payload['data']['id']);
    }

    public function testTheSamePostWithoutBearerIsRejectedByCsrf(): void
    {
        $response = $this->kernel->handle((new ServerRequest('POST', '/api/v1/students'))->withParsedBody([]));

        self::assertSame(403, $response->getStatusCode());
        self::assertStringContainsString('Token CSRF tidak valid', (string) $response->getBody());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ResponseInterface $response): array
    {
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded);

        return $decoded;
    }

    private function request(string $token): ServerRequest
    {
        return (new ServerRequest('GET', '/api/v1/me'))
            ->withHeader('Authorization', 'Bearer ' . $token);
    }

    private function post(string $token): ServerRequest
    {
        return (new ServerRequest('POST', '/api/v1/students'))
            ->withHeader('Authorization', 'Bearer ' . $token)
            ->withParsedBody([]);
    }

    private function createUser(): int
    {
        $now = gmdate('Y-m-d H:i:s');

        return $this->connection->table('api_kernel_users')->insertGetId([
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'password' => 'x',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

final class ApiKernelTestUser extends User
{
    protected string $table = 'api_kernel_users';
}
