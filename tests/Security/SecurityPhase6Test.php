<?php

declare(strict_types=1);

namespace SmileCore\Tests\Security;

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\UploadedFile;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use SmileCore\Cache\ArrayStore;
use SmileCore\Cache\Cache;
use SmileCore\Container\Container;
use SmileCore\Http\ArgumentResolver;
use SmileCore\Http\ExceptionRenderer;
use SmileCore\Http\Kernel;
use SmileCore\Http\Middleware\HandleCors;
use SmileCore\Http\Middleware\RequestId;
use SmileCore\Http\Middleware\RequestSizeLimit;
use SmileCore\Http\Middleware\SecurityHeaders;
use SmileCore\Http\Middleware\ThrottleRequests;
use SmileCore\Http\Response;
use SmileCore\Routing\Router;
use SmileCore\Security\RateLimiter;
use SmileCore\Storage\StorageManager;
use SmileCore\Storage\Upload;
use SmileCore\Tests\Support\TempProject;

/**
 * PHASE 6 acceptance: the production-hardening baseline must hold under attack-style input.
 *
 * The tests drive the real kernel with the real middleware, not mocks, so header ordering,
 * short-circuiting, and error rendering are all exercised.
 */
final class SecurityPhase6Test extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private string $base = '';

    private RateLimiter $limiter;

    private Upload $upload;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
        $this->limiter = new RateLimiter(new Cache(new ArrayStore()));
        $this->upload = new Upload(
            new StorageManager([
                'default' => 'private',
                'disks' => ['private' => ['driver' => 'local', 'root' => 'storage/app/private']],
            ], $this->base),
            ['directory' => 'uploads', 'max_bytes' => 2 * 1024 * 1024],
        );
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testEveryResponseCarriesSecurityHeadersAndAFreshNonce(): void
    {
        $kernel = $this->kernel();

        $first = $kernel->handle(new ServerRequest('GET', '/'));
        $firstPolicy = $first->getHeaderLine('Content-Security-Policy');
        preg_match("/script-src 'self' 'nonce-([A-Za-z0-9_-]{20,})'/", $firstPolicy, $firstMatch);
        $firstNonce = $firstMatch[1] ?? '';
        self::assertSame($firstNonce, csp_nonce(), 'Helper harus mengembalikan nonce respons pertama.');

        $second = $kernel->handle(new ServerRequest('GET', '/'));

        $policy = $firstPolicy;

        self::assertSame('nosniff', $first->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('DENY', $first->getHeaderLine('X-Frame-Options'));
        self::assertStringContainsString("default-src 'self'", $policy);
        self::assertStringContainsString("object-src 'none'", $policy);
        self::assertStringContainsString("frame-ancestors 'none'", $policy);
        self::assertSame(0, preg_match("/script-src[^;]*'unsafe-inline'/", $policy), 'script-src tidak boleh mengizinkan unsafe-inline.');

        self::assertSame(1, preg_match("/script-src 'self' 'nonce-[A-Za-z0-9_-]{20,}'/", $policy));

        self::assertSame(1, preg_match("/'nonce-([A-Za-z0-9_-]{20,})'/", $second->getHeaderLine('Content-Security-Policy'), $secondMatch));
        self::assertNotSame($firstNonce, $secondMatch[1]);

        self::assertSame('', $kernel->handle(new ServerRequest('GET', '/missing'))->getHeaderLine('Strict-Transport-Security'));
    }

    public function testHstsIsOnlySentOverHttps(): void
    {
        $kernel = $this->kernel();

        $secure = $kernel->handle(new ServerRequest('GET', 'https://example.test/'));
        $plain = $kernel->handle(new ServerRequest('GET', 'http://example.test/'));

        self::assertSame('max-age=31536000; includeSubDomains', $secure->getHeaderLine('Strict-Transport-Security'));
        self::assertSame('', $plain->getHeaderLine('Strict-Transport-Security'));
    }

    public function testRequestIdIsGeneratedReusedAndReturnedOnErrors(): void
    {
        $kernel = $this->kernel();

        $generated = $kernel->handle(new ServerRequest('GET', '/'));
        self::assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $generated->getHeaderLine(RequestId::HEADER));

        $reused = $kernel->handle((new ServerRequest('GET', '/'))->withHeader(RequestId::HEADER, 'trace-12345678'));
        self::assertSame('trace-12345678', $reused->getHeaderLine(RequestId::HEADER));

        $injected = $kernel->handle((new ServerRequest('GET', '/'))->withHeader(RequestId::HEADER, 'bad id<script>'));
        self::assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $injected->getHeaderLine(RequestId::HEADER));

        $missing = $kernel->handle(new ServerRequest('GET', '/tidak-ada'));
        self::assertSame(404, $missing->getStatusCode());
        self::assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $missing->getHeaderLine(RequestId::HEADER));
    }

    public function testOversizedRequestBodyIsRejectedBeforeTheController(): void
    {
        $called = false;
        $kernel = $this->kernel(maxBodyBytes: 1024, onPost: static function () use (&$called): ResponseInterface {
            $called = true;

            return Response::text('accepted');
        });

        $response = $kernel->handle(
            (new ServerRequest('POST', '/submit'))
                ->withHeader('Content-Length', '2048')
                ->withHeader('Accept', 'application/json'),
        );

        self::assertSame(413, $response->getStatusCode());
        self::assertFalse($called);
        self::assertStringContainsString('melebihi batas', (string) $response->getBody());
    }

    public function testCorsAllowsOnlyConfiguredOrigins(): void
    {
        $kernel = $this->kernel(cors: [
            'enabled' => true,
            'allowed_origins' => ['https://app.example.test'],
            'credentials' => true,
        ]);

        $preflight = $kernel->handle(
            (new ServerRequest('OPTIONS', '/'))->withHeader('Origin', 'https://app.example.test'),
        );

        self::assertSame(204, $preflight->getStatusCode());
        self::assertSame('https://app.example.test', $preflight->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertSame('true', $preflight->getHeaderLine('Access-Control-Allow-Credentials'));
        self::assertStringContainsString('Origin', $preflight->getHeaderLine('Vary'));

        $foreign = $kernel->handle((new ServerRequest('GET', '/'))->withHeader('Origin', 'https://evil.example.test'));
        self::assertSame('', $foreign->getHeaderLine('Access-Control-Allow-Origin'));

        $wildcard = $this->kernel(cors: ['enabled' => true, 'allowed_origins' => ['*'], 'credentials' => true])
            ->handle((new ServerRequest('GET', '/'))->withHeader('Origin', 'https://evil.example.test'));
        self::assertSame('', $wildcard->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function testRateLimitBlocksTheNthRequestPerAddress(): void
    {
        $kernel = $this->kernel();

        $request = static fn (string $ip): ServerRequest => new ServerRequest('GET', '/limited', [], null, '1.1', ['REMOTE_ADDR' => $ip]);

        self::assertSame(200, $kernel->handle($request('192.0.2.1'))->getStatusCode());
        self::assertSame(200, $kernel->handle($request('192.0.2.1'))->getStatusCode());

        $blocked = $kernel->handle($request('192.0.2.1'));
        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));

        self::assertSame(200, $kernel->handle($request('192.0.2.2'))->getStatusCode());
    }

    public function testProductionErrorsDoNotLeakDetails(): void
    {
        $kernel = $this->kernel();

        $response = $kernel->handle((new ServerRequest('GET', '/boom'))->withHeader('Accept', 'application/json'));
        $body = (string) $response->getBody();

        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('SECRET-DETAIL', $body);
        self::assertStringNotContainsString('RuntimeException', $body);
        self::assertStringNotContainsString($this->base, $body);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, mixed> $error */
        $error = $payload['error'];
        self::assertSame(500, $error['status']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{16}$/', (string) $error['request_id']);
        self::assertSame($response->getHeaderLine(RequestId::HEADER), $error['request_id']);
    }

    public function testUploadEndpointRejectsDisguisedPhpAndStoresRealImages(): void
    {
        $kernel = $this->kernel();

        $malicious = $kernel->handle($this->uploadRequest('<?php echo "pwned";', 'photo.png', 'image/png'));
        self::assertSame(422, $malicious->getStatusCode());
        self::assertSame([], glob($this->base . '/storage/app/private/uploads/*/*/*') ?: []);
        self::assertStringNotContainsString('pwned', (string) $malicious->getBody());

        $valid = $kernel->handle($this->uploadRequest(base64_decode(self::PNG, true) ?: '', 'shell.php', 'application/x-php'));
        self::assertSame(200, $valid->getStatusCode());

        /** @var array<string, mixed> $stored */
        $stored = json_decode((string) $valid->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('image/png', $stored['mime_type']);
        self::assertStringEndsWith('.png', (string) $stored['path']);
        self::assertFileExists($this->base . '/storage/app/private/' . $stored['path']);
    }

    public function testTraversalInUploadedFilenameCannotEscapeStorage(): void
    {
        $kernel = $this->kernel();

        $response = $kernel->handle($this->uploadRequest(base64_decode(self::PNG, true) ?: '', '../../../../etc/passwd.png', 'image/png'));

        self::assertSame(200, $response->getStatusCode());

        /** @var array<string, mixed> $stored */
        $stored = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertStringStartsWith('uploads/', (string) $stored['path']);
        self::assertStringNotContainsString('..', (string) $stored['path']);
        self::assertFileDoesNotExist($this->base . '/etc/passwd.png');
    }

    private function uploadRequest(string $contents, string $clientName, string $clientMime): ServerRequestInterface
    {
        $temporary = $this->base . '/tmp-' . bin2hex(random_bytes(4));
        file_put_contents($temporary, $contents);

        return (new ServerRequest('POST', '/upload'))->withUploadedFiles([
            'file' => new UploadedFile($temporary, strlen($contents), UPLOAD_ERR_OK, $clientName, $clientMime),
        ]);
    }

    private function kernel(
        int $maxBodyBytes = 10 * 1024 * 1024,
        array $cors = [],
        ?\Closure $onPost = null,
    ): Kernel {
        $container = new Container();
        $container->instance(RateLimiter::class, $this->limiter);
        $container->instance(Upload::class, $this->upload);
        $container->bind(RequestId::class, static fn (): RequestId => new RequestId());
        $container->bind(SecurityHeaders::class, static fn (): SecurityHeaders => new SecurityHeaders());
        $container->bind(RequestSizeLimit::class, static fn (): RequestSizeLimit => new RequestSizeLimit($maxBodyBytes));
        $container->bind(HandleCors::class, static fn (): HandleCors => new HandleCors($cors));
        $throttle = fn (): ThrottleRequests => new ThrottleRequests($this->limiter);
        $container->bind(ThrottleRequests::class, $throttle);
        $container->bind('throttle', $throttle);

        $router = new Router();
        $router->get('/', static fn (): ResponseInterface => Response::html('<html lang="id"><body>ok</body></html>'));
        $router->get('/limited', static fn (): ResponseInterface => Response::text('ok'))->middleware('throttle:2,1');
        $router->get('/boom', static function (): ResponseInterface {
            throw new RuntimeException('SECRET-DETAIL at /srv/app');
        });
        $router->post('/submit', $onPost ?? static fn (): ResponseInterface => Response::text('accepted'));
        $router->post('/upload', function (ServerRequestInterface $request): ResponseInterface {
            $file = $request->getUploadedFiles()['file'] ?? null;

            if (!$file instanceof UploadedFileInterface) {
                return Response::json(['error' => ['message' => 'file wajib diisi']], 422);
            }

            return Response::json($this->upload->store($file)->toArray());
        });

        return new Kernel(
            $container,
            $router,
            new ArgumentResolver($container),
            new ExceptionRenderer(false, null),
            [RequestId::class, SecurityHeaders::class, RequestSizeLimit::class, HandleCors::class],
        );
    }
}
