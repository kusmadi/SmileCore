<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Diagnostics;

use PHPUnit\Framework\TestCase;
use SmileCore\Diagnostics\Check;
use SmileCore\Diagnostics\DiagnosticStatus;
use SmileCore\Diagnostics\Doctor;
use SmileCore\Foundation\Application;
use SmileCore\Tests\Support\TempProject;

final class DoctorTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testHealthyProjectHasNoFailures(): void
    {
        $report = (new Doctor(Application::create($this->base)->boot()))->run();

        self::assertFalse($report->hasFailures(), $this->describe($report->checks()));
        self::assertGreaterThan(0, $report->count(DiagnosticStatus::Ok));
    }

    public function testReportsPhpVersion(): void
    {
        $report = (new Doctor(Application::create($this->base)->boot()))->run();

        $check = $this->find($report->checks(), 'PHP >= ' . Application::MINIMUM_PHP);

        self::assertNotNull($check);
        self::assertSame(DiagnosticStatus::Ok, $check->status);
    }

    public function testMissingApplicationKeyIsAFailure(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['key' => '']);

        $report = (new Doctor(Application::create($this->base)->boot()))->run();
        $check = $this->find($report->checks(), 'APP_KEY');

        self::assertNotNull($check);
        self::assertSame(DiagnosticStatus::Fail, $check->status);
        self::assertTrue($report->hasFailures());
    }

    public function testShortApplicationKeyIsAWarning(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['key' => 'short']);

        $report = (new Doctor(Application::create($this->base)->boot()))->run();
        $check = $this->find($report->checks(), 'APP_KEY');

        self::assertNotNull($check);
        self::assertSame(DiagnosticStatus::Warn, $check->status);
    }

    public function testReportSerializesForJsonOutput(): void
    {
        $report = (new Doctor(Application::create($this->base)->boot()))->run();
        $array = $report->toArray();

        self::assertSame('OK', $array['status']);
        self::assertArrayHasKey('checks', $array);
        self::assertNotEmpty($array['checks']);
    }

    /**
     * @param list<Check> $checks
     */
    private function find(array $checks, string $name): ?Check
    {
        foreach ($checks as $check) {
            if ($check->name === $name) {
                return $check;
            }
        }

        return null;
    }

    /**
     * @param list<Check> $checks
     */
    private function describe(array $checks): string
    {
        $failures = array_filter($checks, static fn (Check $check): bool => $check->status === DiagnosticStatus::Fail);

        return implode('; ', array_map(
            static fn (Check $check): string => $check->name . ': ' . $check->detail,
            array_values($failures),
        ));
    }
}
