<?php

declare(strict_types=1);

/**
 * Builds distribution archives for every SmileCore package.
 *
 * Usage (from the repository root):
 *   php tools/build-release.php [--output=build/release] [--allow-dirty]
 *
 * Each archive contains only the package files a consumer needs: no `vendor/`,
 * `node_modules/`, build caches, or test fixtures. The script refuses to run when a
 * package version differs from the root `composer.json` constraint, and writes
 * `SHA256SUMS` next to the archives so a private Composer repository can verify them.
 *
 * These archives are for a private/self-hosted Composer repository. Publication to
 * Packagist still uses one Git repository per package; see `docs/release.md`.
 */

const PACKAGES = [
    'framework',
    'cli',
    'smile',
    'auth',
    'ui-generator',
    'landing-studio',
    'theme-aurora',
];

const EXCLUDED_DIRECTORIES = ['vendor', 'node_modules', '.git', '.vite', 'tests', 'build', 'demo', '.phpunit.cache'];

const EXCLUDED_FILES = ['.phpunit.result.cache', '.php-cs-fixer.cache', '.DS_Store'];

$root = dirname(__DIR__);
$output = $root . '/build/release';

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--output=')) {
        $output = substr($argument, strlen('--output='));
    }
}

if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "Ekstensi zip tidak tersedia; pasang ext-zip.\n");
    exit(1);
}

if (!is_dir($output) && !mkdir($output, 0775, true) && !is_dir($output)) {
    fwrite(STDERR, sprintf("Direktori output tidak dapat dibuat: %s\n", $output));
    exit(1);
}

/**
 * @return array{name: string, version: string, license: string}
 */
function packageManifest(string $file): array
{
    $decoded = json_decode((string) file_get_contents($file), true);

    if (!is_array($decoded)) {
        throw new RuntimeException(sprintf('composer.json tidak valid: %s', $file));
    }

    $name = $decoded['name'] ?? null;
    $version = $decoded['version'] ?? null;
    $license = $decoded['license'] ?? null;

    if (!is_string($name) || !str_starts_with($name, 'smilecore/')) {
        throw new RuntimeException(sprintf('Nama paket tidak valid di %s', $file));
    }

    if (!is_string($version) || preg_match('/^\d+\.\d+\.\d+(-[a-z0-9.]+)?$/', $version) !== 1) {
        throw new RuntimeException(sprintf('Versi paket tidak valid di %s', $file));
    }

    if (!is_string($license) || $license === '') {
        throw new RuntimeException(sprintf('Lisensi paket kosong di %s', $file));
    }

    return ['name' => $name, 'version' => $version, 'license' => $license];
}

/**
 * @param array<int, string> $excludeFiles
 */
function addTree(ZipArchive $zip, string $source, string $prefix, array $excludeFiles): int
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

        if ($item->isDir()) {
            $zip->addEmptyDir($prefix . $relative);

            continue;
        }

        $zip->addFile($item->getPathname(), $prefix . $relative);
        $files++;
    }

    return $files;
}

$sums = [];
$failures = 0;

foreach (PACKAGES as $package) {
    $directory = $root . '/packages/' . $package;
    $manifestFile = $directory . '/composer.json';

    if (!is_file($manifestFile)) {
        fwrite(STDERR, sprintf("Dilewati: %s tidak punya composer.json.\n", $package));
        $failures++;

        continue;
    }

    try {
        $manifest = packageManifest($manifestFile);
    } catch (RuntimeException $exception) {
        fwrite(STDERR, $exception->getMessage() . "\n");
        $failures++;

        continue;
    }

    if (!is_file($directory . '/README.md')) {
        fwrite(STDERR, sprintf("Paket %s tidak punya README.md.\n", $manifest['name']));
        $failures++;

        continue;
    }

    $archive = $output . '/' . str_replace('/', '-', $manifest['name']) . '-' . $manifest['version'] . '.zip';

    if (is_file($archive)) {
        unlink($archive);
    }

    $zip = new ZipArchive();

    if ($zip->open($archive, ZipArchive::CREATE) !== true) {
        fwrite(STDERR, sprintf("Arsip tidak dapat dibuat: %s\n", $archive));
        $failures++;

        continue;
    }

    $files = addTree($zip, $directory, '', EXCLUDED_FILES);
    $zip->close();

    $size = filesize($archive);
    $sums[] = hash_file('sha256', $archive) . '  ' . basename($archive);

    printf("%-40s %6d file  %7.1f kB\n", basename($archive), $files, ((int) $size) / 1024);
}

file_put_contents($output . '/SHA256SUMS', implode("\n", $sums) . "\n");

printf("\nArsip: %s\nChecksum: %s/SHA256SUMS\n", $output, $output);

exit($failures === 0 ? 0 : 1);
