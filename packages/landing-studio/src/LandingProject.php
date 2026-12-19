<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

/**
 * Filesystem layout of a Landing Studio site inside a SmileCore project:
 *
 *   landing/site.json          source of truth
 *   landing/assets/            optional images copied to /assets
 *   landing/build/             latest static build
 *   landing/releases/<id>/     published snapshots (version history)
 *   landing/current.json       which release is live and where
 */
final class LandingProject
{
    public const DIRECTORY = 'landing';

    public function __construct(public readonly string $root)
    {
    }

    public function directory(): string
    {
        return $this->absolute(self::DIRECTORY);
    }

    public function sitePath(): string
    {
        return $this->absolute(self::DIRECTORY . '/' . SiteDocument::FILE);
    }

    public function buildPath(): string
    {
        return $this->absolute(self::DIRECTORY . '/build');
    }

    public function releasesPath(): string
    {
        return $this->absolute(self::DIRECTORY . '/releases');
    }

    public function currentPath(): string
    {
        return $this->absolute(self::DIRECTORY . '/current.json');
    }

    public function defaultPublishPath(): string
    {
        return $this->absolute('public/site');
    }

    public function exists(): bool
    {
        return is_file($this->sitePath());
    }

    public function site(): SiteDocument
    {
        return SiteDocument::load($this->sitePath());
    }

    public function absolute(string $path): string
    {
        $path = trim($path);

        if ($path === '' || $path === '.') {
            return $this->normalize($this->root);
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return $this->normalize($path);
        }

        return $this->normalize(rtrim($this->root, '/') . '/' . trim($path, '/'));
    }

    /**
     * Rejects dangerous output targets such as the project root, its parent, or the landing source.
     */
    public function assertSafeOutput(string $path): void
    {
        $absolute = rtrim($this->absolute($path), '/');
        $absolute = $absolute === '' ? '/' : $absolute;
        $root = rtrim($this->normalize($this->root), '/');
        $root = $root === '' ? '/' : $root;
        $source = rtrim($this->directory(), '/');

        if (
            $absolute === '/'
            || $absolute === $root
            || $absolute === $source
            || str_starts_with($root . '/', $absolute . '/')
        ) {
            throw new \SmileCore\Exception\SmileException(sprintf(
                'Direktori output "%s" tidak aman: pilih folder khusus seperti landing/build atau public/site.',
                $path,
            ));
        }
    }

    /**
     * Normalisasi path secara leksikal: resolves `.` and `..` without touching the filesystem.
     */
    private function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $prefix = '';

        if (preg_match('/^[A-Za-z]:/', $path) === 1) {
            $prefix = substr($path, 0, 2);
            $path = substr($path, 2);
        }

        $absolute = str_starts_with($path, '/');
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($segments !== [] && end($segments) !== '..') {
                    array_pop($segments);
                } elseif (!$absolute) {
                    $segments[] = '..';
                }

                continue;
            }

            $segments[] = $segment;
        }

        $normalized = implode('/', $segments);

        if ($absolute) {
            return $prefix . '/' . $normalized;
        }

        return $prefix . ($normalized === '' ? ($prefix === '' ? '.' : '') : $normalized);
    }
}
