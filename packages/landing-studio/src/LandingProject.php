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
            return $this->root;
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return rtrim($path, '/');
        }

        return rtrim($this->root, '/') . '/' . trim($path, '/');
    }

    /**
     * Rejects dangerous output targets such as the project root or the landing source.
     */
    public function assertSafeOutput(string $path): void
    {
        $absolute = $this->absolute($path);
        $root = rtrim($this->root, '/');
        $source = $this->directory();

        if ($absolute === $root || $absolute === $source || $absolute === dirname($root)) {
            throw new \SmileCore\Exception\SmileException(sprintf(
                'Direktori output "%s" tidak aman: pilih folder khusus seperti landing/build atau public/site.',
                $path,
            ));
        }
    }
}
