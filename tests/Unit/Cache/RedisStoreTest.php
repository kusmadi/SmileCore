<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Cache;

use PHPUnit\Framework\TestCase;
use SmileCore\Cache\Cache;
use SmileCore\Cache\RedisStore;

final class RedisStoreTest extends TestCase
{
    public function testImplementsStoreCommandsWithFakeTransport(): void
    {
        $items = [];
        $commands = [];
        $transport = static function (array $command) use (&$items, &$commands): mixed {
            $commands[] = $command;
            $name = strtoupper($command[0]);

            return match ($name) {
                'GET' => $items[$command[1]] ?? null,
                'SET' => (static function () use (&$items, $command): string {
                    $items[$command[1]] = $command[2];

                    return 'OK';
                })(),
                'SETEX' => (static function () use (&$items, $command): string {
                    $items[$command[1]] = $command[3];

                    return 'OK';
                })(),
                'DEL' => (static function () use (&$items, $command): int {
                    $deleted = 0;

                    foreach (array_slice($command, 1) as $key) {
                        if (array_key_exists($key, $items)) {
                            unset($items[$key]);
                            $deleted++;
                        }
                    }

                    return $deleted;
                })(),
                'EXISTS' => array_key_exists($command[1], $items) ? 1 : 0,
                'SCAN' => ['0', array_keys($items)],
                'EVAL' => (static function () use (&$items, $command): string {
                    $key = $command[3];
                    $now = (int) $command[4];
                    $ttl = (int) $command[5];
                    $current = isset($items[$key]) ? json_decode((string) $items[$key], true) : null;
                    $attempts = 1;
                    $resetAt = $now + $ttl;

                    if (is_array($current) && is_numeric($current['reset_at'] ?? null) && (int) $current['reset_at'] > $now) {
                        $attempts = (int) ($current['attempts'] ?? 0) + 1;
                        $resetAt = (int) $current['reset_at'];
                    }

                    $payload = json_encode(['attempts' => $attempts, 'reset_at' => $resetAt], JSON_THROW_ON_ERROR);
                    $items[$key] = $payload;

                    return $payload;
                })(),
                'INCR' => (static function () use (&$items, $command): int {
                    $next = (int) ($items[$command[1]] ?? 0) + 1;
                    $items[$command[1]] = (string) $next;

                    return $next;
                })(),
                default => null,
            };
        };
        $store = new RedisStore(['prefix' => 'app'], $transport);
        $cache = new Cache($store, 'app');

        $cache->put('user', ['id' => 7], 60);
        self::assertSame(['id' => 7], $cache->get('user'));
        self::assertTrue($cache->has('user'));
        self::assertSame(1, $cache->increment('hits', 1, 60));
        self::assertSame(2, $cache->increment('hits', 1, 60));
        $window = $cache->incrementWindow('window', 60);
        self::assertSame(1, $window['attempts']);
        self::assertSame(2, $cache->incrementWindow('window', 60)['attempts']);
        self::assertTrue($cache->forget('user'));
        self::assertFalse($cache->has('user'));
        $cache->put('a', 1, 60);
        $cache->flush();
        self::assertSame([], $items);
        self::assertContains('SETEX', array_column($commands, 0));
        self::assertContains('EXISTS', array_column($commands, 0));
    }
}
