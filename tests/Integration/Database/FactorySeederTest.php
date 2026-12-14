<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Container\Container;
use SmileCore\Database\Seeder\SeederRunner;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\Database\TestUser;
use SmileCore\Tests\Support\Database\TestUserSeeder;

final class FactorySeederTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createBaseTables();
    }

    public function testFactoryMakesAndOverridesAttributes(): void
    {
        $factory = new \SmileCore\Tests\Support\Database\TestUserFactory();

        $row = $factory->make(['name' => 'Tetap']);

        self::assertSame('Tetap', $row['name']);
        self::assertArrayHasKey('email', $row);
        self::assertSame('test_users', $factory->tableName());
    }

    public function testFactoryCreatesRows(): void
    {
        $factory = new \SmileCore\Tests\Support\Database\TestUserFactory();

        $row = $factory->create(['name' => 'Budi']);
        $rows = $factory->createMany(2);

        self::assertIsInt($row['id']);
        self::assertCount(2, $rows);
        self::assertSame(3, TestUser::query()->count());
        self::assertSame('Budi', TestUser::find($row['id'])?->name);
    }

    public function testSeederRunnerResolvesThroughTheContainer(): void
    {
        $container = new Container();
        $container->instance(SeederRunner::class, new SeederRunner($container));

        $container->get(SeederRunner::class)->run(TestUserSeeder::class);

        self::assertSame(2, TestUser::query()->count());
        self::assertSame(['source' => 'seeder'], TestUser::query()->where('name', 'Budi')->first()?->meta);
    }

    public function testSeederRunnerRejectsUnknownClass(): void
    {
        $container = new Container();

        $this->expectException(\SmileCore\Exception\SmileException::class);

        (new SeederRunner($container))->run('Database\\Seeders\\TidakAdaSeeder');
    }
}
