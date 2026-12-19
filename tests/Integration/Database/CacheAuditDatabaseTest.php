<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Audit\AuditLogger;
use SmileCore\Audit\DatabaseAuditStore;
use SmileCore\Cache\Cache;
use SmileCore\Cache\DatabaseStore;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Tests\Support\Database\DatabaseTestCase;

/**
 * Verifies the database-backed cache and audit drivers against real MySQL, including their
 * documented schema, so `cache.default=database` and `audit.driver=database` are not
 * theoretical options.
 */
final class CacheAuditDatabaseTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->schema->dropIfExists('cache');
        $this->schema->dropIfExists('audit_logs');

        $this->schema->create('cache', static function (Blueprint $table): void {
            $table->string('key', 191)->primary();
            $table->text('value');
            $table->bigInteger('expires_at')->nullable();
        });

        $this->schema->create('audit_logs', static function (Blueprint $table): void {
            $table->id();
            $table->string('actor', 120)->nullable();
            $table->string('action', 120);
            $table->string('resource', 191)->nullable();
            $table->string('result', 20);
            $table->string('ip', 45)->nullable();
            $table->text('metadata');
            $table->string('created_at', 40);
        });
    }

    protected function tearDown(): void
    {
        $this->schema->dropIfExists('cache');
        $this->schema->dropIfExists('audit_logs');

        parent::tearDown();
    }

    public function testDatabaseCacheRoundTripExpiryAndFlush(): void
    {
        $cache = new Cache(new DatabaseStore($this->connection), 'test');

        $cache->put('profile', ['name' => 'Budi'], 60);
        self::assertSame(['name' => 'Budi'], $cache->get('profile'));
        self::assertTrue($cache->has('profile'));

        $cache->put('gone', 'value', 60);
        $this->connection->table('cache')->where('expires_at', '>', 0)->update(['expires_at' => time() - 1]);
        self::assertNull($cache->get('gone'));
        self::assertSame(1, $this->connection->table('cache')->where('expires_at', '<', time())->count(), 'Entri yang dibaca harus dihapus.');

        $cache->put('keep', 'value', 60);
        $cache->flush();
        self::assertSame(0, $this->connection->table('cache')->count());
    }

    public function testDatabaseCacheCountsFixedWindowHits(): void
    {
        $cache = new Cache(new DatabaseStore($this->connection), 'test');

        $first = $cache->incrementWindow('window', 60);
        $second = $cache->incrementWindow('window', 60);

        self::assertSame(1, $first['attempts']);
        self::assertSame(2, $second['attempts']);
        self::assertSame($first['resetAt'], $second['resetAt']);
        self::assertGreaterThan(time(), $first['resetAt']);

        $this->connection->table('cache')->where('key', '!=', '')->update(['expires_at' => time() - 1]);

        self::assertSame(1, $cache->incrementWindow('window', 60)['attempts']);
    }

    public function testNullValueIsCached(): void
    {
        $cache = new Cache(new DatabaseStore($this->connection), 'test');
        $cache->put('null', null, 60);

        self::assertTrue($cache->has('null'));
        self::assertNull($cache->get('null', 'fallback'));
    }

    public function testDatabaseAuditStorePersistsRedactedEntry(): void
    {
        $logger = new AuditLogger(new DatabaseAuditStore($this->connection));

        $logger->record('user.login', 'user:1', ['password' => 'secret', 'ok' => true], 'success', 'user:1', '192.0.2.9');

        $row = $this->connection->table('audit_logs')->where('action', 'user.login')->first();

        self::assertNotNull($row);
        self::assertSame('user:1', $row['actor']);
        self::assertSame('success', $row['result']);
        self::assertSame('192.0.2.9', $row['ip']);

        /** @var array<string, mixed> $metadata */
        $metadata = json_decode((string) $row['metadata'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('[redacted]', $metadata['password']);
        self::assertTrue($metadata['ok']);
        self::assertStringNotContainsString('secret', (string) $row['metadata']);
    }
}
