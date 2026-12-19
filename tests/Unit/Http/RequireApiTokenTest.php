<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SmileCore\Http\Response;

require_once dirname(__DIR__, 3) . '/examples/DataSiswa/app/Http/Middleware/RequireApiToken.php';

use App\Http\Middleware\RequireApiToken;

final class RequireApiTokenTest extends TestCase
{
    private const TOKEN = 'test-write-token';

    public function testWriteWithoutBearerTokenIsRejected(): void
    {
        $response = (new RequireApiToken(self::TOKEN))->process(
            new ServerRequest('POST', '/api/v1/students'),
            $this->handler(),
        );

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
        self::assertStringContainsString('unauthorized', (string) $response->getBody());
    }

    public function testWriteWithWrongBearerTokenIsRejected(): void
    {
        $request = (new ServerRequest('DELETE', '/api/v1/students/1'))
            ->withHeader('Authorization', 'Bearer wrong-token');

        $response = (new RequireApiToken(self::TOKEN))->process($request, $this->handler());

        self::assertSame(401, $response->getStatusCode());
    }

    public function testWriteWithValidBearerTokenPasses(): void
    {
        $request = (new ServerRequest('POST', '/api/v1/students'))
            ->withHeader('Authorization', 'Bearer ' . self::TOKEN);

        $response = (new RequireApiToken(self::TOKEN))->process($request, $this->handler());

        self::assertSame(204, $response->getStatusCode());
    }

    public function testWriteIsRejectedWhenTokenIsNotConfigured(): void
    {
        $request = (new ServerRequest('POST', '/api/v1/students'))
            ->withHeader('Authorization', 'Bearer anything');

        $response = (new RequireApiToken(''))->process($request, $this->handler());

        self::assertSame(503, $response->getStatusCode());
    }

    private function handler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return Response::noContent();
            }
        };
    }
}
