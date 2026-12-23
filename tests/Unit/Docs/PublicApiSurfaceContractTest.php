<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SmileCore\Cli\Application;
use SmileCore\Cli\Support\ExitCode;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Menjaga §2c–§2f `docs/api-php.md` tetap sama dengan kode: nilai default config
 * yang dikirim, argumen/opsi/exit code command, skema tabel auth (termasuk index,
 * unique, default, nullable), dan placeholder stub.
 */
final class PublicApiSurfaceContractTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    private const DOC = self::ROOT . '/docs/api-php.md';

    /** Command bawaan Symfony Console, bukan bagian permukaan SmileCore. */
    private const SYMFONY_COMMANDS = ['completion', 'help', 'list', '_complete'];

    /** Opsi global Symfony yang tidak diulang di §2d. */
    private const GLOBAL_OPTIONS = [
        'help',
        'quiet',
        'verbose',
        'version',
        'ansi',
        'no-ansi',
        'no-interaction',
    ];

    public function testConfigDefaultsMatchShippedConfig(): void
    {
        $documented = $this->documentedConfigDefaults();
        $actual = $this->shippedConfig();
        $problems = [];

        foreach ($documented as $key => $default) {
            $resolved = $this->resolveKey($actual, $key);

            if (!$resolved['found']) {
                $problems[] = sprintf('§2c: key `%s` tidak ada di file config bawaan.', $key);

                continue;
            }

            $value = $resolved['value'];

            if ($default === 'array') {
                if (!is_array($value)) {
                    $problems[] = sprintf('§2c: `%s` didokumentasikan `array`, kode berisi %s.', $key, get_debug_type($value));
                }

                continue;
            }

            if (preg_match('/^([A-Za-z0-9_\\\\]+)::([A-Z_][A-Z0-9_]*)$/', $default, $constant) === 1) {
                $name = $constant[1] . '::' . $constant[2];

                if (!defined($name)) {
                    $problems[] = sprintf('§2c: konstanta `%s` untuk `%s` tidak terdefinisi.', $name, $key);

                    continue;
                }

                if ($value !== constant($name)) {
                    $problems[] = sprintf(
                        '§2c: `%s` default di dokumen (%s) berbeda dari config bawaan (%s).',
                        $key,
                        $name,
                        $this->encode($value),
                    );
                }

                continue;
            }

            $decoded = json_decode($default, true);

            if ($decoded === null && $default !== 'null') {
                $problems[] = sprintf('§2c: default `%s` untuk `%s` bukan JSON yang valid.', $default, $key);

                continue;
            }

            if ($value !== $decoded) {
                $problems[] = sprintf(
                    '§2c: `%s` default di dokumen (%s) berbeda dari config bawaan (%s).',
                    $key,
                    $this->encode($decoded),
                    $this->encode($value),
                );
            }
        }

        foreach (array_keys($actual) as $section) {
            $covered = isset($documented[$section]);

            foreach (array_keys($documented) as $key) {
                if (str_starts_with($key, $section . '.')) {
                    $covered = true;

                    break;
                }
            }

            if (!$covered) {
                $problems[] = sprintf('§2c: section config `%s` belum didokumentasikan.', $section);
            }
        }

        self::assertSame([], $problems, "§2c menyimpang dari config bawaan:\n- " . implode("\n- ", $problems));
    }

    public function testCliSurfaceMatchesTheConsole(): void
    {
        $documented = $this->documentedCliSurface();
        $actual = $this->consoleSurface();
        $problems = [];

        foreach (array_diff_key($documented, $actual) as $name => $row) {
            $problems[] = sprintf('§2d: command `%s` tidak terdaftar di CLI.', $name);
        }

        foreach (array_diff_key($actual, $documented) as $name => $row) {
            $problems[] = sprintf('§2d: command `%s` belum punya argumen/opsi di dokumen.', $name);
        }

        foreach (array_intersect_key($documented, $actual) as $name => $row) {
            if ($row === $actual[$name]) {
                continue;
            }

            $problems[] = sprintf(
                '§2d: `%s` di dokumen %s, di CLI %s.',
                $name,
                $this->encode($row),
                $this->encode($actual[$name]),
            );
        }

        self::assertSame([], $problems, "§2d menyimpang dari definisi command:\n- " . implode("\n- ", $problems));
    }

    public function testStubOutputPathsAreDocumentedAndValid(): void
    {
        $outputs = $this->documentedStubOutputs();
        $problems = [];

        foreach ($this->documentedStubs() as $path => $placeholders) {
            $output = $outputs[$path] ?? '';

            if ($output === '') {
                $problems[] = sprintf('§2f: stub `%s` belum punya path output.', $path);

                continue;
            }

            if (str_starts_with($output, '/') || str_contains($output, '..') || str_contains($output, '\\')) {
                $problems[] = sprintf('§2f: path output `%s` untuk `%s` harus relatif dan memakai `/`.', $output, $path);
            }

            preg_match_all('/\{([^}]+)\}/', $output, $tokens);

            foreach ($tokens[1] as $token) {
                if (!in_array($token, ['Model', 'Class', 'table', 'name', 'timestamp'], true)) {
                    $problems[] = sprintf('§2f: token `{%s}` di path output `%s` tidak dikenal.', $token, $path);
                }
            }
        }

        foreach (array_diff_key($outputs, $this->documentedStubs()) as $path => $output) {
            $problems[] = sprintf('§2f: path output untuk stub tak terdokumentasi `%s`.', $path);
        }

        self::assertSame([], $problems, "§2f path output menyimpang:\n- " . implode("\n- ", $problems));
    }

    public function testAuthSchemaMatchesMigrationStub(): void
    {
        $documented = $this->documentedAuthSchema();
        $actual = $this->authSchemaFromStub();
        $problems = [];

        foreach (array_diff_key($documented, $actual) as $table => $columns) {
            $problems[] = sprintf('§2e: tabel `%s` tidak dibuat migration stub.', $table);
        }

        foreach (array_diff_key($actual, $documented) as $table => $columns) {
            $problems[] = sprintf('§2e: tabel `%s` belum didokumentasikan.', $table);
        }

        foreach (array_intersect_key($documented, $actual) as $table => $columns) {
            if ($columns === $actual[$table]) {
                continue;
            }

            $problems[] = sprintf(
                '§2e: kolom `%s` di dokumen %s, di migration %s.',
                $table,
                $this->encode($columns),
                $this->encode($actual[$table]),
            );
        }

        self::assertSame([], $problems, "§2e menyimpang dari migration stub:\n- " . implode("\n- ", $problems));
    }

    public function testStubFilesAndPlaceholdersAreAllDocumented(): void
    {
        $documented = $this->documentedStubs();
        $actual = $this->stubPlaceholders();
        $problems = [];

        foreach (array_diff_key($documented, $actual) as $path => $placeholders) {
            $problems[] = sprintf('§2f: stub `%s` tidak ada di packages.', $path);
        }

        foreach (array_diff_key($actual, $documented) as $path => $placeholders) {
            $problems[] = sprintf('§2f: stub `%s` belum didokumentasikan.', $path);
        }

        foreach (array_intersect_key($documented, $actual) as $path => $placeholders) {
            if ($placeholders === $actual[$path]) {
                continue;
            }

            $problems[] = sprintf(
                '§2f: placeholder `%s` di dokumen %s, di stub %s.',
                $path,
                $this->encode($placeholders),
                $this->encode($actual[$path]),
            );
        }

        self::assertSame([], $problems, "§2f menyimpang dari stub:\n- " . implode("\n- ", $problems));
    }

    /**
     * @return array<string, string>
     */
    private function documentedConfigDefaults(): array
    {
        $rows = [];

        foreach ($this->sectionLines('### 2c.', '### 2d.') as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            if (preg_match('/^`([a-z0-9_.]+)`$/', trim($cells[1] ?? ''), $match) !== 1) {
                continue;
            }

            $default = trim($cells[2] ?? '');

            if (str_starts_with($default, '`') && str_ends_with($default, '`')) {
                $default = substr($default, 1, -1);
            }

            $rows[$match[1]] = $default;
        }

        self::assertNotSame([], $rows, '§2c tidak memuat tabel default config.');

        return $rows;
    }

    /**
     * @return array<string, array{arguments: list<string>, options: list<string>, exit: list<int>}>
     */
    private function documentedCliSurface(): array
    {
        $rows = [];

        foreach ($this->sectionLines('### 2d.', '### 2e.') as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            if (preg_match('/^`([a-z0-9:_-]+)`$/', trim($cells[1] ?? ''), $match) !== 1) {
                continue;
            }

            $rows[$match[1]] = [
                'arguments' => $this->tokensIn($cells[2] ?? ''),
                'options' => $this->tokensIn($cells[3] ?? ''),
                'exit' => $this->intTokensIn($cells[4] ?? ''),
            ];
        }

        self::assertNotSame([], $rows, '§2d tidak memuat tabel command.');

        return $rows;
    }

    /**
     * @return array<string, list<string>>
     */
    private function documentedAuthSchema(): array
    {
        $rows = [];

        foreach ($this->sectionLines('### 2e.', '### 2f.') as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            if (preg_match('/^`([a-z_]+)`$/', trim($cells[1] ?? ''), $match) !== 1) {
                continue;
            }

            $rows[$match[1]] = $this->tokensIn($cells[2] ?? '');
        }

        self::assertNotSame([], $rows, '§2e tidak memuat tabel skema auth.');

        return $rows;
    }

    /**
     * @return array<string, list<string>>
     */
    private function documentedStubs(): array
    {
        $rows = [];

        foreach ($this->sectionLines('### 2f.', "\n## 3.") as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            if (preg_match('/^`(packages\/[^`]+)`$/', trim($cells[1] ?? ''), $match) !== 1) {
                continue;
            }

            $rows[$match[1]] = $this->tokensIn($cells[2] ?? '');
        }

        self::assertNotSame([], $rows, '§2f tidak memuat tabel stub.');

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    private function documentedStubOutputs(): array
    {
        $rows = [];

        foreach ($this->sectionLines('### 2f.', "\n## 3.") as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            if (preg_match('/^`(packages\/[^`]+)`$/', trim($cells[1] ?? ''), $match) !== 1) {
                continue;
            }

            $output = trim($cells[3] ?? '');

            if (str_starts_with($output, '`') && str_ends_with($output, '`')) {
                $output = substr($output, 1, -1);
            }

            $rows[$match[1]] = $output;
        }

        self::assertNotSame([], $rows, '§2f tidak memuat path output stub.');

        return $rows;
    }

    /**
     * Baris di antara dua penanda bagian dokumen.
     *
     * @return list<string>
     */
    private function sectionLines(string $start, string $end): array
    {
        $doc = (string) file_get_contents(self::DOC);
        $from = strpos($doc, "\n" . $start);
        $to = strpos($doc, "\n" . ltrim($end));

        self::assertIsInt($from, sprintf('Dokumen API publik tidak punya bagian `%s`.', $start));
        self::assertIsInt($to, sprintf('Dokumen API publik tidak punya penanda `%s`.', $end));

        return explode("\n", substr($doc, (int) $from, (int) $to - (int) $from));
    }

    /**
     * @return list<string>
     */
    private function tokensIn(string $cell): array
    {
        preg_match_all('/`([^`]+)`/', $cell, $matches);

        return $matches[1];
    }

    /**
     * @return list<int>
     */
    private function intTokensIn(string $cell): array
    {
        $values = [];

        foreach ($this->tokensIn($cell) as $token) {
            self::assertMatchesRegularExpression('/^\d+$/', $token, sprintf('Exit code `%s` bukan angka.', $token));
            $values[] = (int) $token;
        }

        sort($values);

        return $values;
    }

    /**
     * Nilai config dari file bawaan: skeleton untuk key non-auth, stub installer
     * untuk `auth.*`. Setiap key `env(...)` dihitung tanpa environment eksternal.
     *
     * @return array<string, mixed>
     */
    private function shippedConfig(): array
    {
        $values = [];

        foreach (glob(self::ROOT . '/packages/appskeleton/config/*.php') ?: [] as $file) {
            $values[basename($file, '.php')] = $this->requireConfig($file);
        }

        $stub = (string) file_get_contents(self::ROOT . '/packages/auth/stubs/config.php');
        $stub = str_replace('{{REGISTRATION}}', 'false', $stub);
        $temporary = tempnam(sys_get_temp_dir(), 'smilecore-auth-config-');

        self::assertIsString($temporary);
        file_put_contents($temporary, $stub);

        try {
            $values['auth'] = $this->requireConfig($temporary);
        } finally {
            @unlink($temporary);
        }

        self::assertNotSame([], $values, 'Tidak ada file config bawaan yang terbaca.');

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireConfig(string $file): array
    {
        $source = (string) file_get_contents($file);
        preg_match_all('/env\(\'([A-Z0-9_]+)\'/', $source, $matches);
        $saved = [];

        foreach (array_unique($matches[1]) as $key) {
            $saved[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
                'process' => getenv($key),
            ];
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }

        try {
            $values = require $file;
        } finally {
            foreach ($saved as $key => $previous) {
                if ($previous['env'] !== null) {
                    $_ENV[$key] = $previous['env'];
                }

                if ($previous['server'] !== null) {
                    $_SERVER[$key] = $previous['server'];
                }

                if ($previous['process'] !== false) {
                    putenv($key . '=' . $previous['process']);
                }
            }
        }

        if (!is_array($values)) {
            self::fail(sprintf('File config `%s` tidak mengembalikan array.', $file));
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array{found: bool, value: mixed}
     */
    private function resolveKey(array $values, string $key): array
    {
        $cursor = $values;

        foreach (explode('.', $key) as $part) {
            if (!is_array($cursor) || !array_key_exists($part, $cursor)) {
                return ['found' => false, 'value' => null];
            }

            $cursor = $cursor[$part];
        }

        return ['found' => true, 'value' => $cursor];
    }

    /**
     * @return array<string, array{arguments: list<string>, options: list<string>, exit: list<int>}>
     */
    private function consoleSurface(): array
    {
        $surface = [];

        foreach ((new Application())->all() as $name => $command) {
            if (in_array($name, self::SYMFONY_COMMANDS, true)) {
                continue;
            }

            $definition = $command->getDefinition();
            $arguments = [];
            $options = [];

            foreach ($definition->getArguments() as $argument) {
                $arguments[] = $argument->getName() . ($argument->isRequired() ? '' : '?');
            }

            foreach ($definition->getOptions() as $option) {
                if (in_array($option->getName(), self::GLOBAL_OPTIONS, true)) {
                    continue;
                }

                $options[] = '--' . $option->getName();
            }

            $surface[$name] = [
                'arguments' => $arguments,
                'options' => $options,
                'exit' => $this->commandExitCodes($command),
            ];
        }

        ksort($surface);

        return $surface;
    }

    /**
     * Kode yang mungkin dikembalikan kelas command (dan parent non-Symfony-nya).
     * Nilai dari exception handler global atau proses yang tidak pernah kembali
     * (mis. `serve` yang berjalan terus) tidak tercakup.
     *
     * @return list<int>
     */
    private function commandExitCodes(Command $command): array
    {
        $constants = (new \ReflectionClass(ExitCode::class))->getConstants();
        $root = (string) realpath(self::ROOT);
        $codes = [];
        $class = new \ReflectionClass($command);

        while ($class !== false) {
            $file = $class->getFileName();

            if (!is_string($file) || !str_starts_with((string) realpath($file), $root . '/packages/')) {
                break;
            }

            preg_match_all('/ExitCode::([A-Z_]+)/', (string) file_get_contents($file), $matches);

            foreach ($matches[1] as $name) {
                self::assertArrayHasKey($name, $constants, sprintf('Command `%s` memakai ExitCode::%s yang tidak ada.', (string) $command->getName(), $name));
                $codes[] = $constants[$name];
            }

            $class = $class->getParentClass();
        }

        $codes = array_values(array_unique($codes));
        sort($codes);

        return $codes;
    }

    public function testHelperReadConfigKeysAreDocumented(): void
    {
        $documented = array_keys($this->documentedConfigDefaults());
        $sources = [
            'packages/cli/src/Command/DbBackupCommand.php' => ['prefix' => 'database.connections.mysql.', 'exact' => true],
            'packages/framework/src/Notification/NotificationServiceProvider.php' => ['prefix' => 'notification.channels.', 'exact' => false],
            'packages/framework/src/Queue/QueueServiceProvider.php' => ['prefix' => 'queue.', 'exact' => false],
        ];
        $problems = [];

        foreach ($sources as $file => $rule) {
            $contents = (string) file_get_contents(self::ROOT . '/' . $file);
            preg_match_all('/->(?:stringValue|intValue)\(\s*\$[A-Za-z_]+\s*,\s*\'([a-z0-9_]+)\'/', $contents, $matches);
            $keys = $matches[1];

            if ($rule['exact']) {
                preg_match_all('/\$config\[\'([a-z0-9_]+)\'\]/', $contents, $direct);
                $keys = array_merge($keys, $direct[1]);
            }

            foreach (array_unique($keys) as $key) {
                $found = false;

                foreach ($documented as $documentedKey) {
                    if (!str_starts_with($documentedKey, $rule['prefix'])) {
                        continue;
                    }

                    if ($rule['exact'] ? $documentedKey === $rule['prefix'] . $key : str_ends_with($documentedKey, '.' . $key)) {
                        $found = true;

                        break;
                    }
                }

                if (!$found) {
                    $problems[] = sprintf('%s membaca `%s` lewat helper, tetapi §2c tidak memuat key di bawah `%s`.', $file, $key, $rule['prefix']);
                }
            }
        }

        sort($problems);
        self::assertSame([], $problems, "Config key helper belum terdokumentasi:\n- " . implode("\n- ", $problems));
    }

    public function testExitCodeReferenceMatchesConstants(): void
    {
        $documented = $this->documentedExitCodes();
        $constants = (new \ReflectionClass(ExitCode::class))->getConstants();
        $actual = [];

        foreach ($constants as $name => $value) {
            self::assertIsInt($value, sprintf('ExitCode::%s bukan integer.', $name));
            $actual[$value] = $name;
        }

        ksort($actual);
        ksort($documented);

        self::assertSame($actual, $documented, 'Tabel exit code di docs/cli.md menyimpang dari SmileCore\\Cli\\Support\\ExitCode.');
    }

    public function testUncaughtExceptionUsesFailureExitCode(): void
    {
        $app = new Application();
        $app->setAutoExit(false);
        $app->add(new class () extends Command {
            protected function configure(): void
            {
                $this->setName('test:throw');
            }

            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                throw new RuntimeException('boom');
            }
        });

        $code = $app->run(new ArrayInput(['command' => 'test:throw']), new BufferedOutput());

        self::assertSame(ExitCode::FAILURE, $code);
    }

    /**
     * @return array<int, string>
     */
    private function documentedExitCodes(): array
    {
        $doc = (string) file_get_contents(self::ROOT . '/docs/cli.md');
        $start = strpos($doc, "\n## Exit code");
        $end = strpos($doc, "\n## Generator dan konflik file");

        self::assertIsInt($start, 'docs/cli.md tidak punya bagian Exit code.');
        self::assertIsInt($end, 'docs/cli.md tidak punya penanda setelah Exit code.');

        $rows = [];

        foreach (explode("\n", substr($doc, (int) $start, (int) $end - (int) $start)) as $line) {
            if (preg_match('/^\|\s*(\d+)\s*\|\s*(.+?)\s*\|$/', $line, $match) !== 1) {
                continue;
            }

            $meaning = trim($match[2]);
            self::assertNotSame('', $meaning, 'Arti exit code kosong di docs/cli.md.');
            $rows[(int) $match[1]] = $this->constantNameFor($meaning);
        }

        self::assertNotSame([], $rows, 'docs/cli.md tidak memuat tabel exit code.');

        return $rows;
    }

    private function constantNameFor(string $meaning): string
    {
        $names = [
            'Sukses' => 'SUCCESS',
            'Error umum' => 'FAILURE',
            'Kesalahan penggunaan' => 'USAGE',
            'Environment/config' => 'CONFIG',
            'Database tidak tersedia' => 'DATABASE',
            'Validasi input' => 'VALIDATION',
            'Resource tidak ditemukan' => 'NOT_FOUND',
            'Konflik file' => 'CONFLICT',
            'Prasyarat tidak terpenuhi' => 'PRECONDITION',
            'Dibatalkan pengguna' => 'CANCELLED',
        ];

        foreach ($names as $prefix => $name) {
            if (str_starts_with($meaning, $prefix)) {
                return $name;
            }
        }

        self::fail(sprintf('Arti exit code di docs/cli.md tidak dikenali: %s', $meaning));
    }

    /**
     * @return array<string, list<string>>
     */
    private function authSchemaFromStub(): array
    {
        $source = (string) file_get_contents(self::ROOT . '/packages/auth/stubs/migration.php');
        preg_match_all(
            '/\$schema->create\(\'([a-z_]+)\',\s*function \(Blueprint \$table\): void \{(.*?)\n\s*\}\);/s',
            $source,
            $blocks,
            PREG_SET_ORDER,
        );

        $tables = [];

        foreach ($blocks as $block) {
            preg_match_all('/\$table->([a-zA-Z]+)\((.*?)\)((?:->[a-zA-Z]+\([^)]*\))*);/', $block[2], $calls, PREG_SET_ORDER);
            $columns = [];

            foreach ($calls as $call) {
                $method = $call[1];

                if ($method === 'timestamps') {
                    $columns[] = 'created_at (dateTime)';
                    $columns[] = 'updated_at (dateTime)';

                    continue;
                }

                if ($method === 'id') {
                    $columns[] = 'id (id)';

                    continue;
                }

                if (preg_match('/\'([a-z_]+)\'/', $call[2], $column) !== 1) {
                    continue;
                }

                $length = preg_match('/,\s*(\d+)/', $call[2], $match) === 1 ? ' ' . $match[1] : '';
                $columns[] = $column[1] . ' (' . $method . $length . $this->columnModifiers($call[3] ?? '') . ')';
            }

            $tables[$block[1]] = $columns;
        }

        self::assertNotSame([], $tables, 'Migration stub auth tidak memuat tabel.');

        return $tables;
    }

    /**
     * Index/unique/default/nullable dari rantai modifier pada satu kolom.
     * Urutan kanonik: nullable, unique, index, default.
     */
    private function columnModifiers(string $chain): string
    {
        preg_match_all('/->([a-zA-Z]+)\(([^)]*)\)/', $chain, $calls, PREG_SET_ORDER);
        $found = [];

        foreach ($calls as $call) {
            $method = $call[1];

            if ($method === 'default') {
                $found['default'] = 'default ' . trim($call[2], " \t\n\r\0\x0B'\"");

                continue;
            }

            if (in_array($method, ['nullable', 'unique', 'index'], true)) {
                $found[$method] = $method;

                continue;
            }

            self::fail(sprintf('Modifier kolom `%s` belum didukung test kontrak.', $method));
        }

        $ordered = [];

        foreach (['nullable', 'unique', 'index', 'default'] as $key) {
            if (isset($found[$key])) {
                $ordered[] = $found[$key];
            }
        }

        return $ordered === [] ? '' : ', ' . implode(', ', $ordered);
    }

    /**
     * @return array<string, list<string>>
     */
    private function stubPlaceholders(): array
    {
        $stubs = [];

        foreach (glob(self::ROOT . '/packages/*/stubs') ?: [] as $directory) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }

                $path = str_replace('\\', '/', (string) $file->getPathname());
                $relative = substr($path, strlen(self::ROOT) + 1);
                preg_match_all('/\{\{([A-Z0-9_]+)\}\}/', (string) file_get_contents($path), $matches);
                $placeholders = array_values(array_unique($matches[1]));
                sort($placeholders);
                $stubs[$relative] = $placeholders;
            }
        }

        ksort($stubs);

        self::assertNotSame([], $stubs, 'Tidak ada file stub yang ditemukan.');

        return $stubs;
    }

    private function encode(mixed $value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES);

        return $encoded === false ? get_debug_type($value) : $encoded;
    }
}
