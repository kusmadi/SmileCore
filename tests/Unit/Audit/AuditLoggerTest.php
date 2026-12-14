<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Audit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SmileCore\Audit\AuditLogger;
use SmileCore\Audit\FileAuditStore;
use SmileCore\Tests\Support\TempProject;

final class AuditLoggerTest extends TestCase
{
    private string $base = '';

    protected function setUp(): void
    {
        $this->base = TempProject::create();
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testWritesActorActionResourceResultAndRedactedMetadata(): void
    {
        $path = $this->base . '/storage/logs/audit.log';
        $logger = new AuditLogger(new FileAuditStore($path));

        $logger->record(
            'user.login',
            'user:7',
            [
                'email' => 'budi@example.test',
                'password' => 'CorrectHorse1',
                'nested' => ['api_token' => 'secret-value', 'note' => str_repeat('a', 600)],
                'authorization' => 'Bearer abc',
                'object' => new \stdClass(),
            ],
            'success',
            'user:7',
            '192.0.2.5',
        );

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        self::assertIsArray($lines);
        self::assertCount(1, $lines);

        /** @var array<string, mixed> $entry */
        $entry = json_decode($lines[0], true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('user.login', $entry['action']);
        self::assertSame('user:7', $entry['actor']);
        self::assertSame('user:7', $entry['resource']);
        self::assertSame('success', $entry['result']);
        self::assertSame('192.0.2.5', $entry['ip']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', (string) $entry['created_at']);

        /** @var array<string, mixed> $metadata */
        $metadata = $entry['metadata'];
        self::assertSame('budi@example.test', $metadata['email']);
        self::assertSame('[redacted]', $metadata['password']);
        self::assertSame('[redacted]', $metadata['authorization']);
        self::assertSame('[stdClass]', $metadata['object']);

        /** @var array<string, mixed> $nested */
        $nested = $metadata['nested'];
        self::assertSame('[redacted]', $nested['api_token']);
        self::assertSame(500, mb_strlen((string) $nested['note']));

        self::assertStringNotContainsString('CorrectHorse1', (string) $lines[0]);
        self::assertStringNotContainsString('Bearer abc', (string) $lines[0]);

        self::assertSame(0600, fileperms($path) & 0777);
    }

    public function testRejectsUnsafeActionNames(): void
    {
        $logger = new AuditLogger(new FileAuditStore($this->base . '/storage/logs/audit.log'));

        $this->expectException(InvalidArgumentException::class);

        $logger->record('login with spaces');
    }

    public function testUnknownResultFallsBackToFailure(): void
    {
        $path = $this->base . '/storage/logs/audit.log';
        (new AuditLogger(new FileAuditStore($path)))->record('user.delete', null, [], 'nonsense');

        /** @var array<string, mixed> $entry */
        $entry = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('failure', $entry['result']);
    }
}
