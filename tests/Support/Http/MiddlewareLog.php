<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Http;

/**
 * Shared sink so middleware ordering can be asserted across different middleware classes.
 */
final class MiddlewareLog
{
    /**
     * @var list<string>
     */
    public static array $events = [];

    public static function reset(): void
    {
        self::$events = [];
    }
}
