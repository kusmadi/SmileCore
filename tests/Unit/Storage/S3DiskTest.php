<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Storage\Exception\InvalidPathException;
use SmileCore\Storage\S3Disk;
use SmileCore\Storage\StorageManager;

final class S3DiskTest extends TestCase
{
    public function testPutReadExistsDeleteAndSizeUseSignedRequests(): void
    {
        $objects = [];
        $requests = [];
        $transport = static function (string $method, string $url, array $headers, string $body) use (&$objects, &$requests): array {
            $requests[] = [$method, $url, $headers];
            $key = (string) parse_url($url, PHP_URL_PATH);

            if ($method === 'PUT') {
                $objects[$key] = $body;

                return ['status' => 200];
            }

            if ($method === 'DELETE') {
                unset($objects[$key]);

                return ['status' => 204];
            }

            if (!isset($objects[$key])) {
                return ['status' => 404];
            }

            if ($method === 'HEAD') {
                return ['status' => 200, 'headers' => ['Content-Length' => (string) strlen($objects[$key])]];
            }

            return ['status' => 200, 'body' => $objects[$key]];
        };
        $disk = new S3Disk([
            'bucket' => 'my-bucket',
            'region' => 'ap-southeast-1',
            'key' => 'AKIAEXAMPLE',
            'secret' => 'secret-example',
            'endpoint' => 'https://s3.example.test',
            'url' => 'https://cdn.example.test',
        ], 's3', 'https://cdn.example.test', $transport);

        self::assertSame('uploads/a.txt', $disk->put('uploads/a.txt', 'hello'));
        self::assertTrue($disk->exists('uploads/a.txt'));
        self::assertSame('hello', $disk->read('uploads/a.txt'));
        self::assertSame(5, $disk->size('uploads/a.txt'));
        self::assertSame('https://cdn.example.test/uploads/a.txt', $disk->url('uploads/a.txt'));
        self::assertTrue($disk->delete('uploads/a.txt'));
        self::assertNull($disk->read('uploads/a.txt'));

        self::assertSame('PUT', $requests[0][0]);
        self::assertStringContainsString('/my-bucket/uploads/a.txt', $requests[0][1]);
        self::assertStringStartsWith('AWS4-HMAC-SHA256 Credential=AKIAEXAMPLE/', $requests[0][2]['authorization']);
        self::assertSame(hash('sha256', 'hello'), $requests[0][2]['x-amz-content-sha256']);
    }

    public function testRejectsTraversalAndMissingCredentials(): void
    {
        $disk = new S3Disk([
            'bucket' => 'b',
            'region' => 'us-east-1',
            'key' => 'k',
            'secret' => 's',
            'endpoint' => 'https://s3.example.test',
        ], 's3', null, static fn (): array => ['status' => 200]);

        $this->expectException(InvalidPathException::class);

        $disk->put('../secret', 'x');
    }

    public function testManagerRejectsS3WithoutCredentials(): void
    {
        $manager = new StorageManager([
            'default' => 'private',
            'disks' => [
                'private' => ['driver' => 'local', 'root' => 'storage/app/private'],
                's3' => ['driver' => 's3', 'bucket' => 'bucket'],
            ],
        ], sys_get_temp_dir());

        $this->expectException(ConfigurationException::class);

        $manager->disk('s3');
    }
}
