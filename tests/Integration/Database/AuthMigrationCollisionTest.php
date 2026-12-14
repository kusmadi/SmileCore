<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Database\Migration\Migrator;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use Throwable;

/**
 * The application skeleton ships `*_create_api_tokens_table.php`, and `auth:install`
 * writes `*_create_auth_tables.php` which used to create `api_tokens` a second time.
 * Running both failed with "Table 'api_tokens' already exists", left the auth migration
 * unrecorded, and every later `migrate` stopped on the first table it had already made.
 *
 * These tests run the real skeleton migration and the real auth stub against the test
 * database, so the collision and the recovery path stay covered.
 */
final class AuthMigrationCollisionTest extends DatabaseTestCase
{
    /**
     * @var list<string>
     */
    private array $directories = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropAuthTables();
    }

    protected function tearDown(): void
    {
        $this->dropAuthTables();

        foreach ($this->directories as $directory) {
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                unlink($file);
            }

            @rmdir($directory);
        }

        $this->directories = [];

        parent::tearDown();
    }

    public function testSkeletonApiTokensMigrationAndAuthMigrationRunTogether(): void
    {
        $directory = $this->migrationDirectory();
        $this->copyMigration($directory, '2026_11_30_000004_create_api_tokens_table.php');
        $this->copyMigration($directory, '2026_12_10_000000_create_auth_tables.php', 'packages/auth/stubs/migration.php');

        $migrator = new Migrator($this->connection, $this->schema, $directory);
        $applied = $migrator->run();

        self::assertCount(2, $applied);
        self::assertSame([], $migrator->pending());

        foreach (['api_tokens', 'users', 'password_reset_tokens', 'login_attempts', 'roles', 'permissions', 'role_permission', 'user_role'] as $table) {
            self::assertTrue($this->schema->hasTable($table), 'Tabel ' . $table . ' tidak dibuat.');
        }
    }

    public function testAuthMigrationRecoversAfterAPartialRun(): void
    {
        $directory = $this->migrationDirectory();
        $this->copyMigration($directory, '2026_12_10_000000_create_auth_tables.php', 'packages/auth/stubs/migration.php');

        // Keadaan setelah kegagalan lama: `users` sudah ada, migration tidak tercatat.
        $this->schema->create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('password', 255);
            $table->dateTime('email_verified_at')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        $migrator = new Migrator($this->connection, $this->schema, $directory);
        $applied = $migrator->run();

        self::assertCount(1, $applied);
        self::assertTrue($this->schema->hasTable('roles'));
        self::assertTrue($this->schema->hasTable('user_role'));
    }

    private function migrationDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/smilecore-auth-migration-' . bin2hex(random_bytes(6));
        mkdir($directory, 0775, true);
        $this->directories[] = $directory;

        return $directory;
    }

    private function copyMigration(string $directory, string $name, ?string $source = null): void
    {
        $source ??= 'packages/appskeleton/database/migrations/' . $name;
        $contents = (string) file_get_contents(dirname(__DIR__, 3) . '/' . $source);

        file_put_contents($directory . '/' . $name, $contents);
    }

    private function dropAuthTables(): void
    {
        foreach (['user_role', 'role_permission', 'permissions', 'roles', 'login_attempts', 'api_tokens', 'password_reset_tokens', 'users'] as $table) {
            try {
                $this->schema->dropIfExists($table);
            } catch (Throwable) {
                // Tabel tidak ada atau database tidak tersedia; setUp melewati koneksi.
            }
        }

        try {
            if ($this->schema->hasTable(Migrator::REPOSITORY)) {
                $this->connection->table(Migrator::REPOSITORY)
                    ->where('migration', 'like', '%create_auth_tables%')
                    ->delete();
                $this->connection->table(Migrator::REPOSITORY)
                    ->where('migration', 'like', '%create_api_tokens_table%')
                    ->delete();
            }
        } catch (Throwable) {
            // Repositori migrasi belum ada.
        }
    }
}
