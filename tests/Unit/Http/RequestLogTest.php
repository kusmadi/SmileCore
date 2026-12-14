<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use SmileCore\Http\ClientIp;
use SmileCore\Http\Middleware\RequestId;
use SmileCore\Http\Middleware\RequestLog;

/**
 * Access log memakai alamat visitor dan id korelasi, tanpa query string.
 */
final class RequestLogTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/smilecore-request-log-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        @unlink($this->directory . '/request.log');
        @rmdir($this->directory);
    }

    public function testOneLinePerRequestUsesTheVisitorAddressAndRequestId(): void
    {
        $request = $this->request('/dashboard?token=rahasia')
            ->withAttribute(ClientIp::ATTRIBUTE, '203.0.113.9')
            ->withAttribute(RequestId::ATTRIBUTE, 'abc123');

        $response = (new RequestLog($this->directory . '/request.log'))->process(
            $request,
            $this->handler(new Response(201)),
        );

        self::assertSame(201, $response->getStatusCode());

        $contents = (string) file_get_contents($this->directory . '/request.log');

        self::assertStringContainsString('request_id=abc123', $contents);
        self::assertStringContainsString('ip=203.0.113.9', $contents);
        self::assertStringContainsString('GET /dashboard status=201 ms=', $contents);
        self::assertStringNotContainsString('rahasia', $contents, 'Query string tidak boleh dicatat.');
        self::assertStringNotContainsString('10.0.0.1', $contents, 'Alamat proxy tidak boleh tercatat sebagai visitor.');
        self::assertSame(1, substr_count($contents, "\n"));
    }

    public function testAFailedRequestIsLoggedAs500AndTheErrorStillPropagates(): void
    {
        $request = $this->request('/siswa');

        try {
            (new RequestLog($this->directory . '/request.log'))->process(
                $request,
                new class () implements RequestHandlerInterface {
                    public function handle(ServerRequestInterface $request): ResponseInterface
                    {
                        throw new RuntimeException('gagal');
                    }
                },
            );

            self::fail('Exception harus diteruskan ke handler error.');
        } catch (RuntimeException $exception) {
            self::assertSame('gagal', $exception->getMessage());
        }

        self::assertStringContainsString('GET /siswa status=500', (string) file_get_contents($this->directory . '/request.log'));
    }

    public function testAnInvalidAddressIsLoggedAsUnknown(): void
    {
        $request = $this->request('/')->withAttribute(ClientIp::ATTRIBUTE, "203.0.113.9\nip=6.6.6.6");

        (new RequestLog($this->directory . '/request.log'))->process($request, $this->handler(new Response()));

        $contents = (string) file_get_contents($this->directory . '/request.log');

        self::assertStringContainsString('ip=unknown', $contents);
        self::assertStringNotContainsString('6.6.6.6', $contents);
        self::assertSame(1, substr_count($contents, "\n"));
    }

    private function request(string $target): ServerRequestInterface
    {
        return new ServerRequest(
            'GET',
            'http://app.example.test' . $target,
            [],
            null,
            '1.1',
            ['REMOTE_ADDR' => '10.0.0.1'],
        );
    }

    private function handler(ResponseInterface $response): RequestHandlerInterface
    {
        return new class ($response) implements RequestHandlerInterface {
            public function __construct(private readonly ResponseInterface $response)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };
    }
}
