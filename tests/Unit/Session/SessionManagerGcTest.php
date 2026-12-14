<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Session;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use SmileCore\Session\FileSessionStorage;
use SmileCore\Session\SessionManager;
use SmileCore\Session\SessionStorage;
use SmileCore\Tests\Support\TempProject;

/**
 * Deterministic coverage for the expired-session sweep.
 *
 * `SessionManager` takes the cadence as `$gcEvery`: `1` sweeps on every request, so these
 * tests never rely on the 1-in-100 random draw used in production. Each test only asserts
 * which files exist afterwards, never how long anything took.
 */
final class SessionManagerGcTest extends TestCase
{
    private string $base;

    private string $directory;

    private FileSessionStorage $storage;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
        $this->directory = $this->base . '/storage/framework/sessions';
        $this->storage = new FileSessionStorage($this->directory);
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testEveryRequestSweepsExpiredFilesAndKeepsLiveOnes(): void
    {
        $expired = str_repeat('a', 40);
        $live = str_repeat('b', 40);

        $this->storage->write($expired, ['user_id' => 1], time() - 10);
        $this->storage->write($live, ['user_id' => 2], time() + 600);

        $session = $this->manager(1)->start(new ServerRequest('GET', '/'));

        self::assertSame([], $session->all());
        self::assertFileDoesNotExist($this->directory . '/' . $expired . '.session');
        self::assertFileExists($this->directory . '/' . $live . '.session');
        self::assertSame(['user_id' => 2], $this->storage->read($live));
    }

    public function testCadenceZeroNeverSweeps(): void
    {
        $expired = str_repeat('c', 40);
        $this->storage->write($expired, ['user_id' => 1], time() - 10);

        $this->manager(0)->start(new ServerRequest('GET', '/'));

        self::assertFileExists($this->directory . '/' . $expired . '.session');
    }

    public function testSweepAlsoRunsWhenAValidSessionCookieIsPresented(): void
    {
        $expired = str_repeat('d', 40);
        $live = str_repeat('e', 40);

        $this->storage->write($expired, ['user_id' => 1], time() - 10);
        $this->storage->write($live, ['user_id' => 2], time() + 600);

        $request = (new ServerRequest('GET', '/'))->withCookieParams(['smile_session' => $live]);
        $session = $this->manager(1)->start($request);

        self::assertSame($live, $session->id());
        self::assertSame(['user_id' => 2], $session->all());
        self::assertFileDoesNotExist($this->directory . '/' . $expired . '.session');
    }

    public function testNonFileStorageIsNotSwept(): void
    {
        $storage = new class () implements SessionStorage {
            public int $deleted = 0;

            public function read(string $id): ?array
            {
                return null;
            }

            public function write(string $id, array $data, int $expiresAt): void
            {
            }

            public function delete(string $id): void
            {
                $this->deleted++;
            }
        };

        $manager = new SessionManager($storage, ['name' => 'smile_session'], 1);
        $manager->start(new ServerRequest('GET', '/'));

        self::assertSame(0, $storage->deleted);
    }

    private function manager(int $gcEvery): SessionManager
    {
        return new SessionManager($this->storage, ['name' => 'smile_session', 'lifetime' => 120], $gcEvery);
    }
}
