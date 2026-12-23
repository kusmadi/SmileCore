<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * Menjaga §2b (signature method publik) dan §2c (config key publik) di
 * `docs/api-php.md` tetap sama dengan kode.
 *
 * Signature dibandingkan persis: nama method, urutan dan nama parameter, tipe,
 * penanda optional, dan tipe balik. Nilai default config, argumen/opsi CLI, skema tabel
 * auth, dan placeholder stub dibekukan di `PublicApiSurfaceContractTest`; anotasi
 * `@deprecated` dibekukan di §2g dan diperiksa oleh test di kelas ini.
 */
final class PublicApiSignatureContractTest extends TestCase
{
    private const PACKAGES = __DIR__ . '/../../../packages';

    private const DOC = __DIR__ . '/../../../docs/api-php.md';

    /**
     * @var array<string, bool>|null fqcn => internal
     */
    private static ?array $discovered = null;

    public function testDocumentedSignaturesMatchTheCode(): void
    {
        [$actual, $problems] = $this->actualSignatures();
        $documented = $this->documentedSignatures();

        foreach ($documented as $class => $lines) {
            if (!isset($actual[$class])) {
                $problems[] = sprintf('§2b mencantumkan class `%s` yang bukan kelas publik non-`@internal`.', $class);

                continue;
            }

            foreach (array_diff($lines, $actual[$class]) as $line) {
                $problems[] = sprintf('§2b: `%s` mencantumkan `%s` yang tidak ada di kode.', $class, $line);
            }
        }

        foreach ($actual as $class => $lines) {
            if (!isset($documented[$class])) {
                $problems[] = sprintf('Class publik `%s` tidak punya daftar signature di §2b.', $class);

                continue;
            }

            foreach (array_diff($lines, $documented[$class]) as $line) {
                $problems[] = sprintf('§2b: `%s` belum mencantumkan `%s`.', $class, $line);
            }
        }

        self::assertSame([], $problems, "§2b menyimpang dari kode:\n- " . implode("\n- ", $problems));
    }

    public function testDocumentedSignatureOrderMatchesCode(): void
    {
        [$actual] = $this->actualSignatures();
        $documented = $this->documentedSignatures();
        $problems = [];

        foreach ($documented as $class => $lines) {
            if (!isset($actual[$class])) {
                continue;
            }

            $documentedOrder = array_values(array_intersect($lines, $actual[$class]));
            $actualOrder = array_values(array_intersect($actual[$class], $lines));

            if ($documentedOrder !== $actualOrder) {
                $problems[] = sprintf(
                    '§2b: urutan signature `%s` di dokumen %s, di kode %s.',
                    $class,
                    implode(', ', $documentedOrder),
                    implode(', ', $actualOrder),
                );
            }
        }

        self::assertSame([], $problems, "§2b: urutan signature menyimpang dari kode:\n- " . implode("\n- ", $problems));
    }

    public function testPublicSignaturesDoNotExposeInternalTypes(): void
    {
        $internal = [];

        foreach ($this->discovered() as $fqcn => $isInternal) {
            if ($isInternal) {
                $internal[] = $fqcn;
            }
        }

        [$actual] = $this->actualSignatures();
        $problems = [];

        foreach ($actual as $class => $lines) {
            foreach ($lines as $line) {
                foreach ($this->typesIn($line) as $type) {
                    if (in_array($type, $internal, true)) {
                        $problems[] = sprintf('`%s` memakai tipe `@internal` `%s` di signature publik.', $class, $type);
                    }
                }
            }
        }

        self::assertSame([], $problems, "Signature publik membocorkan tipe internal:\n- " . implode("\n- ", $problems));
    }

    public function testDeprecatedAnnotationsAreDocumented(): void
    {
        $actual = $this->deprecatedInCode();
        sort($actual);

        $documented = $this->documentedDeprecated();

        self::assertSame(
            $documented,
            $actual,
            "Anotasi `@deprecated` di kode tidak sama dengan §2g:\n- kode: "
            . implode(', ', $actual)
            . "\n- dokumen: "
            . implode(', ', $documented),
        );
    }

    public function testEveryScannedConfigKeyIsDocumented(): void
    {
        $missing = array_values(array_diff($this->scannedConfigKeys(), $this->documentedConfigKeys()));
        sort($missing);

        self::assertSame([], $missing, "Config key berikut dibaca kode tetapi belum ada di §2c:\n- " . implode("\n- ", $missing));
    }

    public function testEveryDocumentedConfigKeyIsBackedByCode(): void
    {
        $scanned = $this->scannedConfigKeys();
        $source = $this->sourceText();
        $problems = [];

        foreach ($this->documentedConfigKeys() as $key) {
            if (in_array($key, $scanned, true)) {
                continue;
            }

            // Key bersarang (mis. auth.login.max_attempts, security.csp.enabled) dibaca
            // dari array section, jadi cukup salah satu prefiksnya yang terbaca/literal.
            $parts = explode('.', $key);
            $backed = false;

            for ($length = count($parts); $length > 0; $length--) {
                $prefix = implode('.', array_slice($parts, 0, $length));

                if (in_array($prefix, $scanned, true) || str_contains($source, "'" . $prefix . "'")) {
                    $backed = true;

                    break;
                }
            }

            if ($backed) {
                continue;
            }

            $problems[] = $key;
        }

        sort($problems);

        self::assertSame([], $problems, "Config key di §2c tidak ditemukan di kode:\n- " . implode("\n- ", $problems));
    }

    /**
     * @return array{0: array<string, list<string>>, 1: list<string>}
     */
    private function actualSignatures(): array
    {
        $signatures = [];
        $problems = [];

        foreach ($this->discovered() as $fqcn => $isInternal) {
            if ($isInternal) {
                continue;
            }

            try {
                $class = new ReflectionClass($fqcn);
            } catch (\Throwable $exception) {
                $problems[] = sprintf('Kelas publik `%s` gagal dimuat: %s', $fqcn, $exception->getMessage());

                continue;
            }

            $lines = [];

            foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $fqcn) {
                    continue;
                }

                $docblock = $method->getDocComment();

                if ($docblock !== false && str_contains($docblock, '@internal')) {
                    continue;
                }

                $lines[] = $this->signature($method);
            }

            $signatures[$fqcn] = $lines;
        }

        ksort($signatures);

        return [$signatures, $problems];
    }

    private function signature(ReflectionMethod $method): string
    {
        $class = $method->getDeclaringClass()->getName();
        $parts = [];

        foreach ($method->getParameters() as $parameter) {
            $part = '';

            if ($parameter->hasType()) {
                $part .= $this->typeName($parameter->getType(), $class) . ' ';
            }

            if ($parameter->isVariadic()) {
                $part .= '...';
            }

            if ($parameter->isPassedByReference()) {
                $part .= '&';
            }

            $part .= '$' . $parameter->getName();

            if ($parameter->isOptional()) {
                $part .= ' = optional';
            }

            $parts[] = $part;
        }

        $returnType = $method->getReturnType();
        $return = $method->isConstructor() || $returnType === null
            ? 'void'
            : $this->typeName($returnType, $class);

        return ($method->isStatic() ? 'static ' : '')
            . $method->getName()
            . '(' . implode(', ', $parts) . '): ' . $return;
    }

    /**
     * PHP 8.5 me-resolve `self`/`parent` menjadi nama kelas saat tipe di-cast ke
     * string; 8.3/8.4 mempertahankan kata kuncinya. §2b memakai `self`, jadi
     * normalkan kembali agar kontrak sama di semua versi PHP yang diuji CI.
     */
    private function typeName(\ReflectionType $type, string $class): string
    {
        $rendered = (string) $type;

        if (!str_contains($rendered, '\\')) {
            return $rendered;
        }

        $parent = get_parent_class($class);

        if (is_string($parent) && $parent !== '') {
            $rendered = $this->replaceTypeName($rendered, $parent, 'parent');
        }

        return $this->replaceTypeName($rendered, $class, 'self');
    }

    /**
     * Ganti satu nama tipe utuh (bukan prefiks dari nama lain), mis.
     * `SmileCore\Event\Event` tidak boleh mengubah `...\EventDispatcher`.
     */
    private function replaceTypeName(string $rendered, string $class, string $keyword): string
    {
        $pattern = '/(?<![A-Za-z0-9_\\\\])' . preg_quote($class, '/') . '(?![A-Za-z0-9_\\\\])/';

        return (string) preg_replace($pattern, $keyword, $rendered);
    }

    /**
     * Semua nama tipe yang muncul di satu baris signature.
     *
     * @return list<string>
     */
    private function typesIn(string $line): array
    {
        $signature = trim($line);
        $names = [];

        if (preg_match('/^(?:static )?[A-Za-z0-9_]+\((.*)\): (.+)$/', $signature, $match) === 1) {
            foreach (explode(', ', $match[1]) as $parameter) {
                if ($parameter === '') {
                    continue;
                }

                $space = strpos($parameter, ' ');

                if ($space === false) {
                    continue;
                }

                $names[] = substr($parameter, 0, $space);
            }

            $names[] = $match[2];
        }

        $types = [];

        foreach ($names as $name) {
            foreach (preg_split('/[|&]/', $name) ?: [] as $type) {
                $type = ltrim(trim($type), '?');

                if ($type !== '') {
                    $types[] = $type;
                }
            }
        }

        return $types;
    }

    /**
     * §2b: fqcn => daftar signature, urut seperti di dokumen.
     *
     * @return array<string, list<string>>
     */
    private function documentedSignatures(): array
    {
        $doc = (string) file_get_contents(self::DOC);
        $start = strpos($doc, "\n### 2b.");
        $end = strpos($doc, "\n### 2c.");

        self::assertIsInt($start, 'Dokumen API publik tidak punya bagian §2b.');
        self::assertIsInt($end, 'Dokumen API publik tidak punya bagian §2c.');

        $sections = [];
        $class = null;
        $started = false;

        foreach (explode("\n", substr($doc, (int) $start, (int) $end - (int) $start)) as $line) {
            if (str_starts_with($line, '#### ')) {
                $started = true;

                continue;
            }

            if (!$started || trim($line) === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, '  ')) {
                self::assertIsString($class, sprintf('Signature tanpa class di §2b: %s', $line));

                if ($class !== null) {
                    $sections[$class][] = trim($line);
                }

                continue;
            }

            $class = trim($line);
            $sections[$class] = [];
        }

        return $sections;
    }

    /**
     * @return list<string>
     */
    private function deprecatedInCode(): array
    {
        $deprecated = [];

        foreach ($this->discovered() as $fqcn => $isInternal) {
            $class = new ReflectionClass($fqcn);
            $docblock = $class->getDocComment();

            if ($docblock !== false && str_contains($docblock, '@deprecated')) {
                $deprecated[] = $fqcn;
            }

            foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $fqcn) {
                    continue;
                }

                $methodDoc = $method->getDocComment();

                if ($methodDoc !== false && str_contains($methodDoc, '@deprecated')) {
                    $deprecated[] = $fqcn . '::' . $method->getName();
                }
            }
        }

        return $deprecated;
    }

    /**
     * @return list<string>
     */
    private function documentedDeprecated(): array
    {
        $doc = (string) file_get_contents(self::DOC);
        $start = strpos($doc, "\n### 2g.");
        $end = strpos($doc, "\n## 3.");

        self::assertIsInt($start, 'Dokumen API publik tidak punya bagian §2g.');
        self::assertIsInt($end, 'Dokumen API publik tidak punya penanda §3.');

        $entries = [];

        foreach (explode("\n", substr($doc, (int) $start, (int) $end - (int) $start)) as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            $cell = trim($cells[1] ?? '');

            if (!str_starts_with($cell, '`') || !str_ends_with($cell, '`')) {
                continue;
            }

            $name = substr($cell, 1, -1);

            if ($name === '' || str_contains($name, ' ')) {
                continue;
            }

            $entries[] = $name;
        }

        sort($entries);

        return $entries;
    }

    /**
     * @return list<string>
     */
    private function documentedConfigKeys(): array
    {
        $doc = (string) file_get_contents(self::DOC);
        $start = strpos($doc, "\n### 2c.");
        $end = strpos($doc, "\n### 2d.");

        self::assertIsInt($start, 'Dokumen API publik tidak punya bagian §2c.');
        self::assertIsInt($end, 'Dokumen API publik tidak punya bagian §2d.');

        $keys = [];

        foreach (explode("\n", substr($doc, (int) $start, (int) $end - (int) $start)) as $line) {
            if (!str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            if (preg_match('/^`([a-z0-9_.]+)`$/', trim($cells[1] ?? ''), $match) !== 1) {
                continue;
            }

            $keys[] = $match[1];
        }

        sort($keys);

        return $keys;
    }

    /**
     * Key yang dibaca langsung lewat `Application::config()` atau `Config::*()`.
     *
     * Key yang dibaca lewat helper package (`$this->stringValue($this->config(), 'x')`)
     * tidak terlihat di sini; itu batas yang dicatat di §6.
     *
     * @return list<string>
     */
    private function scannedConfigKeys(): array
    {
        $keys = [];

        foreach ($this->sourceFiles() as $file) {
            $contents = (string) file_get_contents($file);
            $patterns = [
                '/->config\(\'([a-z0-9_]+(?:\.[a-z0-9_]+)*)\'/',                    // phpcs:ignore
                '/config->(?:string|int|bool|float|array|enum)\(\'([a-z0-9_]+(?:\.[a-z0-9_]+)*)\'/', // phpcs:ignore
            ];

            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $contents, $matches);

                foreach ($matches[1] as $key) {
                    $keys[$key] = true;
                }
            }
        }

        $keys = array_keys($keys);
        sort($keys);

        return $keys;
    }

    private function sourceText(): string
    {
        $text = '';

        foreach ($this->sourceFiles() as $file) {
            $text .= file_get_contents($file) . "\n";
        }

        return $text;
    }

    /**
     * @return list<string>
     */
    private function sourceFiles(): array
    {
        $files = [];

        foreach (array_keys($this->packages()) as $package) {
            $directory = self::PACKAGES . '/' . $package . '/src';

            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if ($file->getExtension() === 'php') {
                    $files[] = (string) $file->getPathname();
                }
            }
        }

        return $files;
    }

    /**
     * @return array<string, bool> fqcn => internal
     */
    private function discovered(): array
    {
        if (self::$discovered !== null) {
            return self::$discovered;
        }

        $found = [];

        foreach (array_keys($this->packages()) as $package) {
            $directory = self::PACKAGES . '/' . $package . '/src';

            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                foreach ($this->classesIn((string) $file->getPathname()) as $class) {
                    $found[$class['fqcn']] = $class['internal'];
                }
            }
        }

        ksort($found);

        return self::$discovered = $found;
    }

    /**
     * @return array<string, string> package => prefix PSR-4
     */
    private function packages(): array
    {
        $packages = [];

        foreach (scandir(self::PACKAGES) ?: [] as $entry) {
            $manifest = self::PACKAGES . '/' . $entry . '/composer.json';

            if ($entry[0] === '.' || !is_file($manifest)) {
                continue;
            }

            $composer = json_decode((string) file_get_contents($manifest), true);
            $prefix = array_key_first($composer['autoload']['psr-4'] ?? []);

            if (is_string($prefix)) {
                $packages[$entry] = rtrim($prefix, '\\') . '\\';
            }
        }

        return $packages;
    }

    /**
     * @return list<array{fqcn: string, internal: bool}>
     */
    private function classesIn(string $path): array
    {
        $tokens = token_get_all((string) file_get_contents($path));
        $classes = [];
        $namespace = '';

        foreach ($tokens as $index => $token) {
            if (!is_array($token)) {
                continue;
            }

            if ($token[0] === T_NAMESPACE) {
                $namespace = '';

                for ($cursor = $index + 1; isset($tokens[$cursor]); $cursor++) {
                    $part = $tokens[$cursor];

                    if ($part === ';' || $part === '{') {
                        break;
                    }

                    if (is_array($part) && in_array($part[0], [T_STRING, T_NAME_QUALIFIED], true)) {
                        $namespace .= $part[1];
                    }
                }

                $namespace = trim($namespace, '\\');

                continue;
            }

            if (!in_array($token[0], [T_CLASS, T_INTERFACE, T_ENUM, T_TRAIT], true)) {
                continue;
            }

            $previous = $tokens[$index - 1] ?? null;

            if (is_array($previous) && $previous[0] === T_DOUBLE_COLON) {
                continue;
            }

            $name = '';

            for ($cursor = $index + 1; isset($tokens[$cursor]); $cursor++) {
                $part = $tokens[$cursor];

                if (is_array($part) && $part[0] === T_STRING) {
                    $name = $part[1];

                    break;
                }

                if (!is_array($part) && trim($part) !== '') {
                    break;
                }
            }

            if ($name === '') {
                continue;
            }

            $classes[] = [
                'fqcn' => ($namespace !== '' ? $namespace . '\\' : '') . $name,
                'internal' => $this->hasInternalDocblock($tokens, $index),
            ];
        }

        return $classes;
    }

    /**
     * @param list<array{int, string, int}|string> $tokens
     */
    private function hasInternalDocblock(array $tokens, int $index): bool
    {
        for ($cursor = $index - 1; $cursor >= 0 && $cursor > $index - 40; $cursor--) {
            $token = $tokens[$cursor];

            if (is_array($token) && $token[0] === T_DOC_COMMENT) {
                return str_contains($token[1], '@internal');
            }

            if (is_array($token) && in_array($token[0], [T_CLASS, T_INTERFACE, T_ENUM, T_FUNCTION], true)) {
                return false;
            }
        }

        return false;
    }
}
