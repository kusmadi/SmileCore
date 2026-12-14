<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Foundation;

use SmileCore\Foundation\ServiceProvider;

final class RecordingProvider extends ServiceProvider
{
    /**
     * @var list<string>
     */
    public array $events = [];

    public function register(): void
    {
        $this->events[] = 'register';
    }

    public function boot(): void
    {
        $this->events[] = 'boot';
    }
}
