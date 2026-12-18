<?php

declare(strict_types=1);

namespace SmileCore\Auth\Install;

use SmileCore\Exception\SmileException;

/**
 * Copies the auth migration, configuration, routes, model, and views into an application.
 *
 * Existing files are never overwritten (blueprint §9.4): they are reported as skipped so a
 * developer's edits survive a re-run. Configuration and bootstrap wiring are merged
 * idempotently instead of rewritten.
 */
final class AuthInstaller
{
    public function __construct(private readonly string $basePath)
    {
    }

    public function install(bool $registration = false, bool $ui = false): InstallResult
    {
        $written = [];
        $skipped = [];
        $merged = [];

        $files = $this->files($registration, $ui);
        $upgrade = $this->upgradeMigrationPath();

        if ($upgrade !== null) {
            $files[$upgrade] = (string) file_get_contents(dirname(__DIR__, 2) . '/stubs/migration-indexes.php');
        }

        $twoFactorUpgrade = $this->twoFactorMigrationPath();

        if ($twoFactorUpgrade !== null) {
            $files[$twoFactorUpgrade] = (string) file_get_contents(dirname(__DIR__, 2) . '/stubs/migration-two-factor.php');
        }

        $sessionsUpgrade = $this->sessionsMigrationPath();

        if ($sessionsUpgrade !== null) {
            $files[$sessionsUpgrade] = (string) file_get_contents(dirname(__DIR__, 2) . '/stubs/migration-sessions.php');
        }

        $loginHistoryUpgrade = $this->loginHistoryMigrationPath();

        if ($loginHistoryUpgrade !== null) {
            $files[$loginHistoryUpgrade] = (string) file_get_contents(dirname(__DIR__, 2) . '/stubs/migration-login-history.php');
        }

        $oauthUpgrade = $this->oauthMigrationPath();

        if ($oauthUpgrade !== null) {
            $files[$oauthUpgrade] = (string) file_get_contents(dirname(__DIR__, 2) . '/stubs/migration-oauth.php');
        }

        foreach ($files as $relative => $contents) {
            $target = $this->basePath . '/' . $relative;

            if (is_file($target)) {
                $skipped[] = $relative;

                continue;
            }

            $this->write($target, $contents);
            $written[] = $relative;
        }

        foreach ($this->mergeFiles($registration) as $relative => $callback) {
            $target = $this->basePath . '/' . $relative;

            if (!is_file($target)) {
                throw new SmileException(sprintf('File "%s" tidak ditemukan; instalasi dihentikan.', $relative));
            }

            $current = (string) file_get_contents($target);
            $updated = $callback($current);

            if ($updated === $current) {
                $skipped[] = $relative;

                continue;
            }

            $this->write($target, $updated);
            $merged[] = $relative;
        }

        return new InstallResult($written, $skipped, $merged);
    }

    public function migrationPath(bool $registration = false): string
    {
        return (string) array_key_first($this->files($registration));
    }

    /**
     * @return array<string, string>
     */
    private function files(bool $registration, bool $ui = false): array
    {
        $stub = dirname(__DIR__, 2) . '/stubs';
        $routes = (string) file_get_contents($stub . '/routes.php');
        $routes = str_replace(
            '/* ui-routes */',
            $ui ? "    \$router->get('/auth', [\\SmileCore\\Auth\\Http\\UiController::class, 'show'])->name('auth.ui');" : '',
            $routes,
        );
        $files = [
            'database/migrations/' . $this->migrationTimestamp() . '_create_auth_tables.php' => (string) file_get_contents($stub . '/migration.php'),
            'config/auth.php' => str_replace('{{REGISTRATION}}', $registration ? 'true' : 'false', (string) file_get_contents($stub . '/config.php')),
            'routes/auth.php' => $routes,
            'app/Models/User.php' => (string) file_get_contents($stub . '/model.php'),
            'resources/views/auth/layout.php' => (string) file_get_contents($stub . '/views/auth/layout.php'),
            'resources/views/auth/login.php' => (string) file_get_contents($stub . '/views/auth/login.php'),
            'resources/views/auth/forgot.php' => (string) file_get_contents($stub . '/views/auth/forgot.php'),
            'resources/views/auth/reset.php' => (string) file_get_contents($stub . '/views/auth/reset.php'),
            'resources/views/auth/register.php' => (string) file_get_contents($stub . '/views/auth/register.php'),
            'resources/views/auth/two-factor.php' => (string) file_get_contents($stub . '/views/auth/two-factor.php'),
            'resources/views/auth/two-factor-challenge.php' => (string) file_get_contents($stub . '/views/auth/two-factor-challenge.php'),
            'resources/views/auth/two-factor-enroll.php' => (string) file_get_contents($stub . '/views/auth/two-factor-enroll.php'),
            'resources/views/auth/sessions.php' => (string) file_get_contents($stub . '/views/auth/sessions.php'),
            'resources/views/auth/profile.php' => (string) file_get_contents($stub . '/views/auth/profile.php'),
            'resources/views/auth/password.php' => (string) file_get_contents($stub . '/views/auth/password.php'),
            'resources/views/auth/login-history.php' => (string) file_get_contents($stub . '/views/auth/login-history.php'),
        ];

        if ($ui) {
            $files['resources/views/auth/svelte.php'] = (string) file_get_contents($stub . '/views/auth/svelte.php');

            foreach ($this->uiFiles() as $relative => $stubFile) {
                $files[$relative] = (string) file_get_contents($stub . '/ui/' . $stubFile);
            }
        }

        return $files;
    }

    /**
     * @return array<string, string>
     */
    private function uiFiles(): array
    {
        return [
            'resources/js/auth/package.json' => 'package.stub',
            'resources/js/auth/vite.config.ts' => 'vite-config.stub',
            'resources/js/auth/index.html' => 'index.stub',
            'resources/js/auth/src/main.ts' => 'main.stub',
            'resources/js/auth/src/app.css' => 'app-css.stub',
            'resources/js/auth/src/App.svelte' => 'app.stub',
        ];
    }

    /**
     * @return array<string, callable(string): string>
     */
    private function mergeFiles(bool $registration): array
    {
        return [
            'bootstrap/app.php' => static function (string $contents): string {
                if (str_contains($contents, 'AuthServiceProvider')) {
                    return $contents;
                }

                $line = "\$app->register(new \\SmileCore\\Auth\\AuthServiceProvider(\$app));\n";

                $position = strrpos($contents, 'return $app;');

                if ($position === false) {
                    throw new SmileException('bootstrap/app.php harus memiliki baris "return $app;".');
                }

                return substr($contents, 0, $position) . $line . "\n" . substr($contents, $position);
            },
            'config/http.php' => static function (string $contents): string {
                if (!str_contains($contents, 'RememberMeSession')) {
                    $contents = self::addRememberMiddleware($contents);
                }

                if (str_contains($contents, 'routes/auth.php')) {
                    return $contents;
                }

                $pattern = "/'routes'\\s*=>\\s*(\\[|array\\s*\\()/";

                $replaced = preg_replace_callback(
                    $pattern,
                    static fn (array $matches): string => $matches[0] . "\n        'auth' => 'routes/auth.php',\n        ",
                    $contents,
                    1,
                );

                if (!is_string($replaced) || $replaced === $contents) {
                    throw new SmileException('config/http.php harus memiliki array "routes".');
                }

                return $replaced;
            },
        ];
    }

    /**
     * "Ingat saya" harus berjalan setelah `StartSession` agar session tersedia. Bila daftar
     * middleware aplikasi tidak memuat `StartSession` (konfigurasi khusus), middleware tidak
     * ditambahkan dan fitur tetap nonaktif sampai developer menambahkannya sendiri.
     */
    private static function addRememberMiddleware(string $contents): string
    {
        $pattern = '/^(\s*)([^\n]*StartSession::class[^\n]*)$/m';

        if (preg_match($pattern, $contents, $matches) !== 1) {
            return $contents;
        }

        $line = $matches[0] . "\n" . $matches[1] . '\\SmileCore\\Auth\\Middleware\\RememberMeSession::class,';

        return (string) preg_replace($pattern, $line, $contents, 1);
    }

    /**
     * An installation that already ran the original create migration never sees a changed
     * CREATE statement, so it needs one upgrade migration for the new indexes. A fresh
     * install gets the indexes from the create migration and returns nothing here.
     */
    private function upgradeMigrationPath(): ?string
    {
        $directory = $this->basePath . '/database/migrations';

        if (!is_dir($directory) || glob($directory . '/*_create_auth_tables.php') === []) {
            return null;
        }

        if (glob($directory . '/*_add_auth_indexes.php') !== []) {
            return null;
        }

        return 'database/migrations/' . gmdate('Y_m_d_His') . '_add_auth_indexes.php';
    }

    /**
     * An installation created before 2FA existed needs one migration for the new table.
     * A fresh install gets the table from the create migration, so nothing is added.
     */
    private function twoFactorMigrationPath(): ?string
    {
        $directory = $this->basePath . '/database/migrations';

        if (!is_dir($directory) || glob($directory . '/*_create_auth_tables.php') === []) {
            return null;
        }

        if (glob($directory . '/*_add_auth_two_factor.php') !== []) {
            return null;
        }

        return 'database/migrations/' . gmdate('Y_m_d_His', time() + 2) . '_add_auth_two_factor.php';
    }

    /**
     * An installation created before the device list existed needs the auth_sessions
     * table. A fresh install gets it from the create migration.
     */
    private function sessionsMigrationPath(): ?string
    {
        $directory = $this->basePath . '/database/migrations';

        if (!is_dir($directory) || glob($directory . '/*_create_auth_tables.php') === []) {
            return null;
        }

        if (glob($directory . '/*_add_auth_sessions.php') !== []) {
            return null;
        }

        return 'database/migrations/' . gmdate('Y_m_d_His', time() + 3) . '_add_auth_sessions.php';
    }

    /**
     * An installation created before the login history table existed needs its migration.
     * A fresh install gets the table from the create migration.
     */
    private function loginHistoryMigrationPath(): ?string
    {
        $directory = $this->basePath . '/database/migrations';

        if (!is_dir($directory) || glob($directory . '/*_create_auth_tables.php') === []) {
            return null;
        }

        if (glob($directory . '/*_add_auth_login_history.php') !== []) {
            return null;
        }

        return 'database/migrations/' . gmdate('Y_m_d_His', time() + 4) . '_add_auth_login_history.php';
    }

    /**
     * An installation created before OAuth existed needs the social_accounts table.
     */
    private function oauthMigrationPath(): ?string
    {
        $directory = $this->basePath . '/database/migrations';

        if (!is_dir($directory) || glob($directory . '/*_create_auth_tables.php') === []) {
            return null;
        }

        if (glob($directory . '/*_add_auth_oauth.php') !== []) {
            return null;
        }

        return 'database/migrations/' . gmdate('Y_m_d_His', time() + 5) . '_add_auth_oauth.php';
    }

    private function migrationTimestamp(): string
    {
        $stamp = gmdate('Y_m_d_His');

        $directory = $this->basePath . '/database/migrations';

        if (is_dir($directory) && glob($directory . '/' . $stamp . '_create_auth_tables.php') !== []) {
            return gmdate('Y_m_d_His', time() + 1);
        }

        return $stamp;
    }

    private function write(string $target, string $contents): void
    {
        $directory = dirname($target);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $directory));
        }

        if (file_put_contents($target, $contents) === false) {
            throw new SmileException(sprintf('File "%s" tidak dapat ditulis.', $target));
        }
    }
}
