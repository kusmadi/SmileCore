<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Queue;

use PHPUnit\Framework\TestCase;
use SmileCore\Queue\ArrayQueueDriver;
use SmileCore\Queue\Queue;
use SmileCore\Queue\QueueManager;
use SmileCore\Queue\Worker;
use SmileCore\Tests\Support\Queue\FailingJob;
use SmileCore\Tests\Support\Queue\RecordingJob;

final class QueueWorkerTest extends TestCase
{
    protected function setUp(): void
    {
        RecordingJob::$handled = [];
        FailingJob::$attempts = 0;
    }

    protected function tearDown(): void
    {
        Queue::forget();
    }

    public function testWorkerProcessesQueuedJob(): void
    {
        $driver = new ArrayQueueDriver();
        $manager = new QueueManager($driver, 'default', 3, 0);
        $worker = new Worker($manager);

        $manager->push(new RecordingJob('satu'));
        self::assertSame(1, $manager->size('default'));

        $summary = $worker->runOnce('default');

        self::assertSame(1, $summary->processed);
        self::assertSame(0, $summary->failed);
        self::assertSame(['satu'], RecordingJob::$handled);
        self::assertSame(0, $manager->size('default'));
    }

    public function testRespectsDelay(): void
    {
        $driver = new ArrayQueueDriver();
        $manager = new QueueManager($driver, 'default', 3, 0);
        $worker = new Worker($manager);

        $manager->push(new RecordingJob('nanti'), null, 60);

        self::assertSame(0, $worker->runOnce('default')->processed);
        self::assertSame(1, $manager->size('default'));
    }

    public function testRetriesUntilMaxAttemptsThenMovesToFailed(): void
    {
        $driver = new ArrayQueueDriver();
        $manager = new QueueManager($driver, 'default', 3, 0);
        $worker = new Worker($manager);

        $manager->push(new FailingJob());
        $summary = $worker->drain('failing', 10, true);

        self::assertSame(2, FailingJob::$attempts);
        self::assertSame(1, $summary->failed);
        self::assertSame(0, $manager->size('failing'));

        $failed = $manager->failed();
        self::assertCount(1, $failed);
        self::assertStringContainsString('job gagal', $failed[0]['exception']);

        self::assertSame(1, $manager->retryFailed());
        self::assertSame(1, $manager->size('failing'));
        self::assertSame([], $manager->failed());
    }

    public function testQueueFacadeUsesConfiguredManager(): void
    {
        $driver = new ArrayQueueDriver();
        $manager = new QueueManager($driver);
        Queue::useManager($manager);

        Queue::push(new RecordingJob('facade'));
        (new Worker($manager))->runOnce('default');

        self::assertSame(['facade'], RecordingJob::$handled);
    }

    public function testEmptyQueueIsReported(): void
    {
        $worker = new Worker(new QueueManager(new ArrayQueueDriver()));

        $summary = $worker->runOnce('default');

        self::assertTrue($summary->emptiedQueue);
        self::assertSame(0, $summary->total());
    }
}
