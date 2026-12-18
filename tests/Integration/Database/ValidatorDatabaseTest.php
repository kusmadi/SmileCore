<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Validation\Validator;

final class ValidatorDatabaseTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createBaseTables();
        $this->connection->table('test_users')->insert([
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'active' => 1,
            'meta' => '{}',
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function testUniqueAndExistsRulesUseTheDatabaseConnection(): void
    {
        self::assertTrue(Validator::make(
            ['email' => 'budi@example.test'],
            ['email' => 'required|email|unique:test_users,email'],
        )->fails());

        self::assertTrue(Validator::make(
            ['email' => 'baru@example.test'],
            ['email' => 'required|email|unique:test_users,email'],
        )->passes());

        $id = (int) $this->connection->table('test_users')->where('email', 'budi@example.test')->value('id');

        self::assertTrue(Validator::make(
            ['email' => 'budi@example.test'],
            ['email' => 'required|email|unique:test_users,email,' . $id],
        )->passes());

        self::assertTrue(Validator::make(
            ['email' => 'budi@example.test'],
            ['email' => 'required|email|exists:test_users,email'],
        )->passes());

        self::assertTrue(Validator::make(
            ['email' => 'tidak-ada@example.test'],
            ['email' => 'required|email|exists:test_users,email'],
        )->fails());

        self::assertTrue(Validator::make(
            ['email' => 'a@example.test'],
            ['email' => 'unique:test_users,email;drop'],
        )->fails());
    }
}
