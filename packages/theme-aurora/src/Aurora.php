<?php

declare(strict_types=1);

namespace SmileCore\Theme\Aurora;

use SmileCore\Theme\Aurora\Exception\ThemeException;

/**
 * Server-side access to the prebuilt Aurora UI assets (ADR-0007).
 *
 * A shared-hosting application never runs Node: this class publishes the
 * committed `dist/` files into `public/assets/aurora` and emits the tags needed
 * by a PHP-rendered page. Every copy is verified against `dist/manifest.json`
 * (SHA-256), so a tampered or half-built bundle is refused instead of served.
 */
final class Aurora
{
    private const REQUIRED_FILES = ['aurora.css', 'aurora.js', 'tokens.css', 'aurora.tokens.json'];

    private function __construct(private readonly string $packagePath)
    {
    }

    /**
     * @param string|null $packagePath Package root; defaults to this package.
     */
    public static function from(?string $packagePath = null): self
    {
        // __DIR__ is <package>/src, so the package root is one level up.
        $path = $packagePath ?? dirname(__DIR__);
        $resolved = realpath($path);

        if ($resolved === false || !is_dir($resolved)) {
            throw new ThemeException(sprintf('Direktori package Aurora "%s" tidak ditemukan.', $path));
        }

        return new self(rtrim($resolved, DIRECTORY_SEPARATOR));
    }

    public function packagePath(): string
    {
        return $this->packagePath;
    }

    public function distPath(string ...$segments): string
    {
        $path = $this->packagePath . DIRECTORY_SEPARATOR . 'dist';

        foreach ($segments as $segment) {
            if ($segment === '' || str_contains($segment, '..') || str_contains($segment, '/') || str_contains($segment, '\\')) {
                throw new ThemeException(sprintf('Segmen berkas "%s" tidak valid.', $segment));
            }

            $path .= DIRECTORY_SEPARATOR . $segment;
        }

        return $path;
    }

    /**
     * @return array{
     *     name: string,
     *     version: string,
     *     generatedBy: string,
     *     budget: array{cssGzip: int, jsGzip: int},
     *     totals: array{cssGzipBytes: int, jsGzipBytes: int},
     *     files: list<array{path: string, bytes: int, gzipBytes: int, sha256: string}>
     * }
     */
    public function manifest(): array
    {
        $path = $this->distPath('manifest.json');

        if (!is_file($path)) {
            throw new ThemeException('dist/manifest.json belum ada; jalankan "npm run build" di package theme-aurora.');
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new ThemeException('dist/manifest.json tidak dapat dibaca.');
        }

        try {
            /** @var mixed $decoded */
            $decoded = json_decode($contents, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new ThemeException('dist/manifest.json bukan JSON yang valid.', 0, $exception);
        }

        if (!is_array($decoded) || !isset($decoded['version'], $decoded['files']) || !is_array($decoded['files'])) {
            throw new ThemeException('dist/manifest.json tidak memiliki struktur yang diharapkan.');
        }

        /** @var array{name: string, version: string, generatedBy: string, budget: array{cssGzip: int, jsGzip: int}, totals: array{cssGzipBytes: int, jsGzipBytes: int}, files: list<array{path: string, bytes: int, gzipBytes: int, sha256: string}>} $decoded */
        return $decoded;
    }

    public function version(): string
    {
        return $this->manifest()['version'];
    }

    /**
     * @return list<string>
     */
    public function files(): array
    {
        return array_map(
            static fn (array $file): string => $file['path'],
            $this->manifest()['files'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function tokens(): array
    {
        $path = $this->distPath('aurora.tokens.json');

        if (!is_file($path)) {
            throw new ThemeException('dist/aurora.tokens.json belum ada; jalankan "npm run build".');
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new ThemeException('dist/aurora.tokens.json tidak dapat dibaca.');
        }

        try {
            /** @var mixed $decoded */
            $decoded = json_decode($contents, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new ThemeException('dist/aurora.tokens.json bukan JSON yang valid.', 0, $exception);
        }

        if (!is_array($decoded)) {
            throw new ThemeException('dist/aurora.tokens.json harus berupa objek JSON.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * Returns one message per inconsistency; an empty list means the bundle is intact.
     *
     * @return list<string>
     */
    public function verify(): array
    {
        $problems = [];
        $manifest = $this->manifest();
        $listed = [];

        foreach ($manifest['files'] as $file) {
            if (!in_array($file['path'], self::REQUIRED_FILES, true)) {
                $problems[] = sprintf('Berkas tak dikenal di manifest: %s.', $file['path']);
            }

            $listed[] = $file['path'];
            $path = $this->distPath($file['path']);

            if (!is_file($path)) {
                $problems[] = sprintf('Berkas %s hilang.', $file['path']);
                continue;
            }

            $contents = file_get_contents($path);

            if ($contents === false) {
                $problems[] = sprintf('Berkas %s tidak dapat dibaca.', $file['path']);
                continue;
            }

            if (!hash_equals($file['sha256'], hash('sha256', $contents))) {
                $problems[] = sprintf('Checksum %s tidak cocok dengan manifest (build basi atau berkas diubah).', $file['path']);
            }
        }

        foreach (self::REQUIRED_FILES as $required) {
            if (!in_array($required, $listed, true)) {
                $problems[] = sprintf('Manifest tidak mencantumkan %s.', $required);
            }
        }

        $package = $this->packagePath . DIRECTORY_SEPARATOR . 'composer.json';

        if (is_file($package)) {
            $composer = json_decode((string) file_get_contents($package), true);

            if (is_array($composer) && isset($composer['version']) && $composer['version'] !== $manifest['version']) {
                $problems[] = sprintf(
                    'Versi manifest (%s) berbeda dengan composer.json (%s).',
                    $manifest['version'],
                    is_scalar($composer['version']) ? (string) $composer['version'] : '?',
                );
            }
        }

        return $problems;
    }

    /**
     * Copies the verified bundle into a public directory.
     *
     * @return list<string> Relative paths written, for logging or a doctor report.
     */
    public function publish(string $publicPath, string $target = 'assets/aurora'): array
    {
        if (str_contains($target, '..') || str_starts_with($target, '/') || str_starts_with($target, '\\')) {
            throw new ThemeException(sprintf('Target publikasi "%s" harus relatif dan tanpa "..".', $target));
        }

        $root = realpath($publicPath);

        if ($root === false || !is_dir($root)) {
            throw new ThemeException(sprintf('Direktori publik "%s" tidak ditemukan.', $publicPath));
        }

        $problems = $this->verify();

        if ($problems !== []) {
            throw new ThemeException('Aset Aurora tidak lolos verifikasi: ' . implode(' ', $problems));
        }

        $directory = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, trim($target, '/'));

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new ThemeException(sprintf('Direktori "%s" tidak dapat dibuat.', $directory));
        }

        $written = [];

        foreach ($this->files() as $file) {
            $contents = file_get_contents($this->distPath($file));

            if ($contents === false) {
                throw new ThemeException(sprintf('Berkas %s tidak dapat dibaca saat publikasi.', $file));
            }

            $destination = $directory . DIRECTORY_SEPARATOR . $file;

            if (file_put_contents($destination, $contents) === false) {
                throw new ThemeException(sprintf('Gagal menulis %s.', $destination));
            }

            @chmod($destination, 0644);
            $written[] = trim($target, '/') . '/' . $file;
        }

        return $written;
    }

    /**
     * `<link>` tags for the stylesheet and optional token-only file.
     */
    public function stylesheets(string $baseUrl = '/assets/aurora', bool $tokensOnly = false): string
    {
        $url = $this->assetUrl($baseUrl);

        if ($tokensOnly) {
            return sprintf('<link rel="stylesheet" href="%s/tokens.css">', $url);
        }

        return sprintf('<link rel="stylesheet" href="%s/aurora.css">', $url);
    }

    /**
     * Module tag for the prebuilt component bundle (no build step at runtime).
     */
    public function script(string $baseUrl = '/assets/aurora'): string
    {
        return sprintf('<script type="module" src="%s/aurora.js"></script>', $this->assetUrl($baseUrl));
    }

    /**
     * Absolute path to one server-rendered template shipped with the package.
     *
     * Templates are plain PHP and need no build step; they expect variables described in
     * `templates/README.md`. Use `require $aurora->template('layout')` inside a view.
     */
    public function template(string $name): string
    {
        if (preg_match('/^[a-z][a-z0-9-]*$/', $name) !== 1) {
            throw new ThemeException(sprintf('Nama template "%s" tidak valid.', $name));
        }

        $path = $this->packagePath . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . $name . '.php';

        if (!is_file($path)) {
            throw new ThemeException(sprintf('Template "%s" tidak ditemukan di package Aurora.', $name));
        }

        return $path;
    }

    private function assetUrl(string $baseUrl): string
    {
        $trimmed = rtrim($baseUrl, '/');

        if ($trimmed === '' || preg_match('#^[a-z]+://#i', $trimmed) === 1) {
            throw new ThemeException('Base URL aset harus berupa path relatif terhadap origin aplikasi.');
        }

        return htmlspecialchars($trimmed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
