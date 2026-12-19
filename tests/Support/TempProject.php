<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Creates throwaway application directories for kernel, doctor, and generator tests.
 */
final class TempProject
{
    /**
     * @param array<string, mixed> $appConfig overrides merged into config/app.php
     */
    public static function create(array $appConfig = [], ?string $envContents = null): string
    {
        $base = sys_get_temp_dir() . '/smilecore-test-' . bin2hex(random_bytes(8));

        foreach (['config', 'storage/logs', 'bootstrap/cache'] as $directory) {
            mkdir($base . '/' . $directory, 0775, true);
        }

        $config = array_replace([
            'name' => 'Test App',
            'env' => 'local',
            'debug' => true,
            'key' => str_repeat('a', 64),
            'url' => 'http://localhost',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
        ], $appConfig);

        file_put_contents(
            $base . '/config/app.php',
            "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n",
        );

        if ($envContents !== null) {
            file_put_contents($base . '/.env', $envContents);
        }

        return $base;
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function writeConfig(string $base, string $name, array $config): void
    {
        self::writeFile($base, 'config/' . $name . '.php', "<?php\n\nreturn " . var_export($config, true) . ";\n");
    }

    public static function writeFile(string $base, string $relative, string $contents): void
    {
        $target = $base . '/' . ltrim($relative, '/');
        $directory = dirname($target);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents($target, $contents);
    }

    public static function remove(string $base): void
    {
        if (!is_dir($base)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($base);
    }
}
