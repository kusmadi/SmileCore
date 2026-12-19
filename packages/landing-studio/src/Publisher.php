<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * Static export, publishing, version history and rollback (§57).
 *
 * Publishing never deletes files it did not create: the target carries a manifest of
 * files from the previous release, and only those are replaced or removed.
 */
final class Publisher
{
    public function __construct(private readonly LandingProject $project)
    {
    }

    /**
     * @return array{id: string, message: string, createdAt: string, output: string, files: int, baseUrl: string}
     */
    public function publish(SiteDocument $site, string $output, string $message = '', string $baseUrl = '', bool $force = false): array
    {
        $target = $this->project->absolute($output);
        $this->assertTarget($target);

        $build = (new Builder($this->project))->build($site, $this->project->buildPath(), $baseUrl, true);
        $relativeOutput = $this->relative($target);
        $id = gmdate('YmdHis') . '-' . bin2hex(random_bytes(3));
        $releaseDir = $this->project->releasesPath() . '/' . $id;
        $this->copyDirectory($build->output, $releaseDir . '/files');

        $release = [
            'id' => $id,
            'message' => $message !== '' ? $message : 'Publish ' . $site->name(),
            'createdAt' => gmdate('c'),
            'output' => $relativeOutput,
            'baseUrl' => rtrim($baseUrl !== '' ? $baseUrl : $site->baseUrl(), '/'),
            'files' => count($build->files),
            'site' => $site->name(),
        ];

        $this->write(
            $releaseDir . '/release.json',
            (string) json_encode($release, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
        );

        $this->deploy($releaseDir . '/files', $target, $force);
        $this->writeCurrent($release);

        return $release;
    }

    /**
     * Copies the current static build to a directory for upload to shared hosting.
     *
     * @return int number of files copied
     */
    public function export(SiteDocument $site, string $output, string $baseUrl = '', bool $force = false): int
    {
        $target = $this->project->absolute($output);
        $this->assertTarget($target);

        $build = (new Builder($this->project))->build($site, $this->project->buildPath(), $baseUrl, true);
        $this->deploy($build->output, $target, $force);

        return count($build->files);
    }

    /**
     * @return list<array{id: string, message: string, createdAt: string, output: string, files: int, site: string}>
     */
    public function versions(int $limit = 20): array
    {
        $directory = $this->project->releasesPath();

        if (!is_dir($directory)) {
            return [];
        }

        $versions = [];

        foreach (scandir($directory) ?: [] as $entry) {
            if (!preg_match('/^[0-9]{14}-[a-f0-9]{6}$/', $entry)) {
                continue;
            }

            $metadata = $directory . '/' . $entry . '/release.json';

            if (!is_file($metadata)) {
                continue;
            }

            $decoded = json_decode((string) file_get_contents($metadata), true);

            if (!is_array($decoded)) {
                continue;
            }

            $versions[] = [
                'id' => $entry,
                'message' => (string) ($decoded['message'] ?? ''),
                'createdAt' => (string) ($decoded['createdAt'] ?? ''),
                'output' => (string) ($decoded['output'] ?? ''),
                'files' => (int) ($decoded['files'] ?? 0),
                'site' => (string) ($decoded['site'] ?? ''),
            ];
        }

        usort($versions, static fn (array $a, array $b): int => strcmp($b['createdAt'], $a['createdAt']));

        return array_slice($versions, 0, max(1, $limit));
    }

    /**
     * @return array{id: string, output: string, files: int}
     */
    public function rollback(string $id, string $output = ''): array
    {
        if (preg_match('/^[0-9]{14}-[a-f0-9]{6}$/', $id) !== 1) {
            throw new SmileException(sprintf('ID versi "%s" tidak valid.', $id));
        }

        $releaseDir = $this->project->releasesPath() . '/' . $id;

        if (!is_file($releaseDir . '/release.json') || !is_dir($releaseDir . '/files')) {
            throw new SmileException(sprintf('Versi "%s" tidak ditemukan. Lihat: php smile landing:versions', $id));
        }

        $metadata = json_decode((string) file_get_contents($releaseDir . '/release.json'), true);
        $metadata = is_array($metadata) ? $metadata : [];
        $relative = $output !== '' ? $output : (string) ($metadata['output'] ?? 'public/site');
        $target = $this->project->absolute($relative);
        $this->assertTarget($target);

        $files = $this->deploy($releaseDir . '/files', $target, false);
        $release = [
            'id' => $id,
            'message' => (string) ($metadata['message'] ?? ''),
            'createdAt' => (string) ($metadata['createdAt'] ?? gmdate('c')),
            'output' => $this->relative($target),
            'baseUrl' => (string) ($metadata['baseUrl'] ?? ''),
            'files' => $files,
            'site' => (string) ($metadata['site'] ?? ''),
        ];

        $this->writeCurrent($release);

        return ['id' => $id, 'output' => $this->relative($target), 'files' => $files];
    }

    /**
     * @return array{id: string, output: string, at: string, message: string}|null
     */
    public function current(): ?array
    {
        $path = $this->project->currentPath();

        if (!is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? [
            'id' => (string) ($decoded['id'] ?? ''),
            'output' => (string) ($decoded['output'] ?? ''),
            'at' => (string) ($decoded['at'] ?? ''),
            'message' => (string) ($decoded['message'] ?? ''),
        ] : null;
    }

    /**
     * @param array<string, mixed> $release
     */
    private function writeCurrent(array $release): void
    {
        $this->write($this->project->currentPath(), (string) json_encode([
            'id' => $release['id'],
            'output' => $release['output'],
            'message' => $release['message'],
            'at' => gmdate('c'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    private function assertTarget(string $target): void
    {
        $this->project->assertSafeOutput($target);
    }

    private function deploy(string $source, string $target, bool $force): int
    {
        if (!is_dir($target) && !mkdir($target, 0775, true) && !is_dir($target)) {
            throw new SmileException(sprintf('Direktori target "%s" tidak dapat dibuat.', $target));
        }

        $entries = array_values(array_filter(scandir($target) ?: [], static fn (string $entry): bool => $entry !== '.' && $entry !== '..'));
        $previousManifest = $target . '/' . Builder::MANIFEST;
        $previous = [];

        if (is_file($previousManifest)) {
            $decoded = json_decode((string) file_get_contents($previousManifest), true);
            $previous = is_array($decoded) && is_array($decoded['files'] ?? null) ? array_keys($decoded['files']) : [];
        } elseif ($entries !== [] && !$force) {
            throw new ConflictException(sprintf(
                'Direktori "%s" sudah berisi berkas lain. Pilih folder kosong, atau gunakan --force untuk menulis di atasnya (berkas asing tidak dihapus).',
                $target,
            ));
        }

        $this->copyDirectory($source, $target);

        $fresh = json_decode((string) file_get_contents($source . '/' . Builder::MANIFEST), true);
        $freshFiles = is_array($fresh) && is_array($fresh['files'] ?? null) ? array_keys($fresh['files']) : [];

        foreach ($previous as $path) {
            if (is_string($path) && $this->isSafeRelativePath($path) && !in_array($path, $freshFiles, true) && is_file($target . '/' . $path)) {
                @unlink($target . '/' . $path);
            }
        }

        return count($freshFiles);
    }

    private function copyDirectory(string $source, string $target): void
    {
        if (!is_dir($source)) {
            throw new SmileException(sprintf('Direktori sumber "%s" tidak ada.', $source));
        }

        if (!is_dir($target) && !mkdir($target, 0775, true) && !is_dir($target)) {
            throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $target));
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            if ($item->isLink()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));
            $destination = $target . '/' . $relative;

            if ($item->isDir()) {
                if (!is_dir($destination) && !mkdir($destination, 0775, true) && !is_dir($destination)) {
                    throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $destination));
                }

                continue;
            }

            if (!copy($item->getPathname(), $destination)) {
                throw new SmileException(sprintf('Berkas "%s" tidak dapat disalin.', $relative));
            }
        }
    }

    private function write(string $path, string $contents): void
    {
        $directory = dirname($path);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $directory));
        }

        $temporary = tempnam($directory, '.landing');

        if ($temporary === false || file_put_contents($temporary, $contents) === false || !rename($temporary, $path)) {
            if (is_string($temporary)) {
                @unlink($temporary);
            }

            throw new SmileException(sprintf('Berkas "%s" tidak dapat ditulis.', $path));
        }
    }

    private function isSafeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_starts_with($path, '/')) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }

    private function relative(string $path): string
    {
        $root = rtrim($this->project->root, '/') . '/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
