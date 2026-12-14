<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Session;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\Session\FileSessionStorage;
use SmileCore\Tests\Support\TempProject;

final class FileSessionStorageTest extends TestCase
{
    private string $base;
    private FileSessionStorage $storage;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
        $this->storage = new FileSessionStorage($this->base . '/storage/framework/sessions');
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testWritesAndReadsAPayload(): void
    {
        $id = str_repeat('b', 40);
        $this->storage->write($id, ['user_id' => 3, 'name' => 'Budi'], time() + 60);

        self::assertSame(['user_id' => 3, 'name' => 'Budi'], $this->storage->read($id));
    }

    public function testUnknownSessionReturnsNull(): void
    {
        self::assertNull($this->storage->read(str_repeat('c', 40)));
    }

    public function testExpiredSessionIsDiscarded(): void
    {
        $id = str_repeat('d', 40);
        $this->storage->write($id, ['user_id' => 1], time() - 1);

        self::assertNull($this->storage->read($id));
        self::assertNull($this->storage->read($id));
    }

    public function testDeleteRemovesTheFile(): void
    {
        $id = str_repeat('e', 40);
        $this->storage->write($id, ['a' => 1], time() + 60);
        $this->storage->delete($id);

        self::assertNull($this->storage->read($id));
    }

    public function testRejectsInvalidSessionId(): void
    {
        $this->expectException(SmileException::class);

        $this->storage->read('../../etc/passwd');
    }

    public function testGcRemovesExpiredFilesOnly(): void
    {
        $expired = str_repeat('f', 40);
        $alive = str_repeat('1', 40);

        $this->storage->write($expired, ['a' => 1], time() - 10);
        $this->storage->write($alive, ['a' => 1], time() + 60);

        self::assertSame(1, $this->storage->gc());
        self::assertSame(['a' => 1], $this->storage->read($alive));
    }
}
