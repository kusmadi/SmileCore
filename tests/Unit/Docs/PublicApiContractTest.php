<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * Menjaga `docs/api-php.md` tetap sama dengan kode: setiap kelas/interface/enum
 * publik di `packages/* /src` wajib tercantum, setiap nama di dokumen wajib ada,
 * dan `@internal` hanya boleh muncul di daftar §3.
 */
final class PublicApiContractTest extends TestCase
{
    private const PACKAGES = __DIR__ . '/../../../packages';

    private const DOC = __DIR__ . '/../../../docs/api-php.md';

    /** @var array<string, array{fqcn: string, internal: bool}>|null */
    private static ?array $discovered = null;

    public function testEveryDocumentedClassExistsAndIsPublic(): void
    {
        $actual = $this->publicClasses();
        $problems = [];

        foreach ($this->docSections() as $package => $tokens) {
            if (!is_dir(self::PACKAGES . '/' . $package)) {
                $problems[] = sprintf('§2 menyebut package `%s` yang tidak ada di `packages/`.', $package);
                continue;
            }

            foreach ($tokens as $token) {
                $matches = $this->suffixMatches($token, $actual[$package] ?? []);

                if ($matches === []) {
                    $problems[] = sprintf(
                        '§2 mencantumkan `%s` untuk `%s`, tetapi tidak ada kelas/interface publik dengan nama itu.',
                        $token,
                        $package,
                    );
                    continue;
                }

                if (count($matches) > 1) {
                    $problems[] = sprintf(
                        '§2 mencantumkan `%s` untuk `%s` dan nama itu ambigu: %s.',
                        $token,
                        $package,
                        implode(', ', $matches),
                    );
                }
            }
        }

        self::assertSame([], $problems, "Dokumen API publik menyimpang dari kode:\n- " . implode("\n- ", $problems));
    }

    public function testEveryPublicClassIsDocumented(): void
    {
        $problems = [];
        $sections = $this->docSections();

        foreach ($this->publicClasses() as $package => $classes) {
            if (!isset($sections[$package])) {
                $problems[] = sprintf(
                    'Package `%s` tidak punya bagian `### smilecore/%s` di §2; kelas publiknya: %s.',
                    $package,
                    $package,
                    implode(', ', array_keys($classes)),
                );
                continue;
            }

            $documented = [];

            foreach ($sections[$package] as $token) {
                foreach ($this->suffixMatches($token, $classes) as $fqcn) {
                    $documented[$fqcn] = true;
                }
            }

            foreach (array_keys($classes) as $fqcn) {
                if (!isset($documented[$fqcn])) {
                    $problems[] = sprintf('Kelas publik `%s` (%s) tidak tercantum di §2.', $fqcn, $package);
                }
            }
        }

        self::assertSame([], $problems, "Dokumen API publik belum lengkap:\n- " . implode("\n- ", $problems));
    }

    public function testInternalListMatchesInternalClasses(): void
    {
        $actual = array_keys(array_filter(
            $this->discovered(),
            static fn (array $item): bool => $item['internal'],
        ));
        sort($actual);

        self::assertSame($actual, $this->documentedInternals(), 'Daftar §3 tidak sama dengan kelas ber-`@internal` di kode.');
    }

    /**
     * Bagian §2 dokumen: package => daftar nama relatif yang dicantumkan.
     *
     * Nama dibaca dari tabel (`` `Namespace` | `Kelas` ``) dan dari butir daftar
     * (`- `Kelas``); keduanya boleh memakai nama relatif terhadap package.
     *
     * @return array<string, list<string>>
     */
    private function docSections(): array
    {
        $doc = (string) file_get_contents(self::DOC);
        $start = strpos($doc, "\n## 2.");
        $end = strpos($doc, "\n## 3.");
        // §2 hanya berisi daftar kelas; §2b/§2c punya kontrak sendiri.
        $subsection = strpos($doc, "\n### 2b.");

        if (is_int($subsection) && is_int($end) && $subsection < $end) {
            $end = $subsection;
        }

        self::assertIsInt($start, 'Dokumen API publik tidak punya bagian §2.');
        self::assertIsInt($end, 'Dokumen API publik tidak punya bagian §3.');

        $sections = [];
        $package = null;

        foreach (explode("\n", substr($doc, (int) $start, (int) $end - (int) $start)) as $line) {
            if (preg_match('/^### `smilecore\/([a-z-]+)`/', $line, $match) === 1) {
                $package = $match[1];
                $sections[$package] = [];
                continue;
            }

            if ($package === null) {
                continue;
            }

            $cells = str_starts_with($line, '|') ? explode('|', $line) : [$line];
            // Kolom pertama tabel adalah namespace, bukan nama kelas.
            $cell = str_starts_with($line, '|') ? ($cells[2] ?? '') : $line;

            preg_match_all('/`([^`]+)`/', $cell, $tokens);

            foreach ($tokens[1] as $token) {
                // Hanya nama kelas/interface/enum; path file dan teks biasa dilewati.
                if (preg_match('/^[A-Z][A-Za-z0-9_]*(\\\\[A-Za-z0-9_]+)*$/', $token) !== 1) {
                    continue;
                }

                if (!in_array($token, $sections[$package], true)) {
                    $sections[$package][] = $token;
                }
            }
        }

        return $sections;
    }

    /**
     * Kelas ber-`@internal` di §3, sudah diurutkan.
     *
     * @return list<string>
     */
    private function documentedInternals(): array
    {
        $doc = (string) file_get_contents(self::DOC);
        $start = strpos($doc, "\n## 3.");
        $end = strpos($doc, "\n## 4.");

        self::assertIsInt($start, 'Dokumen API publik tidak punya bagian §3.');
        self::assertIsInt($end, 'Dokumen API publik tidak punya bagian §4.');

        preg_match_all(
            '/^- `([^`]+)`/m',
            substr($doc, (int) $start, (int) $end - (int) $start),
            $matches,
        );

        $internals = $matches[1];
        sort($internals);

        return $internals;
    }

    /**
     * Kelas/interface/enum publik per package, dipetakan sebagai fqcn => data.
     *
     * @return array<string, array<string, array{fqcn: string, internal: bool}>>
     */
    private function publicClasses(): array
    {
        $public = [];

        foreach ($this->discovered() as $fqcn => $item) {
            if ($item['internal']) {
                continue;
            }

            $public[$this->packageFor($fqcn)][$fqcn] = $item;
        }

        return $public;
    }

    /**
     * @return array<string, array{fqcn: string, internal: bool}>
     */
    private function discovered(): array
    {
        if (self::$discovered !== null) {
            return self::$discovered;
        }

        $found = [];

        foreach ($this->packages() as $package => $prefix) {
            $directory = self::PACKAGES . '/' . $package . '/src';

            if (!is_dir($directory)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                foreach ($this->classesIn((string) $file->getPathname()) as $class) {
                    $found[$class['fqcn']] = $class;
                }
            }
        }

        ksort($found);

        return self::$discovered = $found;
    }

    /**
     * @return array<string, string> package => prefix PSR-4 pertama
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

    private function packageFor(string $fqcn): string
    {
        $match = '';
        $length = 0;

        foreach ($this->packages() as $package => $prefix) {
            // Prefix framework (`SmileCore\`) mencakup semua package; ambil yang terpanjang.
            if (str_starts_with($fqcn, $prefix) && strlen($prefix) > $length) {
                $match = $package;
                $length = strlen($prefix);
            }
        }

        return $match;
    }

    /**
     * @param array<string, array{fqcn: string, internal: bool}> $classes
     *
     * @return list<string>
     */
    private function suffixMatches(string $token, array $classes): array
    {
        $matches = [];

        foreach (array_keys($classes) as $fqcn) {
            if (str_ends_with($fqcn, '\\' . $token)) {
                $matches[] = $fqcn;
            }
        }

        return $matches;
    }

    /**
     * Membaca deklarasi kelas/interface/enum/trait tanpa autoload, agar kelas
     * yang tidak bisa dimuat tetap terdeteksi.
     *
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
