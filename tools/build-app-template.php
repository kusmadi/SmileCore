<?php

declare(strict_types=1);

/**
 * Builds the installable `smilecore/app` template from `packages/appskeleton`.
 *
 * Usage (from the repository root):
 *   php tools/build-app-template.php [--output=build/app-template] [--version=1.0.0-rc]
 *
 * Unlike the monorepo skeleton, this output is ready for a Composer repository:
 *
 * - real package name (`smilecore/app`), version, license, and a `type` of `project`;
 * - no `repositories` block, so dependencies come from Packagist;
 * - no `{{PLACEHOLDER}}` text: the app name is a neutral default and the key is empty;
 * - `scripts/post-create-project.php` fills `.env` with an app name, a random `APP_KEY`,
 *   and creates the writable storage directories.
 *
 * Publish the output to its own Git repository, tag the version, and submit that
 * repository to Packagist. `composer create-project smilecore/app` then needs no flags.
 */

const PACKAGE = 'smilecore/app';

const EXCLUDED_DIRECTORIES = ['vendor', 'node_modules', '.git', '.phpunit.cache'];

const EXCLUDED_FILES = ['composer.lock', '.env', '.DS_Store'];

$root = dirname(__DIR__);
$output = $root . '/build/app-template';
$version = null;

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--output=')) {
        $output = substr($argument, strlen('--output='));
    } elseif (str_starts_with($argument, '--version=')) {
        $version = substr($argument, strlen('--version='));
    }
}

/**
 * @return array<string, mixed>
 */
function readManifest(string $file): array
{
    $decoded = json_decode((string) file_get_contents($file), true);

    if (!is_array($decoded)) {
        throw new RuntimeException(sprintf('composer.json tidak valid: %s', $file));
    }

    return $decoded;
}

function buildVersion(string $root, ?string $requested): string
{
    $framework = readManifest($root . '/packages/framework/composer.json');
    $version = $requested ?? ($framework['version'] ?? null);

    if (!is_string($version) || preg_match('/^\d+\.\d+\.\d+(-[a-z0-9.]+)?$/', $version) !== 1) {
        throw new RuntimeException('Versi template tidak valid; gunakan --version=1.0.0-rc.');
    }

    // Every published package must ship the same version, or create-project resolves a
    // mismatch. `packages/appskeleton` is the raw monorepo template, not a package.
    foreach (glob($root . '/packages/*/composer.json') ?: [] as $manifest) {
        if (str_ends_with(dirname($manifest), '/appskeleton')) {
            continue;
        }

        $decoded = readManifest($manifest);

        if (($decoded['version'] ?? null) !== $version) {
            throw new RuntimeException(sprintf(
                'Versi %s di %s berbeda dari %s.',
                is_string($decoded['version'] ?? null) ? $decoded['version'] : '(kosong)',
                str_replace($root . '/', '', $manifest),
                $version,
            ));
        }
    }

    return $version;
}

/**
 * @param array<int, string> $excludeFiles
 */
function copyTree(string $source, string $target, array $excludeFiles): int
{
    $files = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($iterator as $item) {
        $relative = substr($item->getPathname(), strlen($source) + 1);

        foreach (preg_split('#[/\\\\]#', $relative) ?: [] as $segment) {
            if (in_array($segment, EXCLUDED_DIRECTORIES, true)) {
                continue 2;
            }
        }

        if (in_array(basename($relative), $excludeFiles, true)) {
            continue;
        }

        $destination = $target . '/' . $relative;

        if ($item->isDir()) {
            if (!is_dir($destination)) {
                mkdir($destination, 0775, true);
            }

            continue;
        }

        if (!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0775, true) && !is_dir(dirname($destination))) {
            throw new RuntimeException(sprintf('Direktori tidak dapat dibuat: %s', dirname($destination)));
        }

        copy($item->getPathname(), $destination);
        $files++;
    }

    return $files;
}

function writeFile(string $path, string $contents): void
{
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0775, true) && !is_dir(dirname($path))) {
        throw new RuntimeException(sprintf('Direktori tidak dapat dibuat: %s', dirname($path)));
    }

    if (file_put_contents($path, $contents) === false) {
        throw new RuntimeException(sprintf('File tidak dapat ditulis: %s', $path));
    }
}

/**
 * Replaces the monorepo placeholders with values that are valid for a published template.
 */
function replacePlaceholders(string $contents, string $version): string
{
    return str_replace(
        ['{{APP_NAME}}', '{{APP_KEY}}', '{{SMILECORE_VERSION}}', '{{PACKAGES_REPOSITORIES}}'],
        ['SmileCore App', '', $version, '[]'],
        $contents,
    );
}

try {
    $version = buildVersion($root, $version);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

$skeleton = $root . '/packages/appskeleton';

if (!is_dir($skeleton)) {
    fwrite(STDERR, "Skeleton tidak ditemukan: packages/appskeleton\n");
    exit(1);
}

if (is_dir($output)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($output, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($output);
}

try {
    $files = copyTree($skeleton, $output, array_merge(EXCLUDED_FILES, ['composer.json']));

    // Text files inside the skeleton must not keep monorepo placeholders.
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($output, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $item) {
        if (!$item->isFile()) {
            continue;
        }

        $contents = (string) file_get_contents($item->getPathname());
        $replaced = replacePlaceholders($contents, $version);

        if ($replaced !== $contents) {
            writeFile($item->getPathname(), $replaced);
        }
    }

    // The post-create script fills APP_NAME from the target directory, then APP_KEY.
    $envExample = $output . '/.env.example';

    if (is_file($envExample)) {
        writeFile($envExample, (string) preg_replace('/^APP_NAME=.*$/m', 'APP_NAME=', (string) file_get_contents($envExample), 1));
    }

    writeFile($output . '/composer.json', json_encode([
        'name' => PACKAGE,
        'description' => 'Skeleton aplikasi minimal SmileCore dengan contoh CRUD, REST API, queue, dan notifikasi.',
        'type' => 'project',
        'license' => 'MIT',
        'version' => $version,
        'require' => [
            'php' => '>=8.4.1',
            'smilecore/framework' => $version,
            'smilecore/cli' => $version,
        ],
        'autoload' => [
            'psr-4' => [
                'App\\' => 'app/',
                'Database\\Factories\\' => 'database/factories/',
                'Database\\Seeders\\' => 'database/seeders/',
            ],
        ],
        'scripts' => [
            'post-create-project-cmd' => ['@php scripts/post-create-project.php'],
            'serve' => 'php -S 127.0.0.1:8000 -t public',
        ],
        'config' => [
            'sort-packages' => true,
            'optimize-autoloader' => true,
        ],
        'minimum-stability' => 'RC',
        'prefer-stable' => true,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");

    $script = (string) file_get_contents($root . '/tools/app-template/post-create-project.php');
    writeFile($output . '/scripts/post-create-project.php', $script);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

printf("Template %s %s dibuat di %s (%d file + composer.json + scripts/post-create-project.php)\n", PACKAGE, $version, $output, $files);
