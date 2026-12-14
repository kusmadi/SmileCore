<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Queue;

use SmileCore\Queue\Job;

final class RecordingJob implements Job
{
    /**
     * @var list<string>
     */
    public static array $handled = [];

    public function __construct(private readonly string $label = 'job')
    {
    }

    public function handle(): void
    {
        self::$handled[] = $this->label;
    }
}
