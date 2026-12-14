<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use SmileCore\Config\Config;

final class ConfigTest extends TestCase
{
    public function testReadsNestedValuesWithDotNotation(): void
    {
        $config = new Config(['app' => ['name' => 'Smile', 'debug' => false]]);

        self::assertSame('Smile', $config->get('app.name'));
        self::assertFalse($config->get('app.debug'));
    }

    public function testMissingKeyReturnsDefault(): void
    {
        $config = new Config(['app' => ['name' => 'Smile']]);

        self::assertNull($config->get('app.missing'));
        self::assertSame('fallback', $config->get('app.missing', 'fallback'));
    }

    public function testHasDistinguishesNullFromMissing(): void
    {
        $config = new Config(['mail' => ['from' => null]]);

        self::assertTrue($config->has('mail.from'));
        self::assertFalse($config->has('mail.reply_to'));
    }

    public function testSetCreatesNestedStructure(): void
    {
        $config = new Config();
        $config->set('database.connections.mysql.host', '127.0.0.1');

        self::assertSame('127.0.0.1', $config->get('database.connections.mysql.host'));
    }

    public function testCastsStringBoolAndInt(): void
    {
        $config = new Config([
            'app' => [
                'debug' => 'true',
                'port' => '8080',
                'name' => 'Smile',
            ],
        ]);

        self::assertTrue($config->bool('app.debug'));
        self::assertSame(8080, $config->int('app.port'));
        self::assertSame('Smile', $config->string('app.name'));
    }

    public function testMergeReplacesValuesRecursively(): void
    {
        $config = new Config(['app' => ['name' => 'A', 'env' => 'local']]);
        $config->merge(['app' => ['name' => 'B']]);

        self::assertSame('B', $config->get('app.name'));
        self::assertSame('local', $config->get('app.env'));
    }
}
