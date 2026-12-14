<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Cli;

use PHPUnit\Framework\TestCase;
use SmileCore\Auth\Install\AuthInstaller;
use SmileCore\Tests\Support\TempProject;

/**
 * The auth migration changed: `login_attempts` now gets a composite throttle index and a
 * `created_at` index. A new install gets both from the create migration, but an install
 * that already ran it needs one extra migration — and only one, even if `auth:install`
 * runs again.
 */
final class AuthInstallerUpgradeTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testFreshInstallGetsTheIndexesFromTheCreateMigrationOnly(): void
    {
        $this->writeBaseFiles();

        (new AuthInstaller($this->base))->install();

        self::assertSame([], $this->upgradeMigrations(), 'Instalasi baru tidak butuh migration upgrade.');
        self::assertCount(1, $this->createMigrations());

        $create = (string) file_get_contents($this->createMigrations()[0]);

        self::assertStringContainsString("createIndex('login_attempts', ['email', 'ip', 'success', 'created_at'])", $create);
        self::assertStringContainsString("createIndex('login_attempts', 'created_at')", $create);
        // Di blok login_attempts, email tidak lagi punya indeks tunggal: indeks komposit
        // sudah memakai email sebagai kolom paling kiri.
        self::assertStringContainsString(
            "\$schema->create('login_attempts', function (Blueprint \$table): void {\n                \$table->id();\n                \$table->string('email', 190);",
            $create,
        );
    }

    public function testExistingInstallGetsExactlyOneUpgradeMigration(): void
    {
        $this->writeExistingInstall();

        (new AuthInstaller($this->base))->install();

        $upgrades = $this->upgradeMigrations();

        self::assertCount(1, $upgrades);

        $content = (string) file_get_contents($upgrades[0]);

        self::assertStringContainsString("createIndex('login_attempts', ['email', 'ip', 'success', 'created_at'])", $content);
        self::assertStringContainsString("createIndex('login_attempts', 'created_at')", $content);

        // Running the installer again must not add a second upgrade migration.
        (new AuthInstaller($this->base))->install();

        self::assertCount(1, $this->upgradeMigrations());
    }

    private function writeBaseFiles(): void
    {
        TempProject::writeFile($this->base, 'bootstrap/app.php', "<?php\n\nreturn \$app;\n");
        TempProject::writeFile($this->base, 'config/http.php', "<?php\n\nreturn ['routes' => ['web' => 'routes/web.php']];\n");
    }

    private function writeExistingInstall(): void
    {
        $this->writeBaseFiles();

        TempProject::writeFile(
            $this->base,
            'database/migrations/2026_01_01_000000_create_auth_tables.php',
            "<?php\n\n// Migration lama yang sudah dijalankan.\n",
        );
    }

    /**
     * @return list<string>
     */
    private function upgradeMigrations(): array
    {
        return array_values(glob($this->base . '/database/migrations/*_add_auth_indexes.php') ?: []);
    }

    /**
     * @return list<string>
     */
    private function createMigrations(): array
    {
        return array_values(glob($this->base . '/database/migrations/*_create_auth_tables.php') ?: []);
    }
}
