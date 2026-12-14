<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use Closure;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunction;
use SmileCore\Container\Container;
use SmileCore\Exception\SmileException;
use SmileCore\Http\ArgumentResolver;
use SmileCore\Session\Session;

final class ArgumentResolverTest extends TestCase
{
    public function testInjectsTheRequest(): void
    {
        $arguments = $this->resolve(static fn (ServerRequestInterface $request): string => 'ok', []);

        self::assertInstanceOf(ServerRequestInterface::class, $arguments[0]);
    }

    public function testInjectsARequestAttributeMatchingTheType(): void
    {
        $session = new Session(str_repeat('a', 40), ['user_id' => 5], false);

        $arguments = $this->resolve(
            static fn (Session $session): string => 'ok',
            [],
            session: $session,
        );

        self::assertSame($session, $arguments[0]);
    }

    public function testCastsRouteParametersToTheDeclaredType(): void
    {
        $arguments = $this->resolve(static fn (int $id, string $slug): string => 'ok', ['id' => '42', 'slug' => 'abc']);

        self::assertSame(42, $arguments[0]);
        self::assertSame('abc', $arguments[1]);
    }

    public function testResolvesServicesFromTheContainer(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $container->instance(\stdClass::class, $service);

        $reflection = new ReflectionFunction(static fn (\stdClass $service): string => 'ok');
        $arguments = (new ArgumentResolver($container))->resolve($reflection, new ServerRequest('GET', '/'));

        self::assertSame($service, $arguments[0]);
    }

    public function testUsesDefaultValueWhenNothingMatches(): void
    {
        $arguments = $this->resolve(static fn (string $page = '1'): string => 'ok', []);

        self::assertSame('1', $arguments[0]);
    }

    public function testUnresolvableScalarFailsLoudly(): void
    {
        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('id');

        $this->resolve(static fn (int $id): string => 'ok', []);
    }

    /**
     * @param array<string, string> $routeParameters
     *
     * @return list<mixed>
     */
    private function resolve(Closure $callable, array $routeParameters, ?Session $session = null): array
    {
        $request = new ServerRequest('GET', '/');

        if ($session instanceof Session) {
            $request = $request->withAttribute(Session::class, $session);
        }

        return (new ArgumentResolver(new Container()))->resolve(
            new ReflectionFunction($callable),
            $request,
            $routeParameters,
        );
    }
}
