<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Schedule;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Schedule\CronExpression;

final class CronExpressionTest extends TestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    public function testMatchesWildcardListsRangesAndSteps(): void
    {
        $timestamp = strtotime('2026-12-17 03:30:00 UTC');

        self::assertIsInt($timestamp);
        self::assertTrue((new CronExpression('* * * * *'))->matches($timestamp));
        self::assertTrue((new CronExpression('30 3 * * *'))->matches($timestamp));
        self::assertTrue((new CronExpression('0,30 3 * * *'))->matches($timestamp));
        self::assertTrue((new CronExpression('*/15 * * * *'))->matches($timestamp));
        self::assertTrue((new CronExpression('0-45/15 3 * * *'))->matches($timestamp));
        self::assertFalse((new CronExpression('0 4 * * *'))->matches($timestamp));
        self::assertFalse((new CronExpression('*/7 * * * *'))->matches($timestamp));
    }

    public function testDayOfMonthAndWeekdayUseStandardCronOrSemantics(): void
    {
        // 17 Desember 2026 adalah Kamis (weekday 4).
        $thursday = strtotime('2026-12-17 03:30:00 UTC');
        self::assertIsInt($thursday);

        self::assertTrue((new CronExpression('30 3 17 * 4'))->matches($thursday));
        self::assertTrue((new CronExpression('30 3 18 * 4'))->matches($thursday));
        self::assertTrue((new CronExpression('30 3 17 * 5'))->matches($thursday));
        self::assertFalse((new CronExpression('30 3 18 * 5'))->matches($thursday));
        self::assertFalse((new CronExpression('30 3 31 2 *'))->matches($thursday));

        // 20 Desember 2026 adalah Minggu: 0 dan 7 sama-sama cocok.
        $sunday = strtotime('2026-12-20 03:30:00 UTC');
        self::assertIsInt($sunday);

        self::assertTrue((new CronExpression('30 3 * * 0'))->matches($sunday));
        self::assertTrue((new CronExpression('30 3 * * 7'))->matches($sunday));
        self::assertTrue((new CronExpression('30 3 * * 1-7'))->matches($sunday));
        self::assertFalse((new CronExpression('30 3 * * 1-6'))->matches($sunday));
    }

    public function testRejectsInvalidExpressions(): void
    {
        foreach (['', '* * * *', '* * * * * *', '60 * * * *', '* 24 * * *', '*/0 * * * *', '5-1 * * * *', 'a * * * *'] as $expression) {
            try {
                new CronExpression($expression);
                self::fail('Ekspresi seharusnya ditolak: ' . $expression);
            } catch (ConfigurationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
