<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use InvalidArgumentException;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Tests\Support\Database\DatabaseTestCase;

/**
 * `Schema::createIndex()` is the only path that adds an index to a table that already
 * exists, so it must create the index, report whether it did, and never duplicate it.
 */
final class SchemaIndexTest extends DatabaseTestCase
{
    private const TABLE = 'index_probe';

    private const INDEX = 'index_probe_email_ip_success_created_at_index';

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection->pdo();
        $this->schema->dropIfExists(self::TABLE);
        $this->schema->create(self::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190);
            $table->string('ip', 45);
            $table->boolean('success')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        $this->schema->dropIfExists(self::TABLE);

        parent::tearDown();
    }

    public function testCreateIndexBuildsACompositeIndexInColumnOrder(): void
    {
        self::assertTrue($this->schema->createIndex(self::TABLE, ['email', 'ip', 'success', 'created_at']));
        self::assertSame(['email', 'ip', 'success', 'created_at'], $this->indexColumns(self::INDEX));
    }

    public function testCreateIndexIsIdempotent(): void
    {
        self::assertTrue($this->schema->createIndex(self::TABLE, 'created_at'));
        self::assertFalse($this->schema->createIndex(self::TABLE, 'created_at'));
        self::assertSame(['created_at'], $this->indexColumns('index_probe_created_at_index'));
    }

    public function testCreateIndexUsesACustomName(): void
    {
        self::assertTrue($this->schema->createIndex(self::TABLE, ['email', 'ip'], 'probe_throttle'));
        self::assertSame(['email', 'ip'], $this->indexColumns('probe_throttle'));
    }

    public function testMissingTableReturnsFalseInsteadOfThrowing(): void
    {
        self::assertFalse($this->schema->createIndex('table_yang_tidak_ada', 'created_at'));
    }

    public function testInvalidIdentifierIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->schema->createIndex(self::TABLE, 'created_at`; drop table users; --');
    }

    public function testEmptyColumnListIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->schema->createIndex(self::TABLE, []);
    }

    /**
     * @return list<string>
     */
    private function indexColumns(string $index): array
    {
        $rows = $this->connection->select(
            'select column_name as name from information_schema.statistics where table_schema = ? and table_name = ? and index_name = ? order by seq_in_index',
            [$this->connection->database(), self::TABLE, $index],
        );

        return array_values(array_map(static fn (array $row): string => (string) $row['name'], $rows));
    }
}
