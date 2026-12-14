<?php

declare(strict_types=1);

/**
 * Runs after `composer create-project smilecore/app`.
 *
 * Composer has already installed the dependencies in this directory. The script only
 * prepares the local environment: copy `.env.example`, set a project name from the
 * directory, generate `APP_KEY`, and create the writable storage directories.
 *
 * It is idempotent: running it again keeps an existing `.env` and `APP_KEY`, so a
 * developer does not lose local configuration.
 */

$root = dirname(__DIR__);

/**
 * @return array<string, string>
 */
function readEnv(string $file): array
{
    $values = [];

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim($value, " \t\"");
    }

    return $values;
}

function setEnvValue(string $contents, string $key, string $value): string
{
    $needsQuotes = $value === '' || preg_match('/[\s#"\'\\\\]/', $value) === 1;
    $line = $key . '=' . ($needsQuotes ? '"' . addcslashes($value, "\\\"") . '"' : $value);

    if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $contents) === 1) {
        return (string) preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', $line, $contents, 1);
    }

    return rtrim($contents, "\n") . "\n" . $line . "\n";
}

function appName(string $root): string
{
    $name = basename(rtrim($root, '/\\'));

    if ($name === '' || $name === '.' || $name === '..') {
        return 'SmileCore App';
    }

    return str_replace(['-', '_'], ' ', $name);
}

$envFile = $root . '/.env';
$example = $root . '/.env.example';

if (!is_file($envFile)) {
    if (!is_file($example)) {
        fwrite(STDERR, "File .env.example tidak ditemukan; lewati penyiapan .env.\n");
    } else {
        copy($example, $envFile);
        @chmod($envFile, 0600);
    }
}

if (is_file($envFile)) {
    $contents = (string) file_get_contents($envFile);
    $current = readEnv($envFile);

    if (($current['APP_NAME'] ?? '') === '') {
        $contents = setEnvValue($contents, 'APP_NAME', appName($root));
    }

    if (($current['APP_KEY'] ?? '') === '') {
        $contents = setEnvValue($contents, 'APP_KEY', bin2hex(random_bytes(32)));
    }

    file_put_contents($envFile, rtrim($contents, "\n") . "\n");
}

$directories = [
    'storage/app',
    'storage/framework/cache',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
    'bootstrap/cache',
];

foreach ($directories as $directory) {
    $path = $root . '/' . $directory;

    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }
}

$name = is_file($envFile) ? (readEnv($envFile)['APP_NAME'] ?? 'SmileCore App') : 'SmileCore App';

fwrite(STDOUT, sprintf(
    "%s siap. Langkah berikutnya:\n"
    . "  1. Atur DB_* di .env, lalu buat database-nya.\n"
    . "  2. php smile migrate\n"
    . "  3. php smile serve\n",
    $name,
));
