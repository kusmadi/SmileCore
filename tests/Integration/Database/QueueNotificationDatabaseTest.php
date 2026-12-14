<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Database\Schema\Blueprint;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Notification\DatabaseNotificationStore;
use SmileCore\Notification\Notification;
use SmileCore\Queue\DatabaseQueueDriver;
use SmileCore\Queue\QueueManager;
use SmileCore\Queue\Worker;
use SmileCore\Tests\Support\Database\DatabaseTestCase;
use SmileCore\Tests\Support\Queue\FailingJob;
use SmileCore\Tests\Support\Queue\RecordingJob;

final class QueueNotificationDatabaseTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->schema->dropIfExists('jobs');
        $this->schema->dropIfExists('failed_jobs');
        $this->schema->dropIfExists('notifications');

        $this->schema->create('jobs', static function (Blueprint $table): void {
            $table->id();
            $table->string('queue', 80)->index();
            $table->text('payload');
            $table->integer('attempts')->default(0);
            $table->integer('max_attempts')->default(3);
            $table->integer('retry_after')->default(60);
            $table->dateTime('available_at')->index();
            $table->dateTime('reserved_at')->nullable()->index();
            $table->dateTime('created_at');
        });

        $this->schema->create('failed_jobs', static function (Blueprint $table): void {
            $table->id();
            $table->string('queue', 80)->index();
            $table->text('payload');
            $table->integer('attempts')->default(0);
            $table->text('exception');
            $table->dateTime('failed_at')->index();
        });

        $this->schema->create('notifications', static function (Blueprint $table): void {
            $table->string('id', 36)->primary();
            $table->string('type', 191)->index();
            $table->string('notifiable_type', 191)->index();
            $table->string('notifiable_id', 191)->index();
            $table->text('data');
            $table->dateTime('read_at')->nullable()->index();
            $table->dateTime('created_at')->index();
        });

        RecordingJob::$handled = [];
        FailingJob::$attempts = 0;
    }

    public function testDatabaseQueueProcessesAndDeletesJob(): void
    {
        $this->requireQueueSupport();

        $driver = new DatabaseQueueDriver($this->connection);
        $manager = new QueueManager($driver, 'default', 3, 0);
        $worker = new Worker($manager);

        $manager->push(new RecordingJob('db'));
        self::assertSame(1, $manager->size('default'));

        $summary = $worker->runOnce('default');

        self::assertSame(1, $summary->processed);
        self::assertSame(['db'], RecordingJob::$handled);
        self::assertSame(0, $manager->size('default'));
    }

    public function testReservationHidesJobFromASecondWorker(): void
    {
        $this->requireQueueSupport();

        $driver = new DatabaseQueueDriver($this->connection);
        $driver->push(new RecordingJob('reserved'), 'default', 0, 3, 0);

        $reserved = $driver->reserve('default');

        self::assertNotNull($reserved);
        self::assertNull($driver->reserve('default'));

        $driver->delete($reserved);
    }

    public function testFailedJobIsStoredAndCanBeRetried(): void
    {
        $this->requireQueueSupport();

        $driver = new DatabaseQueueDriver($this->connection);
        $manager = new QueueManager($driver, 'default', 3, 0);
        $worker = new Worker($manager);

        $manager->push(new FailingJob());
        $summary = $worker->drain('failing', 10, true);

        self::assertSame(2, FailingJob::$attempts);
        self::assertSame(1, $summary->failed);
        self::assertSame(0, $manager->size('failing'));

        $failed = $manager->failed();
        self::assertCount(1, $failed);
        self::assertSame('failing', $failed[0]['queue']);

        self::assertSame(1, $manager->retryFailed($failed[0]['id']));
        self::assertSame(1, $manager->size('failing'));
        self::assertSame([], $manager->failed());
    }

    public function testDelayedJobIsNotReservedYet(): void
    {
        $this->requireQueueSupport();

        $driver = new DatabaseQueueDriver($this->connection);
        $driver->push(new RecordingJob('later'), 'default', 60, 3, 0);

        self::assertNull($driver->reserve('default'));
        self::assertSame(1, $driver->size('default'));
    }

    public function testUnsupportedServerGetsClearMessageInsteadOfSqlError(): void
    {
        if ($this->queueSupported()) {
            self::markTestSkipped('Server ini sudah mendukung SKIP LOCKED; cabang pesan tidak berlaku.');
        }

        $driver = new DatabaseQueueDriver($this->connection);

        try {
            $driver->reserve('default');
            self::fail('Reservasi pada server tanpa SKIP LOCKED harus memberi pesan jelas.');
        } catch (ConfigurationException $exception) {
            self::assertStringContainsString('MariaDB 10.6+', $exception->getMessage());
            self::assertStringContainsString($this->serverVersion(), $exception->getMessage());
            self::assertStringNotContainsString('SQLSTATE', $exception->getMessage());
        }
    }

    public function testNotificationStoreScopesRowsPerNotifiable(): void
    {
        $store = new DatabaseNotificationStore($this->connection);
        $first = new StoreUser(1);
        $second = new StoreUser(2);

        $notification = new class () extends Notification {
            public function via(mixed $notifiable): array
            {
                return ['database'];
            }

            public function toArray(mixed $notifiable): array
            {
                return ['title' => 'Halo', 'message' => 'Pesan'];
            }
        };

        $id = $store->create($first, $notification, $notification->toArray($first));

        self::assertSame(1, $store->unreadCount($first));
        self::assertSame(0, $store->unreadCount($second));

        $rows = $store->forNotifiable($first);
        self::assertCount(1, $rows);
        self::assertSame($id, $rows[0]['id']);
        self::assertSame('Halo', $rows[0]['data']['title']);
        self::assertNull($rows[0]['read_at']);

        self::assertFalse($store->markAsRead($id, $second));
        self::assertTrue($store->markAsRead($id, $first));
        self::assertSame(0, $store->unreadCount($first));
        self::assertCount(1, $store->forNotifiable($first));
        self::assertCount(0, $store->forNotifiable($first, true));
    }

    private function requireQueueSupport(): void
    {
        if ($this->queueSupported()) {
            return;
        }

        self::markTestSkipped(sprintf(
            'Queue database membutuhkan MariaDB 10.6+ atau MySQL 8.0+ (SKIP LOCKED); server ini %s.',
            $this->serverVersion(),
        ));
    }

    private function queueSupported(): bool
    {
        $version = $this->serverVersion();
        $mariadb = str_contains(strtolower($version), 'mariadb');
        $pattern = $mariadb ? '/(\d+\.\d+\.\d+)-MariaDB/i' : '/(\d+\.\d+\.\d+)/';

        return preg_match($pattern, $version, $matches) === 1
            && version_compare($matches[1], $mariadb ? '10.6.0' : '8.0.0', '>=');
    }

    private function serverVersion(): string
    {
        $row = $this->connection->selectOne('select version() as version');

        return (string) ($row['version'] ?? '');
    }
}

final class StoreUser
{
    public function __construct(private readonly int $id)
    {
    }

    public function getKey(): int
    {
        return $this->id;
    }
}
