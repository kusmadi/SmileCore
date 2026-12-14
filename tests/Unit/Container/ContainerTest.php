<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Container;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use SmileCore\Container\Container;
use SmileCore\Container\Exception\ContainerException;
use SmileCore\Container\Exception\NotFoundException;

final class ContainerTest extends TestCase
{
    public function testResolvesClassWithAutowireadDependency(): void
    {
        $container = new Container();

        $service = $container->get(NeedsStandalone::class);

        self::assertInstanceOf(NeedsStandalone::class, $service);
        self::assertInstanceOf(Standalone::class, $service->dependency);
    }

    public function testSingletonReturnsTheSameInstance(): void
    {
        $container = new Container();
        $container->singleton(Standalone::class, fn (): Standalone => new Standalone());

        self::assertSame($container->get(Standalone::class), $container->get(Standalone::class));
    }

    public function testFactoryBindingIsInvokedEveryTime(): void
    {
        $container = new Container();
        $counter = 0;
        $container->bind(Standalone::class, function () use (&$counter): Standalone {
            $counter++;

            return new Standalone();
        });

        $container->get(Standalone::class);
        $container->get(Standalone::class);

        self::assertSame(2, $counter);
    }

    public function testInstanceIsReturnedAsIs(): void
    {
        $container = new Container();
        $instance = new Standalone();
        $container->instance(Standalone::class, $instance);

        self::assertSame($instance, $container->get(Standalone::class));
    }

    public function testContainerResolvesItselfByPsrInterface(): void
    {
        $container = new Container();

        self::assertSame($container, $container->get(ContainerInterface::class));
    }

    public function testUnknownIdIsNotFound(): void
    {
        $container = new Container();

        self::assertFalse($container->has('not.a.service'));

        $this->expectException(NotFoundException::class);

        $container->get('not.a.service');
    }

    public function testScalarParameterWithoutDefaultFailsLoudly(): void
    {
        $container = new Container();

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('name');

        $container->get(NeedsScalar::class);
    }

    public function testCircularDependencyIsDetected(): void
    {
        $container = new Container();

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('melingkar');

        $container->get(CircularA::class);
    }

    public function testResolvingAfterBootDoesNotCacheNonSharedBindings(): void
    {
        $container = new Container();

        self::assertNotSame($container->get(Standalone::class), $container->get(Standalone::class));
    }
}

final class Standalone
{
}

final class NeedsStandalone
{
    public function __construct(public readonly Standalone $dependency)
    {
    }
}

final class NeedsScalar
{
    public function __construct(public readonly string $name)
    {
    }
}

final class CircularA
{
    public function __construct(public readonly CircularB $b)
    {
    }
}

final class CircularB
{
    public function __construct(public readonly CircularA $a)
    {
    }
}
