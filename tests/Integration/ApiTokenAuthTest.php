<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Api\ApiException;
use SmileCore\Auth\Api\ApiToken;
use SmileCore\Auth\Api\ApiTokenStore;
use SmileCore\Auth\Middleware\ApiAuthenticate;
use SmileCore\Auth\User;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Http\Response;
use SmileCore\Tests\Support\Database\DatabaseTestCase;

final class ApiTokenAuthTest extends DatabaseTestCase
{
    private ApiTokenStore $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema->dropIfExists('api_tokens');
        $this->schema->dropIfExists('api_token_users');

        $this->schema->create('api_tokens', static function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('user_id')->index();
            $table->string('name', 120)->default('api');
            $table->string('token_hash', 64)->unique();
            $table->text('abilities');
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('expires_at')->nullable()->index();
            $table->timestamps();
        });

        $this->schema->create('api_token_users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('email', 120)->unique();
            $table->string('password', 255);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        $this->store = new ApiTokenStore($this->connection);
    }

    protected function tearDown(): void
    {
        $this->schema->dropIfExists('api_tokens');
        $this->schema->dropIfExists('api_token_users');

        parent::tearDown();
    }

    public function testIssuedTokenIsStoredAsAHashAndCanBeResolved(): void
    {
        $this->createUser('Budi', 'budi@example.test');
        $issued = $this->store->issue(1, 'Mobile app', ['students.read'], 30);

        self::assertStringStartsWith(ApiTokenStore::PREFIX, $issued->plainText);
        self::assertSame(64 + strlen(ApiTokenStore::PREFIX), strlen($issued->plainText));

        $row = $this->connection->table('api_tokens')->where('id', $issued->token->id)->first();
        self::assertIsArray($row);
        self::assertSame(hash('sha256', $issued->plainText), $row['token_hash']);
        self::assertNotSame($issued->plainText, $row['token_hash']);

        $found = $this->store->find($issued->plainText);

        self::assertNotNull($found);
        self::assertSame(1, $found->userId);
        self::assertSame('Mobile app', $found->name);
        self::assertTrue($found->can('students.read'));
        self::assertFalse($found->can('students.write'));
        self::assertNotNull($this->connection->table('api_tokens')->where('id', $found->id)->value('last_used_at'));
    }

    public function testLookupTouchesLastUsedAtAtMostOncePerInterval(): void
    {
        $this->createUser('Budi', 'budi@example.test');
        $issued = $this->store->issue(1, 'mobile');

        self::assertNotNull($this->store->find($issued->plainText));

        $recent = gmdate('Y-m-d H:i:s', time() - 30);
        $this->connection->table('api_tokens')->where('id', $issued->token->id)->update(['last_used_at' => $recent]);

        self::assertNotNull($this->store->find($issued->plainText));
        self::assertSame($recent, $this->connection->table('api_tokens')->where('id', $issued->token->id)->value('last_used_at'));

        $stale = gmdate('Y-m-d H:i:s', time() - 120);
        $this->connection->table('api_tokens')->where('id', $issued->token->id)->update(['last_used_at' => $stale]);

        self::assertNotNull($this->store->find($issued->plainText));
        self::assertNotSame($stale, $this->connection->table('api_tokens')->where('id', $issued->token->id)->value('last_used_at'));
    }

    public function testZeroIntervalTouchesLastUsedAtOnEveryLookup(): void
    {
        $this->createUser('Budi', 'budi@example.test');
        $store = new ApiTokenStore($this->connection, 'api_tokens', 0);
        $issued = $store->issue(1, 'mobile');
        $recent = gmdate('Y-m-d H:i:s', time() - 30);
        $this->connection->table('api_tokens')->where('id', $issued->token->id)->update(['last_used_at' => $recent]);

        self::assertNotNull($store->find($issued->plainText));
        self::assertNotSame($recent, $this->connection->table('api_tokens')->where('id', $issued->token->id)->value('last_used_at'));
    }

    public function testUnknownAndExpiredTokensAreRejected(): void
    {
        $this->createUser('Budi', 'budi@example.test');

        self::assertNull($this->store->find('smile_' . str_repeat('a', 64)));
        self::assertNull($this->store->find('bukan-token'));

        $issued = $this->store->issue(1, 'web', ['*'], 1);
        $this->connection->table('api_tokens')
            ->where('id', $issued->token->id)
            ->update(['expires_at' => gmdate('Y-m-d H:i:s', time() - 60)]);

        self::assertNull($this->store->find($issued->plainText));
    }

    public function testEmptyAbilitiesAreRejectedInsteadOfGrantingWildcard(): void
    {
        $this->createUser('Budi', 'budi@example.test');
        $issued = $this->store->issue(1, 'mobile', ['students.read']);

        $this->connection->table('api_tokens')->where('id', $issued->token->id)->update(['abilities' => '[]']);

        $found = $this->store->find($issued->plainText);

        self::assertNotNull($found);
        self::assertSame([], $found->abilities);
        self::assertFalse($found->can('students.read'));
        self::assertFalse($found->can('*'));
    }

    public function testRevokeIsScopedToTheOwner(): void
    {
        $issued = $this->store->issue(1, 'web');

        self::assertFalse($this->store->revoke($issued->token->id, 2));
        self::assertNotNull($this->store->find($issued->plainText));
        self::assertTrue($this->store->revoke($issued->token->id, 1));
        self::assertNull($this->store->find($issued->plainText));
        self::assertFalse($this->store->revoke($issued->token->id, 1));
    }

    public function testMiddlewareExposesUserAndChecksAbility(): void
    {
        $userId = $this->createUser('Budi', 'budi@example.test');
        $issued = $this->store->issue($userId, 'mobile', ['students.read']);

        $handler = $this->handler();
        $response = $this->middleware()->withArgument('students.read')->process(
            $this->request($issued->plainText),
            $handler,
        );

        self::assertSame(204, $response->getStatusCode());
        self::assertInstanceOf(ApiToken::class, $handler->request?->getAttribute(ApiToken::ATTRIBUTE));
        self::assertInstanceOf(ApiTokenTestUser::class, $handler->request?->getAttribute(ApiToken::USER_ATTRIBUTE));
    }

    public function testMiddlewareRejectsMissingInvalidAndUnauthorizedTokens(): void
    {
        $this->createUser('Budi', 'budi@example.test');
        $issued = $this->store->issue(1, 'mobile', ['students.read']);

        $this->assertApiError(401, 'unauthorized', fn () => $this->middleware()->process(
            new ServerRequest('GET', '/api/v1/me'),
            $this->handler(),
        ));

        $this->assertApiError(401, 'unauthorized', fn () => $this->middleware()->process(
            $this->request('smile_' . str_repeat('b', 64)),
            $this->handler(),
        ));

        $this->assertApiError(403, 'forbidden', fn () => $this->middleware()->withArgument('students.write')->process(
            $this->request($issued->plainText),
            $this->handler(),
        ));

        $this->connection->table('api_token_users')->where('id', 1)->update(['status' => 'suspended']);

        $this->assertApiError(401, 'unauthorized', fn () => $this->middleware()->process(
            $this->request($issued->plainText),
            $this->handler(),
        ));
    }

    private function middleware(): ApiAuthenticate
    {
        return new ApiAuthenticate($this->store, ApiTokenTestUser::class);
    }

    private function request(string $token): ServerRequestInterface
    {
        return (new ServerRequest('GET', '/api/v1/me'))
            ->withHeader('Authorization', 'Bearer ' . $token);
    }

    private function handler(): object
    {
        return new class () implements RequestHandlerInterface {
            public ?ServerRequestInterface $request = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return Response::noContent();
            }
        };
    }

    private function assertApiError(int $status, string $code, callable $call): void
    {
        try {
            $call();
        } catch (ApiException $exception) {
            self::assertSame($status, $exception->status);
            self::assertSame($code, $exception->errorCode);

            return;
        }

        self::fail(sprintf('Diharapkan ApiException %d/%s.', $status, $code));
    }

    private function createUser(string $name, string $email): int
    {
        return $this->connection->table('api_token_users')->insertGetId([
            'name' => $name,
            'email' => $email,
            'password' => 'x',
            'status' => 'active',
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}

final class ApiTokenTestUser extends User
{
    protected string $table = 'api_token_users';
}
