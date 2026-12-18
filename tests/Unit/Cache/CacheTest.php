<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Cache;

use PHPUnit\Framework\TestCase;
use SmileCore\Cache\ArrayStore;
use SmileCore\Cache\Cache;
use SmileCore\Cache\CacheManager;
use SmileCore\Cache\FileStore;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Tests\Support\TempProject;

final class CacheTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $temporary = [];

    protected function tearDown(): void
    {
        foreach ($this->temporary as $directory) {
            TempProject::remove($directory);
        }

        $this->temporary = [];
    }

    public function testArrayStoreKeepsAndForgetsValues(): void
    {
        $cache = new Cache(new ArrayStore());

        self::assertFalse($cache->has('user'));
        self::assertSame('fallback', $cache->get('user', 'fallback'));

        $cache->put('user', ['id' => 7], 60);

        self::assertTrue($cache->has('user'));
        self::assertSame(['id' => 7], $cache->get('user'));

        $cache->forget('user');
        self::assertFalse($cache->has('user'));

        $cache->put('a', 1, 60);
        $cache->put('b', 2, 60);
        $cache->flush();
        self::assertFalse($cache->has('a'));
        self::assertFalse($cache->has('b'));
    }

    public function testNullIsAValueNotAMiss(): void
    {
        $cache = new Cache(new ArrayStore());
        $cache->put('nothing', null, 60);

        self::assertTrue($cache->has('nothing'));
        self::assertNull($cache->get('nothing', 'fallback'));
    }

    public function testRememberComputesOnce(): void
    {
        $cache = new Cache(new ArrayStore());
        $calls = 0;

        $first = $cache->remember('expensive', 60, static function () use (&$calls): string {
            $calls++;

            return 'computed';
        });
        $second = $cache->remember('expensive', 60, static function () use (&$calls): string {
            $calls++;

            return 'computed-again';
        });

        self::assertSame('computed', $first);
        self::assertSame('computed', $second);
        self::assertSame(1, $calls);
    }

    public function testFileStorePersistsAcrossInstancesAndExpires(): void
    {
        $directory = $this->directory();
        $cache = new Cache(new FileStore($directory), 'test');

        $cache->put('key', ['nested' => true], 60);

        $second = new Cache(new FileStore($directory), 'test');
        self::assertTrue($second->has('key'));
        self::assertSame(['nested' => true], $second->get('key'));

        $second->put('short', 'value', 1);
        sleep(1);
        self::assertFalse($second->has('short'));
        self::assertNull($second->get('short'));
    }

    public function testCacheKeysCannotEscapeTheDirectory(): void
    {
        $directory = $this->directory();
        $cache = new Cache(new FileStore($directory), 'test');

        $cache->put('../../etc/passwd', 'tracked', 60);

        self::assertSame('tracked', $cache->get('../../etc/passwd'));
        self::assertCount(1, glob($directory . '/*.cache') ?: []);
        self::assertFileDoesNotExist(dirname($directory) . '/etc/passwd');
    }

    public function testIncrementAddsAndFloorsNonNumericValues(): void
    {
        $cache = new Cache(new ArrayStore());
        $cache->put('hits', 'not-a-number', 60);

        self::assertSame(1, $cache->increment('hits'));
        self::assertSame(3, $cache->increment('hits', 2));
        self::assertSame(3, $cache->get('hits'));
    }

    public function testManagerBuildsRelativeFileStoreAndRejectsUnknownDriver(): void
    {
        $base = $this->directory();

        $manager = new CacheManager([
            'default' => 'file',
            'prefix' => 'app',
            'stores' => ['file' => ['driver' => 'file', 'path' => 'storage/framework/cache/data']],
        ], $base);

        $manager->cache()->put('key', 'value', 60);
        self::assertCount(1, glob($base . '/storage/framework/cache/data/*.cache') ?: []);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('tidak dikenal');

        (new CacheManager([
            'default' => 'broken',
            'stores' => ['broken' => ['driver' => 'memcached']],
        ], $base))->cache();
    }

    private function directory(): string
    {
        $path = sys_get_temp_dir() . '/smilecore-cache-' . bin2hex(random_bytes(6));
        mkdir($path, 0775, true);
        $this->temporary[] = $path;

        return $path;
    }
}
