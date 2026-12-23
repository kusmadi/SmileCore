<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use PHPUnit\Framework\TestCase;

/**
 * ResponseEmitter must not leak the PHP version through the SAPI default
 * `X-Powered-By` header.
 */
final class ResponseEmitterTest extends TestCase
{
    public function testEmitRemovesXPoweredByHeader(): void
    {
        $directory = sys_get_temp_dir() . '/smilecore-emitter-' . bin2hex(random_bytes(8));
        mkdir($directory, 0775, true);

        $router = $directory . '/router.php';
        $autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';

        file_put_contents($router, <<<PHP
            <?php

            declare(strict_types=1);

            require {$this->export($autoload)};

            use SmileCore\\Http\\Response;
            use SmileCore\\Http\\ResponseEmitter;

            (new ResponseEmitter())->emit(Response::text('ok'));
            PHP);

        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);

        if ($socket === false) {
            self::fail('Tidak dapat mencari port kosong: ' . $error);
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        if (!is_string($address)) {
            self::fail('Alamat loopback tidak valid.');
        }

        $command = [
            PHP_BINARY,
            '-d', 'expose_php=1',
            '-S', $address,
            $router,
        ];
        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $directory,
        );

        if (!is_resource($process)) {
            self::fail('Server PHP CLI gagal dijalankan.');
        }

        try {
            $ready = false;

            for ($attempt = 0; $attempt < 50; $attempt++) {
                $connection = @fsockopen('127.0.0.1', (int) substr((string) strrchr($address, ':'), 1), $socketError, $socketMessage, 0.2);

                if (is_resource($connection)) {
                    fclose($connection);
                    $ready = true;

                    break;
                }

                usleep(100_000);
            }

            self::assertTrue($ready, 'Server PHP CLI tidak siap.');

            $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
            $body = file_get_contents('http://' . $address . '/', false, $context);
            $headers = $http_response_header ?? [];

            self::assertSame('ok', $body);
            self::assertStringStartsWith('HTTP/1.1 200', $headers[0] ?? '');

            foreach ($headers as $header) {
                self::assertStringNotContainsStringIgnoringCase('X-Powered-By:', $header);
            }
        } finally {
            proc_terminate($process);

            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }

            proc_close($process);
            @unlink($router);
            @rmdir($directory);
        }
    }

    private function export(string $value): string
    {
        return var_export($value, true);
    }
}
