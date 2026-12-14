<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Database\Exception\ModelNotFoundException;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\Database\TestUser;

final class ModelTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createBaseTables();
    }

    public function testCreatePersistsAndFillsKeyAndTimestamps(): void
    {
        $user = TestUser::create(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => ['a' => 1]])->refresh();

        self::assertTrue($user->exists());
        self::assertIsInt($user->getKey());
        self::assertSame('Budi', $user->name);
        self::assertNotNull($user->created_at);
        self::assertSame(['a' => 1], $user->meta);
        self::assertTrue($user->active);
        self::assertSame(1, TestUser::query()->count());
    }

    public function testFindAndFindOrFail(): void
    {
        $user = TestUser::create(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => []]);

        $found = TestUser::find($user->getKey());

        self::assertInstanceOf(TestUser::class, $found);
        self::assertSame('Budi', $found->name);
        self::assertNull(TestUser::find(999999));

        $this->expectException(ModelNotFoundException::class);
        TestUser::findOrFail(999999);
    }

    public function testMassAssignmentOnlyAcceptsFillable(): void
    {
        $user = new TestUser(['name' => 'Budi', 'is_admin' => true]);

        self::assertSame('Budi', $user->name);
        self::assertNull($user->is_admin);
    }

    public function testUpdateAndRefreshAndDelete(): void
    {
        $user = TestUser::create(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => []]);

        self::assertTrue($user->update(['name' => 'Budi Baru']));
        self::assertSame('Budi Baru', TestUser::find($user->getKey())?->name);

        $this->connection->table('test_users')->where('id', $user->getKey())->update(['name' => 'Diubah Langsung']);
        self::assertSame('Budi Baru', $user->name);
        self::assertSame('Diubah Langsung', $user->refresh()->name);

        self::assertTrue($user->delete());
        self::assertFalse($user->exists());
        self::assertNull(TestUser::find($user->getKey()));
        self::assertFalse($user->delete());
    }

    public function testToArraySerialisesDatesAndCasts(): void
    {
        $user = TestUser::create(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => ['k' => 'v']])->refresh();
        $array = $user->toArray();

        self::assertSame('Budi', $array['name']);
        self::assertSame(['k' => 'v'], $array['meta']);
        self::assertTrue($array['active']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $array['created_at']);
        self::assertArrayNotHasKey('is_admin', $array);
    }

    public function testQueryBuilderWrapsConditionsAndEagerLoadNames(): void
    {
        TestUser::create(['name' => 'Budi', 'email' => 'budi@example.test', 'meta' => []]);
        TestUser::create(['name' => 'Sari', 'email' => 'sari@example.test', 'meta' => []]);

        $users = TestUser::query()->where('name', 'Sari')->limit(5)->get();

        self::assertCount(1, $users);
        self::assertSame('Sari', $users->first()?->name);
        self::assertTrue(TestUser::query()->where('name', 'Sari')->exists());
        self::assertSame(2, TestUser::query()->count());
    }

    public function testModelWithoutConnectionResolverFailsLoudly(): void
    {
        TestUser::setConnectionResolver(static fn (?string $name = null): never => throw new \SmileCore\Exception\SmileException('resolver test'));

        $this->expectException(\SmileCore\Exception\SmileException::class);

        TestUser::query();
    }
}
