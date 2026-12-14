<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Queue;

use RuntimeException;
use SmileCore\Queue\QueueableJob;

final class FailingJob extends QueueableJob
{
    public static int $attempts = 0;

    public function __construct(private readonly bool $fail = true)
    {
    }

    public function handle(): void
    {
        self::$attempts++;

        if ($this->fail) {
            throw new RuntimeException('job gagal');
        }
    }

    public function queueName(): string
    {
        return 'failing';
    }

    public function maxAttempts(): int
    {
        return 2;
    }

    public function retryAfter(): int
    {
        return 0;
    }
}
