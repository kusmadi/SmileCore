<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Database;

use PHPUnit\Framework\TestCase;
use SmileCore\Database\Connection\Connection;
use SmileCore\Database\Connection\ConnectionManager;
use SmileCore\Database\Factory\Factory;
use SmileCore\Database\Orm\Model;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;
use Throwable;

/**
 * Base class for tests that need a real MySQL/MariaDB database.
 *
 * Defaults target a throwaway `smilecore_test` database. Override with:
 *   SMILE_TEST_DB_HOST, SMILE_TEST_DB_PORT, SMILE_TEST_DB_DATABASE,
 *   SMILE_TEST_DB_USERNAME, SMILE_TEST_DB_PASSWORD
 *
 * When the database cannot be reached the test is skipped with an explicit reason, so a
 * missing server never looks like a passing database suite.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Connection $connection;

    protected Schema $schema;

    protected function setUp(): void
    {
        parent::setUp();

        $config = self::databaseConfig();
        $manager = new ConnectionManager(['test' => $config], 'test');
        $this->connection = $manager->connection();

        try {
            $this->connection->pdo();
        } catch (Throwable $exception) {
            self::markTestSkipped(sprintf(
                'Database uji tidak tersedia (%s). Set SMILE_TEST_DB_* untuk menjalankan test database.',
                $exception->getMessage(),
            ));
        }

        $resolver = static fn (?string $name = null): Connection => $manager->connection($name);

        Model::setConnectionResolver($resolver);
        Factory::setConnectionResolver($resolver);
        Model::preventLazyLoading(false);

        $this->schema = new Schema($this->connection);
    }

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    protected static function databaseConfig(): array
    {
        $env = static function (string $key, string $default): string {
            $value = getenv($key);

            return is_string($value) && $value !== '' ? $value : $default;
        };

        return [
            'driver' => 'mysql',
            'host' => $env('SMILE_TEST_DB_HOST', '127.0.0.1'),
            'port' => (int) $env('SMILE_TEST_DB_PORT', '3306'),
            'database' => $env('SMILE_TEST_DB_DATABASE', 'smilecore_test'),
            'username' => $env('SMILE_TEST_DB_USERNAME', 'root'),
            'password' => $env('SMILE_TEST_DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
        ];
    }

    protected function createBaseTables(): void
    {
        $this->schema->dropIfExists('test_posts');
        $this->schema->dropIfExists('test_profiles');
        $this->schema->dropIfExists('test_users');

        $this->schema->create('test_users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('email', 120)->unique();
            $table->boolean('active')->default(1);
            $table->json('meta');
            $table->timestamps();
        });

        $this->schema->create('test_posts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title', 120);
        });

        $this->schema->create('test_profiles', static function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('test_user_id', true)->index();
            $table->string('bio', 200);
        });
    }
}
