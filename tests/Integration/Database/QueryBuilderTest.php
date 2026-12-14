<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use InvalidArgumentException;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Exception\SmileException;
use SmileCore\Tests\Support\Database\DatabaseTestCase;

final class QueryBuilderTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createBaseTables();
    }

    public function testInsertsReadsAndOrdersRows(): void
    {
        $users = $this->connection->table('test_users');

        $users->insert(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => '{}']);
        $users->insert(['name' => 'Sari', 'email' => 'sari@example.test', 'meta' => '{}']);

        $rows = $this->connection->table('test_users')->orderBy('id', 'desc')->get();

        self::assertCount(2, $rows);
        self::assertSame('Sari', $rows[0]['name']);
        self::assertSame('Budi', $rows[1]['name']);
    }

    public function testSupportsWhereOperatorsInNullAndBetween(): void
    {
        $users = $this->connection->table('test_users');
        $users->insert(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => '{}']);
        $users->insert(['name' => 'Sari', 'email' => 'sari@example.test', 'meta' => '{}']);

        self::assertCount(1, $this->connection->table('test_users')->where('name', 'Sari')->get());
        self::assertCount(2, $this->connection->table('test_users')->where('id', '>', 0)->get());
        self::assertCount(0, $this->connection->table('test_users')->whereNull('name')->get());
        self::assertCount(2, $this->connection->table('test_users')->whereNotNull('name')->get());
        self::assertCount(1, $this->connection->table('test_users')->whereIn('name', ['Budi'])->get());
        self::assertCount(2, $this->connection->table('test_users')->whereBetween('id', [1, 99])->get());
        self::assertCount(1, $this->connection->table('test_users')->limit(1)->offset(1)->get());
        self::assertCount(1, $this->connection->table('test_users')->whereNotIn('name', ['Budi'])->get());
        self::assertSame('Budi', $this->connection->table('test_users')->where('name', 'Budi')->value('name'));
        self::assertSame(['Budi', 'Sari'], $this->connection->table('test_users')->orderBy('id')->pluck('name'));
        self::assertSame(2, $this->connection->table('test_users')->count());
        self::assertTrue($this->connection->table('test_users')->where('name', 'Budi')->exists());
    }

    public function testEmptyWhereInMatchesNothing(): void
    {
        $this->connection->table('test_users')->insert(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => '{}']);

        self::assertCount(0, $this->connection->table('test_users')->whereIn('name', [])->get());
    }

    public function testValuesAreBoundNotInterpolated(): void
    {
        $this->connection->table('test_users')->insert(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => '{}']);

        $rows = $this->connection->table('test_users')
            ->where('name', "x' or '1'='1")
            ->get();

        self::assertSame([], $rows);
    }

    public function testUpdatesRows(): void
    {
        $id = $this->connection->table('test_users')->insertGetId([
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'meta' => '{}',
        ]);

        $affected = $this->connection->table('test_users')->where('id', $id)->update(['name' => 'Budi Baru']);

        self::assertSame(1, $affected);
        self::assertSame('Budi Baru', $this->connection->table('test_users')->where('id', $id)->value('name'));
    }

    public function testRejectsUpdateAndDeleteWithoutWhere(): void
    {
        $this->expectException(SmileException::class);

        $this->connection->table('test_users')->update(['name' => 'x']);
    }

    public function testRejectsDeleteWithoutWhere(): void
    {
        $this->expectException(SmileException::class);

        $this->connection->table('test_users')->delete();
    }

    public function testTruncateIsTheEscapeHatch(): void
    {
        $this->connection->table('test_users')->insert(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => '{}']);

        $this->connection->table('test_users')->truncate();

        self::assertSame(0, $this->connection->table('test_users')->count());
    }

    public function testQueryCountTracksExecutedStatements(): void
    {
        $this->connection->resetQueryCount();
        $this->connection->table('test_users')->insert(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => '{}']);
        $this->connection->table('test_users')->get();

        self::assertSame(2, $this->connection->queryCount());
    }

    public function testQueryLogRecordsSqlAndBindings(): void
    {
        $this->connection->enableQueryLog();
        $this->connection->table('test_users')->where('name', 'Budi')->get();

        $log = $this->connection->queryLog();

        self::assertCount(1, $log);
        self::assertStringContainsString('select * from `test_users`', $log[0]['sql']);
        self::assertSame(['Budi'], $log[0]['bindings']);

        $this->connection->disableQueryLog();
    }

    public function testRejectsInvalidIdentifiers(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->schema->create('bad table', static function (Blueprint $table): void {
            $table->id();
        });
    }

    public function testUnsupportedDriverIsRejected(): void
    {
        $connection = new \SmileCore\Database\Connection\Connection(['driver' => 'pgsql', 'database' => 'x'], 'pgsql');

        $this->expectException(SmileException::class);
        $this->expectExceptionMessageMatches('/tidak didukung/');

        $connection->pdo();
    }
}
