<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Env;

use PHPUnit\Framework\TestCase;
use SmileCore\Env\Env;
use SmileCore\Exception\ConfigurationException;

final class EnvTest extends TestCase
{
    public function testReadsValuesFromReader(): void
    {
        $env = $this->env(['APP_NAME' => 'Smile']);

        self::assertSame('Smile', $env->get('APP_NAME'));
        self::assertSame('Smile', $env->string('APP_NAME'));
    }

    public function testEmptyValueFallsBackToDefault(): void
    {
        $env = $this->env(['APP_NAME' => '']);

        self::assertNull($env->get('APP_NAME'));
        self::assertSame('Default', $env->string('APP_NAME', 'Default'));
    }

    public function testBoolCastsCommonRepresentations(): void
    {
        $env = $this->env(['ON' => 'true', 'OFF' => 'false', 'ONE' => '1']);

        self::assertTrue($env->bool('ON'));
        self::assertFalse($env->bool('OFF'));
        self::assertTrue($env->bool('ONE'));
        self::assertTrue($env->bool('MISSING', true));
    }

    public function testIntCastsNumericStrings(): void
    {
        $env = $this->env(['PORT' => '8080', 'BAD' => 'abc']);

        self::assertSame(8080, $env->int('PORT'));
        self::assertSame(42, $env->int('BAD', 42));
    }

    public function testRequiredThrowsWhenMissing(): void
    {
        $env = $this->env([]);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('APP_KEY');

        $env->required('APP_KEY');
    }

    /**
     * @param array<string, string> $values
     */
    private function env(array $values): Env
    {
        return new Env(static fn (string $key): string|false => $values[$key] ?? false);
    }
}
