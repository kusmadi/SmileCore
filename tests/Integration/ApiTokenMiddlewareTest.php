<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Api\ApiServiceProvider;
use SmileCore\Auth\Api\ApiTokenStore;
use SmileCore\Auth\AuthServiceProvider;
use SmileCore\Auth\User;
use SmileCore\Cache\CacheServiceProvider;
use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Http\Kernel;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;

/**
 * Covers the `api.middleware` route: token auth for every `/api/<versi>` route, one rate
 * limit budget per token, and each token resolving to its own user.
 */
final class ApiTokenMiddlewareTest extends DatabaseTestCase
{
    private string $base = '';

    private Kernel $kernel;

    private ApiTokenStore $tokens;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema->dropIfExists('api_middleware_tokens');
        $this->schema->dropIfExists('api_middleware_users');

        $this->schema->create('api_middleware_users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('email', 120)->unique();
            $table->string('password', 255);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        $this->schema->create('api_middleware_tokens', static function (Blueprint $table): void {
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
        TempProject::writeConfig($this->base, 'cache', [
            'default' => 'array',
            'stores' => ['array' => ['driver' => 'array']],
        ]);
        TempProject::writeConfig($this->base, 'http', ['middleware' => [], 'routes' => []]);
        TempProject::writeConfig($this->base, 'api', [
            'default_version' => 'v1',
            'versions' => ['v1' => ['routes' => ['routes/api.php']]],
            'middleware' => ['auth.api', 'throttle.api'],
        ]);
        TempProject::writeConfig($this->base, 'auth', [
            'model' => ApiMiddlewareTestUser::class,
            'tokens' => [
                'table' => 'api_middleware_tokens',
                'touch_interval' => 60,
                'rate_limit' => 2,
                'rate_limit_window' => 1,
            ],
            'login' => ['max_attempts' => 5, 'decay_minutes' => 15],
            'password' => ['min_length' => 10],
            'reset' => ['expires_minutes' => 60],
            'redirects' => ['login' => '/login', 'home' => '/'],
        ]);
        TempProject::writeFile($this->base, 'routes/api.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            use Psr\Http\Message\ResponseInterface;
            use Psr\Http\Message\ServerRequestInterface;
            use SmileCore\Api\ApiException;
            use SmileCore\Api\ApiResponse;
            use SmileCore\Auth\Api\ApiToken;
            use SmileCore\Auth\User;
            use SmileCore\Routing\Router;

            return function (Router $router): void {
                $router->get('/me', static function (ServerRequestInterface $request): ResponseInterface {
                    $user = $request->getAttribute(ApiToken::USER_ATTRIBUTE);

                    if (!$user instanceof User) {
                        throw ApiException::unauthorized();
                    }

                    return ApiResponse::data(['id' => (int) $user->getKey()]);
                })->name('me');
            };
            PHP);

        $app = Application::create($this->base);
        $app->register(new DatabaseServiceProvider($app));
        $app->register(new CacheServiceProvider($app));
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
        $this->schema->dropIfExists('api_middleware_tokens');
        $this->schema->dropIfExists('api_middleware_users');
        TempProject::remove($this->base);

        parent::tearDown();
    }

    public function testApiMiddlewareRequiresABearerToken(): void
    {
        $response = $this->kernel->handle(new ServerRequest('GET', '/api/v1/me'));
        $payload = $this->payload($response);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('unauthorized', $payload['error']['code']);
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testEachTokenResolvesItsOwnUserAndHasItsOwnBudget(): void
    {
        $budi = $this->tokens->issue($this->createUser('budi@example.test'), 'budi');
        $sari = $this->tokens->issue($this->createUser('sari@example.test'), 'sari');

        self::assertSame(1, $this->userId($this->kernel->handle($this->request($budi->plainText))));
        self::assertSame(2, $this->userId($this->kernel->handle($this->request($sari->plainText))));

        // Budget token Budi: 2 request. Request kedua masih lolos, ketiga kena 429.
        self::assertSame(200, $this->kernel->handle($this->request($budi->plainText))->getStatusCode());
        $limited = $this->kernel->handle($this->request($budi->plainText));
        $payload = $this->payload($limited);

        self::assertSame(429, $limited->getStatusCode());
        self::assertSame('too_many_requests', $payload['error']['code']);
        self::assertSame('2', $limited->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('0', $limited->getHeaderLine('X-RateLimit-Remaining'));
        self::assertNotSame('', $limited->getHeaderLine('Retry-After'));

        // Token Sari punya kuota sendiri: request pertamanya sudah terpakai, kedua masih lolos.
        self::assertSame(200, $this->kernel->handle($this->request($sari->plainText))->getStatusCode());
    }

    private function userId(ResponseInterface $response): int
    {
        self::assertSame(200, $response->getStatusCode());

        return (int) $this->payload($response)['data']['id'];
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

    private function createUser(string $email): int
    {
        $now = gmdate('Y-m-d H:i:s');

        return $this->connection->table('api_middleware_users')->insertGetId([
            'name' => 'User',
            'email' => $email,
            'password' => 'x',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

final class ApiMiddlewareTestUser extends User
{
    protected string $table = 'api_middleware_users';
}
