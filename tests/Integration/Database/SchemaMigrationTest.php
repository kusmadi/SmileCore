<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Database\Migration\Migrator;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Exception\SmileException;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use Throwable;

final class SchemaMigrationTest extends DatabaseTestCase
{
    /**
     * @var list<string>
     */
    private array $temporary = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanProbeState();
    }

    protected function tearDown(): void
    {
        $this->cleanProbeState();

        foreach ($this->temporary as $directory) {
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                unlink($file);
            }

            @rmdir($directory);
        }

        $this->temporary = [];

        parent::tearDown();
    }

    public function testCreatesTableWithColumnsIndexesAndTimestamps(): void
    {
        $this->schema->dropIfExists('schema_probe');

        $this->schema->create('schema_probe', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 40)->unique();
            $table->text('body')->nullable();
            $table->boolean('active')->default(1);
            $table->decimal('price', 8, 2)->default(0);
            $table->dateTime('seen_at')->nullable();
            $table->timestamps();
        });

        self::assertTrue($this->schema->hasTable('schema_probe'));
        self::assertContains('schema_probe', $this->schema->tables());
        self::assertSame(0, $this->schema->rowCount('schema_probe'));

        $this->connection->table('schema_probe')->insert(['name' => 'satu', 'active' => 1, 'price' => 1.5]);
        self::assertSame(1, $this->schema->rowCount('schema_probe'));

        $this->schema->dropIfExists('schema_probe');
        self::assertFalse($this->schema->hasTable('schema_probe'));
    }

    public function testMigratorRunsInOrderRecordsBatchesAndRollsBack(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $table = 'migration_probe_' . $suffix;
        $directory = $this->migrationDirectory();

        $this->writeMigration($directory, '2026_01_01_000001_create_' . $table, <<<PHP
            return new class extends \\SmileCore\\Database\\Migration\\Migration {
                public function up(\\SmileCore\\Database\\Schema\\Schema \$schema): void
                {
                    \$schema->create('{$table}', function (\\SmileCore\\Database\\Schema\\Blueprint \$blueprint): void {
                        \$blueprint->id();
                    });
                }

                public function down(\\SmileCore\\Database\\Schema\\Schema \$schema): void
                {
                    \$schema->dropIfExists('{$table}');
                }
            };
            PHP);

        $migrator = new Migrator($this->connection, $this->schema, $directory);
        $name = '2026_01_01_000001_create_' . $table;
        $previousBatch = $this->currentBatch();

        $applied = $migrator->run();

        self::assertCount(1, $applied);
        self::assertTrue($this->schema->hasTable($table));

        $status = $migrator->status();
        self::assertSame($previousBatch + 1, $status[0]['batch']);
        self::assertSame([], $migrator->pending());
        self::assertSame([], $migrator->run());

        $rolledBack = $migrator->rollback(1);

        self::assertCount(1, $rolledBack);
        self::assertFalse($this->schema->hasTable($table));
        self::assertSame(0, $this->connection->table(Migrator::REPOSITORY)->where('migration', $name)->count());

        $this->schema->dropIfExists($table);
    }

    public function testMigrationFileMustReturnAMigration(): void
    {
        $directory = $this->migrationDirectory();
        $this->writeMigration($directory, '2026_01_01_000002_broken', 'return 42;');

        $this->expectException(SmileException::class);

        (new Migrator($this->connection, $this->schema, $directory))->run();
    }

    /**
     * Batch berikutnya dihitung dari `max(batch)` yang sudah ada, jadi test hanya boleh
     * mengharapkan batch relatif, bukan angka 1 yang mengandaikan repositori kosong.
     */
    private function currentBatch(): int
    {
        if (!$this->schema->hasTable(Migrator::REPOSITORY)) {
            return 0;
        }

        $row = $this->connection->selectOne(
            'select max(batch) as aggregate from ' . Migrator::REPOSITORY,
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    /**
     * Membersihkan sisa run yang terputus: tabel `migration_probe_*` dan baris repositori
     * migrasi untuk probe itu, supaya batch selalu mulai dari 1 dan `create table` tidak
     * bertabrakan dengan tabel yang tertinggal.
     */
    private function cleanProbeState(): void
    {
        try {
            foreach ($this->schema->tables() as $table) {
                if (str_starts_with($table, 'migration_probe_')) {
                    $this->schema->dropIfExists($table);
                }
            }

            if ($this->schema->hasTable(Migrator::REPOSITORY)) {
                $this->connection->table(Migrator::REPOSITORY)
                    ->where('migration', 'like', '%create_migration_probe_%')
                    ->delete();
            }
        } catch (Throwable) {
            // Database opsional; DatabaseTestCase sudah men-skip test tanpa koneksi.
        }
    }

    private function migrationDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/smilecore-migrations-' . bin2hex(random_bytes(6));
        mkdir($directory, 0775, true);
        $this->temporary[] = $directory;

        return $directory;
    }

    private function writeMigration(string $directory, string $name, string $body): void
    {
        file_put_contents(
            $directory . '/' . $name . '.php',
            "<?php\n\ndeclare(strict_types=1);\n\n" . $body . "\n",
        );
    }
}
