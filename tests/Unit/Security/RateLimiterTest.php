<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Security;

use GuzzleHttp\Psr7\ServerRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Cache\ArrayStore;
use SmileCore\Cache\Cache;
use SmileCore\Http\CallableRequestHandler;
use SmileCore\Http\Middleware\ThrottleRequests;
use SmileCore\Http\Middleware\TrustProxies;
use SmileCore\Http\Response;
use SmileCore\Security\RateLimiter;
use SmileCore\Tests\Support\TempProject;

final class RateLimiterTest extends TestCase
{
    public function testCountsAttemptsWithinTheWindow(): void
    {
        $limiter = $this->limiter();

        self::assertSame(0, $limiter->attempts('ip'));
        self::assertSame(1, $limiter->hit('ip', 60));
        self::assertSame(2, $limiter->hit('ip', 60));
        self::assertSame(2, $limiter->attempts('ip'));

        self::assertFalse($limiter->tooManyAttempts('ip', 3));
        $limiter->hit('ip', 60);
        self::assertTrue($limiter->tooManyAttempts('ip', 3));
        self::assertGreaterThan(0, $limiter->availableIn('ip'));
        self::assertLessThanOrEqual(60, $limiter->availableIn('ip'));

        $limiter->clear('ip');
        self::assertSame(0, $limiter->attempts('ip'));
        self::assertFalse($limiter->tooManyAttempts('ip', 3));
    }

    public function testNewWindowReplacesAnExpiredWindow(): void
    {
        $cache = new Cache(new ArrayStore());
        $limiter = new RateLimiter($cache);

        $cache->put('rate:key:window', ['attempts' => 99, 'reset_at' => time() - 5], 60);

        self::assertSame(1, $limiter->hit('key', 60));
        self::assertGreaterThan(0, $limiter->availableIn('key'));
        self::assertSame(1, $limiter->attempts('key'));
    }

    public function testAttemptReportsWhetherTheHitIsAllowed(): void
    {
        $limiter = $this->limiter();

        $first = $limiter->attempt('ip', 2, 60);
        $second = $limiter->attempt('ip', 2, 60);
        $blocked = $limiter->attempt('ip', 2, 60);

        self::assertTrue($first['allowed']);
        self::assertSame(1, $first['attempts']);
        self::assertTrue($second['allowed']);
        self::assertSame(2, $second['attempts']);
        self::assertFalse($blocked['allowed']);
        self::assertSame(3, $blocked['attempts']);
        self::assertGreaterThan(0, $blocked['retryAfter']);
        self::assertTrue($limiter->tooManyAttempts('ip', 2));
    }

    public function testConcurrentRequestsCannotExceedTheLimit(): void
    {
        $root = dirname(__DIR__, 3);
        $autoload = $root . '/vendor/autoload.php';

        if (!is_file($autoload)) {
            self::markTestSkipped('vendor/autoload.php tidak tersedia.');
        }

        $directory = sys_get_temp_dir() . '/smilecore-rate-' . bin2hex(random_bytes(6));
        mkdir($directory, 0775, true);

        try {
            $script = $directory . '/worker.php';
            file_put_contents($script, <<<'PHP'
<?php

declare(strict_types=1);

require $argv[1];

$limiter = new SmileCore\Security\RateLimiter(
    new SmileCore\Cache\Cache(new SmileCore\Cache\FileStore($argv[2]), 'race'),
);
file_put_contents($argv[4], 'ready');

$deadline = microtime(true) + 10.0;

while (!is_file($argv[3])) {
    if (microtime(true) > $deadline) {
        fwrite(STDERR, "timeout\n");
        exit(2);
    }

    usleep(1000);
}

$result = $limiter->attempt('limited', 3, 60);
echo $result['allowed'] ? 'allowed' : 'blocked';
PHP);

            $go = $directory . '/go';
            $workers = 8;
            $processes = [];

            for ($i = 0; $i < $workers; $i++) {
                $ready = $directory . '/ready-' . $i;
                $pipes = [];
                $process = proc_open(
                    [PHP_BINARY, $script, $autoload, $directory, $go, $ready],
                    [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                    $pipes,
                );

                self::assertIsResource($process);
                $processes[] = [$process, $pipes, $ready];
            }

            $deadline = microtime(true) + 10.0;

            foreach ($processes as [, , $ready]) {
                while (!is_file($ready)) {
                    self::assertLessThan($deadline, microtime(true), 'Proses anak tidak siap tepat waktu.');
                    usleep(1000);
                }
            }

            touch($go);

            $allowed = 0;
            $blocked = 0;

            foreach ($processes as [$process, $pipes]) {
                $output = stream_get_contents($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exit = proc_close($process);

                self::assertSame(0, $exit, 'Proses anak gagal: ' . (string) $error);

                if ($output === 'allowed') {
                    $allowed++;
                } elseif ($output === 'blocked') {
                    $blocked++;
                } else {
                    self::fail('Keluaran proses anak tidak dikenal: ' . (string) $output);
                }
            }

            self::assertSame(3, $allowed, 'Hanya 3 request yang boleh lolos.');
            self::assertSame($workers - 3, $blocked);
        } finally {
            foreach (glob($directory . '/ready-*') ?: [] as $ready) {
                @unlink($ready);
            }
            @unlink($directory . '/go');
            TempProject::remove($directory);
        }
    }

    public function testThrottleMiddlewareReturns429WithRetryAfter(): void
    {
        $middleware = (new ThrottleRequests($this->limiter()))->withArgument('2,1');
        $handler = new CallableRequestHandler(static fn (): ResponseInterface => Response::text('ok'));

        $first = $middleware->process($this->request(), $handler);
        $second = $middleware->process($this->request(), $handler);
        $blocked = $middleware->process($this->request(), $handler);

        self::assertSame(200, $first->getStatusCode());
        self::assertSame('2', $first->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('1', $first->getHeaderLine('X-RateLimit-Remaining'));
        self::assertSame(200, $second->getStatusCode());
        self::assertSame('0', $second->getHeaderLine('X-RateLimit-Remaining'));

        self::assertSame(429, $blocked->getStatusCode());
        self::assertSame('ok', (string) $second->getBody());
        self::assertSame('0', $blocked->getHeaderLine('X-RateLimit-Remaining'));
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));
        self::assertStringContainsString('Terlalu banyak permintaan', (string) $blocked->getBody());
    }

    public function testThrottleApiResponseUsesTheStandardErrorEnvelope(): void
    {
        $middleware = (new ThrottleRequests($this->limiter()))->withArgument('1,1');
        $handler = new CallableRequestHandler(static fn (): ResponseInterface => Response::text('ok'));

        $middleware->process($this->request('/api/v1/things'), $handler);
        $blocked = $middleware->process($this->request('/api/v1/things'), $handler);

        self::assertSame(429, $blocked->getStatusCode());
        self::assertNotSame('', $blocked->getHeaderLine('Retry-After'));

        /** @var array{error: array{code: string, message: string}} $payload */
        $payload = json_decode((string) $blocked->getBody(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('too_many_requests', $payload['error']['code']);
        self::assertArrayNotHasKey('status', $payload['error']);
    }

    public function testThrottleKeyIsSeparatedByPathAndAddress(): void
    {
        $middleware = (new ThrottleRequests($this->limiter()))->withArgument('1,1');
        $handler = new CallableRequestHandler(static fn (): ResponseInterface => Response::text('ok'));

        $middleware->process($this->request('/one'), $handler);

        self::assertSame(429, $middleware->process($this->request('/one'), $handler)->getStatusCode());
        self::assertSame(200, $middleware->process($this->request('/two'), $handler)->getStatusCode());
        self::assertSame(200, $middleware->process($this->request('/one', '10.0.0.2'), $handler)->getStatusCode());
    }

    public function testThrottleUsesTheForwardedClientAddressBehindATrustedProxy(): void
    {
        $trust = new TrustProxies(['10.0.0.1']);
        $middleware = (new ThrottleRequests($this->limiter()))->withArgument('1,1');
        $handler = new CallableRequestHandler(static fn (): ResponseInterface => Response::text('ok'));
        $run = function (ServerRequest $request) use ($trust, $middleware, $handler): ResponseInterface {
            return $trust->process($request, new CallableRequestHandler(
                static fn (ServerRequestInterface $inner): ResponseInterface => $middleware->process($inner, $handler),
            ));
        };

        $visitorA = $this->request('/limited', '10.0.0.1', '203.0.113.9');
        $visitorB = $this->request('/limited', '10.0.0.1', '203.0.113.10');

        self::assertSame(200, $run($visitorA)->getStatusCode());
        self::assertSame(200, $run($visitorB)->getStatusCode(), 'Visitor lain tidak boleh terblokir.');
        self::assertSame(429, $run($visitorA)->getStatusCode(), 'Visitor yang sama harus dibatasi.');
        self::assertSame(200, $run($this->request('/limited', '10.0.0.1'))->getStatusCode(), 'Peer proxy sendiri punya kuota terpisah.');
    }

    public function testRejectsMalformedThrottleArgument(): void
    {
        $middleware = new ThrottleRequests($this->limiter());

        $this->expectException(InvalidArgumentException::class);

        $middleware->withArgument('abc');
    }

    private function limiter(): RateLimiter
    {
        return new RateLimiter(new Cache(new ArrayStore()));
    }

    private function request(string $path = '/limited', string $ip = '192.0.2.10', string $forwardedFor = ''): ServerRequest
    {
        $headers = $forwardedFor === '' ? [] : ['X-Forwarded-For' => $forwardedFor];

        return new ServerRequest('GET', $path, $headers, null, '1.1', ['REMOTE_ADDR' => $ip]);
    }
}
