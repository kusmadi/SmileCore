<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use SmileCore\Exception\Handler;
use SmileCore\Http\ClientIp;
use SmileCore\Http\ExceptionRenderer;

/**
 * Error log harus memuat alamat visitor, bukan alamat proxy. `TrustProxies` menyimpan
 * alamat asli di atribut `client_ip`; `ExceptionRenderer` meneruskannya lewat
 * `ClientIp::from($request)` ke `Handler::report()`.
 */
final class ExceptionLogClientIpTest extends TestCase
{
    private string $log = '';

    protected function setUp(): void
    {
        $this->log = sys_get_temp_dir() . '/smilecore-log-' . bin2hex(random_bytes(8)) . '.log';
    }

    protected function tearDown(): void
    {
        @unlink($this->log);
    }

    public function testTheLogRecordsTheClientIpBehindATrustedProxy(): void
    {
        $request = $this->request('10.0.0.1')->withAttribute(ClientIp::ATTRIBUTE, '203.0.113.9');

        $response = $this->render($request);

        self::assertSame(500, $response->getStatusCode());

        $contents = (string) file_get_contents($this->log);

        self::assertStringContainsString('ip=203.0.113.9', $contents);
        self::assertStringNotContainsString('ip=10.0.0.1', $contents, 'Alamat proxy tidak boleh tercatat sebagai visitor.');
        self::assertMatchesRegularExpression('/request_id=[A-Za-z0-9._-]+ ip=203\.0\.113\.9 /', $contents);
        self::assertStringContainsString('RuntimeException: gagal', $contents);
    }

    public function testWithoutAProxyThePeerAddressIsLogged(): void
    {
        $this->render($this->request('192.0.2.10'));

        self::assertStringContainsString('ip=192.0.2.10', (string) file_get_contents($this->log));
    }

    public function testAnInvalidAddressCannotBreakTheLogLine(): void
    {
        $request = $this->request('10.0.0.1')->withAttribute(ClientIp::ATTRIBUTE, "203.0.113.9\nip=6.6.6.6");

        $this->render($request);

        $contents = (string) file_get_contents($this->log);

        self::assertStringContainsString('ip=unknown', $contents);
        self::assertStringNotContainsString('6.6.6.6', $contents);
        self::assertSame(1, preg_match_all('/^\[\d{4}-/m', $contents), 'Satu entri log tidak boleh terpecah.');
    }

    private function render(ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
    {
        return (new ExceptionRenderer(false, new Handler(false, $this->log)))
            ->render(new RuntimeException('gagal'), $request);
    }

    private function request(string $remoteAddress): ServerRequestInterface
    {
        return new ServerRequest(
            'GET',
            'http://app.example.test/dashboard',
            [],
            null,
            '1.1',
            ['REMOTE_ADDR' => $remoteAddress],
        );
    }
}
