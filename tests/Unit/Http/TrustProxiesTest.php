<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Http\ClientIp;
use SmileCore\Http\Middleware\SecurityHeaders;
use SmileCore\Http\Middleware\TrustProxies;

/**
 * `X-Forwarded-Proto` must upgrade the scheme only when the direct peer is a configured
 * proxy. The upgraded scheme is what makes the session cookie `Secure` and enables HSTS.
 * The same trusted peer also supplies the visitor address from `X-Forwarded-For`.
 */
final class TrustProxiesTest extends TestCase
{
    public function testTrustedPeerWithHttpsHeaderUpgradesTheScheme(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https');

        self::assertSame('https', $seen->getUri()->getScheme());
    }

    public function testUntrustedPeerCannotUpgradeTheScheme(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.9', 'https');

        self::assertSame('http', $seen->getUri()->getScheme());
    }

    public function testEmptyTrustListIgnoresTheHeader(): void
    {
        $seen = $this->process([], '10.0.0.1', 'https');

        self::assertSame('http', $seen->getUri()->getScheme());
    }

    public function testFirstValueOfAProxyChainIsUsed(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https, http');

        self::assertSame('https', $seen->getUri()->getScheme());
    }

    public function testForwardedHttpDoesNotDowngradeAnHttpsRequest(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'http', 'https');

        self::assertSame('https', $seen->getUri()->getScheme());
    }

    public function testUnknownProtocolIsIgnored(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'ftp');

        self::assertSame('http', $seen->getUri()->getScheme());
    }

    public function testIpv4CidrMatchesOnlyInsideTheRange(): void
    {
        self::assertSame('https', $this->process(['203.0.113.0/24'], '203.0.113.7', 'https')->getUri()->getScheme());
        self::assertSame('http', $this->process(['203.0.113.0/24'], '203.0.114.7', 'https')->getUri()->getScheme());
    }

    public function testIpv6CidrIsSupported(): void
    {
        self::assertSame('https', $this->process(['2606:4700::/32'], '2606:4700:10::1', 'https')->getUri()->getScheme());
        self::assertSame('http', $this->process(['2606:4700::/32'], '2606:4701::1', 'https')->getUri()->getScheme());
    }

    public function testMalformedEntriesAndAddressesAreNotTrusted(): void
    {
        self::assertSame('http', $this->process(['10.0.0.0/99'], '10.0.0.1', 'https')->getUri()->getScheme());
        self::assertSame('http', $this->process(['10.0.0.1/abc'], '10.0.0.1', 'https')->getUri()->getScheme());
        self::assertSame('http', $this->process(['bukan-ip'], '10.0.0.1', 'https')->getUri()->getScheme());
    }

    public function testTrustedPeerSetsTheClientAddressFromTheForwardedForHeader(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https', 'http', '203.0.113.9');

        self::assertSame('203.0.113.9', $seen->getAttribute(ClientIp::ATTRIBUTE));
        self::assertSame('203.0.113.9', ClientIp::from($seen));
    }

    public function testUntrustedPeerCannotSetTheClientAddress(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.9', 'https', 'http', '203.0.113.9');

        self::assertNull($seen->getAttribute(ClientIp::ATTRIBUTE));
        self::assertSame('10.0.0.9', ClientIp::from($seen));
    }

    public function testWithoutAForwardedForHeaderThePeerStaysTheClient(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https');

        self::assertNull($seen->getAttribute(ClientIp::ATTRIBUTE));
        self::assertSame('10.0.0.1', ClientIp::from($seen));
    }

    public function testRightmostUntrustedAddressWinsOverASpoofedLeftmostValue(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https', 'http', '6.6.6.6, 198.51.100.7');

        self::assertSame('198.51.100.7', ClientIp::from($seen));
    }

    public function testTrustedHopsAreSkippedWhenWalkingTheChain(): void
    {
        $seen = $this->process(['10.0.0.1', '10.0.0.2'], '10.0.0.1', 'https', 'http', '203.0.113.9, 10.0.0.2, 10.0.0.1');

        self::assertSame('203.0.113.9', ClientIp::from($seen));
    }

    public function testAllTrustedHopsFallBackToTheLeftmostAddress(): void
    {
        $seen = $this->process(['10.0.0.1', '10.0.0.2'], '10.0.0.1', 'https', 'http', '10.0.0.2');

        self::assertSame('10.0.0.2', ClientIp::from($seen));
    }

    public function testMalformedForwardedForHeaderIsIgnored(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https', 'http', '203.0.113.9, bukan-ip');

        self::assertNull($seen->getAttribute(ClientIp::ATTRIBUTE));
        self::assertSame('10.0.0.1', ClientIp::from($seen));
    }

    public function testIpv6ForwardedAddressIsAccepted(): void
    {
        $seen = $this->process(['10.0.0.1'], '10.0.0.1', 'https', 'http', '2606:4700:10::1');

        self::assertSame('2606:4700:10::1', ClientIp::from($seen));
    }

    public function testClientIpFallsBackToThePeerAndThenToUnknown(): void
    {
        self::assertSame('192.0.2.10', ClientIp::from($this->request('192.0.2.10')));
        self::assertSame('unknown', ClientIp::from($this->request('')));
    }

    public function testHstsIsSentAfterTheSchemeUpgrade(): void
    {
        $trust = new TrustProxies(['127.0.0.1']);
        $headers = new SecurityHeaders();

        $handler = new class ($headers) implements RequestHandlerInterface {
            public function __construct(private readonly SecurityHeaders $headers)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->headers->process($request, new class () implements RequestHandlerInterface {
                    public function handle(ServerRequestInterface $request): ResponseInterface
                    {
                        return new Response();
                    }
                });
            }
        };

        $request = new ServerRequest(
            'GET',
            'http://app.example.test/',
            ['X-Forwarded-Proto' => 'https'],
            null,
            '1.1',
            ['REMOTE_ADDR' => '127.0.0.1'],
        );

        $response = $trust->process($request, $handler);

        self::assertStringContainsString('max-age=', $response->getHeaderLine('Strict-Transport-Security'));
    }

    /**
     * @param list<string> $trusted
     */
    private function process(
        array $trusted,
        string $remoteAddress,
        string $forwardedProto,
        string $scheme = 'http',
        string $forwardedFor = '',
    ): ServerRequestInterface {
        $handler = new class () implements RequestHandlerInterface {
            public ?ServerRequestInterface $seen = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->seen = $request;

                return new Response();
            }
        };

        $headers = ['X-Forwarded-Proto' => $forwardedProto];

        if ($forwardedFor !== '') {
            $headers['X-Forwarded-For'] = $forwardedFor;
        }

        $request = new ServerRequest(
            'GET',
            $scheme . '://app.example.test/',
            $headers,
            null,
            '1.1',
            ['REMOTE_ADDR' => $remoteAddress],
        );

        (new TrustProxies($trusted))->process($request, $handler);

        self::assertNotNull($handler->seen);

        return $handler->seen;
    }

    private function request(string $remoteAddress): ServerRequest
    {
        return new ServerRequest('GET', 'http://app.example.test/', [], null, '1.1', ['REMOTE_ADDR' => $remoteAddress]);
    }
}
