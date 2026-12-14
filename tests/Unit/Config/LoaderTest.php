<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use SmileCore\Config\Loader;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Tests\Support\TempProject;

final class LoaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TempProject::create();
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->directory);
    }

    public function testLoadsEveryPhpFileKeyedByFileName(): void
    {
        file_put_contents($this->directory . '/config/cache.php', "<?php return ['driver' => 'file'];");

        $loaded = (new Loader())->load($this->directory . '/config');

        self::assertArrayHasKey('app', $loaded);
        self::assertArrayHasKey('cache', $loaded);
        self::assertSame('file', $loaded['cache']['driver']);
    }

    public function testNonArrayConfigFileFailsLoudly(): void
    {
        file_put_contents($this->directory . '/config/broken.php', "<?php return 'oops';");

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('harus mengembalikan array');

        (new Loader())->load($this->directory . '/config');
    }

    public function testMissingDirectoryFailsLoudly(): void
    {
        $this->expectException(ConfigurationException::class);

        (new Loader())->load($this->directory . '/nope');
    }
}
