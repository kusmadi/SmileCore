<?php

declare(strict_types=1);

/**
 * Builds a throwaway SmileCore application for the browser tests.
 *
 * The app is assembled from `packages/appskeleton`, wired to a dedicated database whose
 * name must end in `_e2e`, then auth, the admin panel, and one CRUD resource are generated
 * with the real CLI. Nothing outside tests/e2e/.work and that database is touched.
 */

$root = getenv('E2E_ROOT');

if (!is_string($root) || $root === '' || !is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "E2E_ROOT harus menunjuk root repo dengan vendor/autoload.php.\n");
    exit(1);
}

$port = getenv('E2E_PORT');
$port = is_string($port) && $port !== '' ? (int) $port : 8123;

$database = getenv('E2E_DB_DATABASE');
$database = is_string($database) && $database !== '' ? $database : 'smilecore_e2e';
$host = getenv('E2E_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('E2E_DB_PORT') ?: '3306';
$username = getenv('E2E_DB_USERNAME') ?: 'root';
$password = getenv('E2E_DB_PASSWORD') ?: '';

if (preg_match('/^[A-Za-z0-9_]+_e2e$/', $database) !== 1) {
    fwrite(STDERR, "E2E_DB_DATABASE harus berakhiran _e2e agar data uji tidak menimpa data lain.\n");
    exit(1);
}

$app = $root . '/tests/e2e/.work/app';
$skeleton = $root . '/packages/appskeleton';

function removeTree(string $path): void
{
    if (!is_dir($path)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($iterator as $item) {
        if ($item->isLink() || $item->isFile()) {
            unlink($item->getPathname());
        } else {
            rmdir($item->getPathname());
        }
    }

    rmdir($path);
}

function copyTree(string $source, string $target): void
{
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($iterator as $item) {
        $destination = $target . '/' . $iterator->getSubPathname();

        if ($item->isDir()) {
            if (!is_dir($destination)) {
                mkdir($destination, 0775, true);
            }

            continue;
        }

        $directory = dirname($destination);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        copy($item->getPathname(), $destination);
    }
}

function writeFile(string $path, string $contents): void
{
    $directory = dirname($path);

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Tidak dapat membuat direktori ' . $directory);
    }

    file_put_contents($path, $contents);
}

/**
 * @param list<string> $arguments
 */
function smile(string $root, string $app, array $arguments): void
{
    $command = sprintf(
        'cd %s && %s %s %s',
        escapeshellarg($app),
        escapeshellarg(PHP_BINARY),
        escapeshellarg($root . '/packages/cli/bin/smile'),
        implode(' ', array_map('escapeshellarg', $arguments)),
    );

    echo '$ smile ' . implode(' ', $arguments) . "\n";
    passthru($command, $status);

    if ($status !== 0) {
        throw new RuntimeException(sprintf('perintah gagal (%d): smile %s', $status, implode(' ', $arguments)));
    }
}

function shell(string $command, string $cwd): void
{
    echo '$ ' . $command . "\n";
    passthru(sprintf('cd %s && %s', escapeshellarg($cwd), $command), $status);

    if ($status !== 0) {
        throw new RuntimeException(sprintf('perintah gagal (%d): %s', $status, $command));
    }
}

echo "== E2E: menyiapkan aplikasi di {$app}\n";

// Dedicated database, recreated from scratch so no previous or production data is read.
try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $dbPort),
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
} catch (PDOException $exception) {
    fwrite(STDERR, "Database uji tidak dapat dihubungi: {$exception->getMessage()}\n");
    exit(1);
}

$quoted = '`' . str_replace('`', '``', $database) . '`';
$pdo->exec('DROP DATABASE IF EXISTS ' . $quoted);
$pdo->exec('CREATE DATABASE ' . $quoted . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

removeTree($app);
copyTree($skeleton, $app);

writeFile($app . '/composer.json', json_encode([
    'name' => 'smilecodes/e2e-fixture',
    'type' => 'project',
    'require' => ['php' => '>=8.3'],
    'autoload' => [
        'psr-4' => [
            'App\\' => 'app/',
            'Database\\Factories\\' => 'database/factories/',
            'Database\\Seeders\\' => 'database/seeders/',
        ],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

// The fixture reuses the repository autoloader instead of running composer install.
writeFile($app . '/vendor/autoload.php', sprintf(<<<'PHP'
<?php

declare(strict_types=1);

require %s;

spl_autoload_register(static function (string $class): void {
    $map = [
        'App\\' => __DIR__ . '/../app/',
        'Database\\Factories\\' => __DIR__ . '/../database/factories/',
        'Database\\Seeders\\' => __DIR__ . '/../database/seeders/',
    ];

    foreach ($map as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $file = $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
});
PHP, var_export($root . '/vendor/autoload.php', true)));

writeFile($app . '/.env', implode("\n", [
    'APP_NAME="SmileCore E2E"',
    'APP_ENV=local',
    'APP_DEBUG=true',
    'APP_KEY=' . bin2hex(random_bytes(32)),
    'APP_URL=http://127.0.0.1:' . $port,
    'APP_TIMEZONE=Asia/Jakarta',
    'APP_LOCALE=id',
    '',
    'SESSION_DRIVER=file',
    'SESSION_COOKIE=smile_session',
    '',
    'DB_CONNECTION=mysql',
    'DB_HOST=' . $host,
    'DB_PORT=' . $dbPort,
    'DB_DATABASE=' . $database,
    'DB_USERNAME=' . $username,
    'DB_PASSWORD=' . $password,
    '',
    'QUEUE_CONNECTION=sync',
    'MAIL_TRANSPORT=log',
    'MAIL_FROM=no-reply@localhost',
    'MAIL_FROM_NAME="SmileCore E2E"',
    'WEBHOOK_SECRET=',
    '',
]));

// Router for the PHP built-in server: everything that is not a real file goes to index.php.
writeFile($app . '/public/router.php', <<<'PHP'
<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) && $path !== '' ? $path : '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
PHP);

// Admin assets resolve @smilecore/aurora through the repository package.
$auroraLink = $app . '/vendor/smilecore/theme-aurora';

if (!is_dir(dirname($auroraLink))) {
    mkdir(dirname($auroraLink), 0775, true);
}

if (!is_link($auroraLink)) {
    symlink($root . '/packages/theme-aurora', $auroraLink);
}

writeFile($app . '/database/schema/students.php', <<<'PHP'
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'name' => ['type' => 'string', 'length' => 120, 'required' => true],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive'], 'default' => 'active'],
        'score' => ['type' => 'decimal', 'length' => 5, 'scale' => 2, 'nullable' => true],
    ],
];
PHP);

smile($root, $app, ['auth:install', '--preset=standard']);
smile($root, $app, ['make:admin', '--title=Admin E2E']);
smile($root, $app, ['bake', 'crud', 'Student', '--ui']);
smile($root, $app, ['migrate']);

smile($root, $app, ['make:role', 'Admin', '--system']);

foreach (['students.view', 'students.create', 'students.update', 'students.delete'] as $permission) {
    smile($root, $app, ['make:permission', $permission]);
    smile($root, $app, ['role:grant', 'Admin', $permission]);
}

echo "== E2E: membangun aset admin\n";
shell('npm install --no-audit --no-fund', $app . '/resources/js/admin');
shell('npm run build', $app . '/resources/js/admin');

echo "== E2E: membuat user uji\n";

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $dbPort, $database),
    $username,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

$now = gmdate('Y-m-d H:i:s');
$email = 'e2e@example.test';
$hash = password_hash('e2e-password-123', PASSWORD_DEFAULT);

$statement = $pdo->prepare(
    'insert into users (name, email, password, status, created_at, updated_at) values (?, ?, ?, ?, ?, ?)',
);
$statement->execute(['Admin E2E', $email, $hash, 'active', $now, $now]);
$userId = (int) $pdo->lastInsertId();

$role = $pdo->prepare('select id from roles where name = ?');
$role->execute(['Admin']);
$roleId = (int) $role->fetchColumn();

if ($roleId < 1) {
    throw new RuntimeException('Role Admin tidak ditemukan setelah role:grant.');
}

$pivot = $pdo->prepare('insert into user_role (user_id, role_id, created_at, updated_at) values (?, ?, ?, ?)');
$pivot->execute([$userId, $roleId, $now, $now]);

writeFile($app . '/.e2e-ready', (string) time());

echo "== E2E: siap (user {$email}, database {$database}, port {$port})\n";
