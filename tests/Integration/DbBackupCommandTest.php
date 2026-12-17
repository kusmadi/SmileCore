<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use SmileCore\Cli\Command\DbBackupCommand;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `smile db:backup` menghasilkan file SQL yang benar-benar dapat direstore
 * (blueprint §15.4: restore diuji, bukan diasumsikan).
 */
final class DbBackupCommandTest extends DatabaseTestCase
{
    private string $project = '';

    private string $previousDirectory = '';

    private ?string $mysqldump = null;

    private ?string $mysql = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mysqldump = $this->findBinary('mysqldump');
        $this->mysql = $this->findBinary('mysql');

        if ($this->mysqldump === null || $this->mysql === null) {
            self::markTestSkipped('Client mysqldump/mysql tidak tersedia untuk menguji backup dan restore.');
        }

        $this->project = $this->createProject();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);

        $this->schema->dropIfExists('backup_probe');
        $this->schema->create('backup_probe', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->integer('score')->default(0);
        });

        $this->connection->table('backup_probe')->insert(['name' => 'Budi', 'score' => 91]);
        $this->connection->table('backup_probe')->insert(['name' => 'Citra', 'score' => 78]);
    }

    protected function tearDown(): void
    {
        if ($this->previousDirectory !== '') {
            chdir($this->previousDirectory);
        }

        if ($this->project !== '') {
            $this->schema->dropIfExists('backup_probe');
            TempProject::remove($this->project);
        }

        parent::tearDown();
    }

    public function testBackupFileCanBeRestoredIntoTheDatabase(): void
    {
        $target = $this->project . '/storage/backups/manual.sql';
        $tester = new CommandTester(new DbBackupCommand());

        $exitCode = $tester->execute(['--output' => 'storage/backups/manual.sql', '--mysqldump' => (string) $this->mysqldump]);

        self::assertSame(0, $exitCode, $tester->getDisplay());
        self::assertFileExists($target);
        self::assertGreaterThan(0, (int) filesize($target));
        self::assertSame(0600, fileperms($target) & 0777);
        self::assertStringContainsString('CREATE TABLE `backup_probe`', (string) file_get_contents($target));
        self::assertStringContainsString('Budi', (string) file_get_contents($target));
        self::assertStringContainsString('Backup ditulis: storage/backups/manual.sql', $tester->getDisplay());

        $this->schema->dropIfExists('backup_probe');
        self::assertFalse($this->schema->hasTable('backup_probe'));

        [$restoreExit, $restoreError] = $this->restore($target);
        self::assertSame(0, $restoreExit, $restoreError);

        self::assertTrue($this->schema->hasTable('backup_probe'));
        self::assertSame(2, $this->connection->table('backup_probe')->count());
        self::assertSame('Budi', $this->connection->table('backup_probe')->where('name', 'Budi')->value('name'));
    }

    public function testDefaultOutputGoesToStorageBackups(): void
    {
        $tester = new CommandTester(new DbBackupCommand());

        $exitCode = $tester->execute(['--mysqldump' => (string) $this->mysqldump]);

        self::assertSame(0, $exitCode, $tester->getDisplay());

        $files = glob($this->project . '/storage/backups/*.sql') ?: [];
        self::assertCount(1, $files);
        self::assertStringContainsString('Backup ditulis: storage/backups/', $tester->getDisplay());
    }

    public function testKeepPrunesOlderBackupsForTheSameDatabase(): void
    {
        $database = (string) self::databaseConfig()['database'];
        $directory = $this->project . '/storage/backups';

        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $oldest = $directory . '/' . $database . '-20200101-000000.sql';
        $newer = $directory . '/' . $database . '-20200102-000000.sql';
        $newestOld = $directory . '/' . $database . '-20200103-000000.sql';
        file_put_contents($oldest, 'old-1');
        file_put_contents($newer, 'old-2');
        file_put_contents($newestOld, 'old-3');
        touch($oldest, 1_600_000_000);
        touch($newer, 1_600_000_100);
        touch($newestOld, 1_600_000_200);

        $tester = new CommandTester(new DbBackupCommand());
        $exitCode = $tester->execute([
            '--mysqldump' => (string) $this->mysqldump,
            '--keep' => '2',
        ]);

        self::assertSame(0, $exitCode, $tester->getDisplay());
        self::assertStringContainsString('Retensi backup: 2 file lama dihapus', $tester->getDisplay());
        self::assertFileDoesNotExist($oldest);
        self::assertFileDoesNotExist($newer);
        self::assertFileExists($newestOld);
        self::assertCount(2, glob($directory . '/' . $database . '-*.sql') ?: []);
    }

    public function testRejectsInvalidKeepOption(): void
    {
        $tester = new CommandTester(new DbBackupCommand());

        self::assertSame(2, $tester->execute(['--keep' => '0']));
        self::assertStringContainsString('bilangan bulat >= 1', $tester->getDisplay());
    }

    public function testExistingFileIsNotOverwrittenWithoutForce(): void
    {
        $target = $this->project . '/storage/backups/existing.sql';
        $tester = new CommandTester(new DbBackupCommand());
        self::assertSame(0, $tester->execute([
            '--output' => 'storage/backups/existing.sql',
            '--mysqldump' => (string) $this->mysqldump,
        ]), $tester->getDisplay());

        $before = (string) file_get_contents($target);

        $conflict = new CommandTester(new DbBackupCommand());
        self::assertSame(7, $conflict->execute([
            '--output' => 'storage/backups/existing.sql',
            '--mysqldump' => (string) $this->mysqldump,
        ]));
        self::assertStringContainsString('sudah ada', $conflict->getDisplay());
        self::assertSame($before, (string) file_get_contents($target));

        $forced = new CommandTester(new DbBackupCommand());
        self::assertSame(0, $forced->execute([
            '--output' => 'storage/backups/existing.sql',
            '--mysqldump' => (string) $this->mysqldump,
            '--force' => true,
        ]), $forced->getDisplay());
    }

    public function testMissingMysqldumpBinaryFailsAsPrecondition(): void
    {
        $tester = new CommandTester(new DbBackupCommand());

        $exitCode = $tester->execute(['--mysqldump' => '/nonexistent/mysqldump-' . bin2hex(random_bytes(4))]);

        self::assertSame(8, $exitCode);
        self::assertStringContainsString('mysqldump tidak ditemukan', $tester->getDisplay());
    }

    public function testOutsideProjectFailsWithConfigExitCode(): void
    {
        $outside = sys_get_temp_dir() . '/smilecore-backup-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0775, true);

        try {
            chdir($outside);
            $tester = new CommandTester(new DbBackupCommand());

            self::assertSame(3, $tester->execute([]));
        } finally {
            chdir($this->project);
            TempProject::remove($outside);
        }
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function restore(string $file): array
    {
        $config = self::databaseConfig();
        $command = [
            (string) $this->mysql,
            '--host=' . (string) $config['host'],
            '--port=' . (string) $config['port'],
            '--user=' . (string) $config['username'],
            (string) $config['database'],
        ];

        $environment = getenv();
        $environment = is_array($environment) ? $environment : [];

        if ((string) $config['password'] !== '') {
            $environment['MYSQL_PWD'] = (string) $config['password'];
        }

        $process = proc_open($command, [
            0 => ['file', $file, 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, null, $environment);

        self::assertIsResource($process, 'Tidak dapat menjalankan client mysql.');

        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), trim($stderr . "\n" . $stdout)];
    }

    private function createProject(): string
    {
        $project = TempProject::create();
        $root = dirname(__DIR__, 2);

        TempProject::writeFile($project, 'composer.json', "{\n    \"name\": \"smilecodes/backup-test\"\n}\n");

        TempProject::writeFile($project, 'vendor/autoload.php', <<<PHP
<?php
require '{$root}/vendor/autoload.php';
PHP);

        TempProject::writeFile($project, 'bootstrap/app.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Foundation\Application;

$app = new Application(dirname(__DIR__));
$app->register(new DatabaseServiceProvider($app));

return $app;
PHP);

        TempProject::writeConfig($project, 'database', [
            'default' => 'mysql',
            'connections' => ['mysql' => self::databaseConfig()],
        ]);

        return $project;
    }

    private function findBinary(string $binary): ?string
    {
        $path = getenv('PATH');
        $directories = is_string($path) ? explode(PATH_SEPARATOR, $path) : [];

        foreach ($directories as $directory) {
            foreach ([$binary, $binary . '.exe'] as $name) {
                $candidate = rtrim($directory, '/') . '/' . $name;

                if (is_executable($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
