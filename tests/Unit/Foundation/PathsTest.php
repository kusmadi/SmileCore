<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Foundation;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Foundation\Paths;
use SmileCore\Tests\Support\TempProject;

final class PathsTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testBuildsKnownDirectories(): void
    {
        $base = (string) realpath($this->base);
        $paths = Paths::fromBasePath($this->base);

        self::assertSame($base, $paths->base());
        self::assertSame($base . '/config', $paths->config());
        self::assertSame($base . '/storage/logs', $paths->logs());
        self::assertSame($base . '/config/app.php', $paths->config('app.php'));
    }

    public function testRejectsTraversalSegments(): void
    {
        $paths = Paths::fromBasePath($this->base);

        $this->expectException(ConfigurationException::class);

        $paths->storage('../secrets');
    }

    public function testRejectsNonDirectoryBasePath(): void
    {
        $this->expectException(ConfigurationException::class);

        Paths::fromBasePath($this->base . '/does-not-exist');
    }
}
