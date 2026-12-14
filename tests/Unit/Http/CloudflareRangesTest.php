<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\Http\CloudflareRanges;

/**
 * Daftar Cloudflare harus datang utuh dari sumber resmi. Satu baris yang bukan blok CIDR
 * valid menghentikan pembaruan, agar tidak ada alamat asing yang ikut dipercaya.
 */
final class CloudflareRangesTest extends TestCase
{
    public function testFetchReadsBothOfficialFamiliesInOrder(): void
    {
        $ranges = CloudflareRanges::fetch(static fn (string $url): string => str_contains($url, 'v6')
            ? "2606:4700::/32\n2400:cb00::/32\n"
            : "173.245.48.0/20\n103.21.244.0/22\n");

        self::assertSame(
            ['173.245.48.0/20', '103.21.244.0/22', '2606:4700::/32', '2400:cb00::/32'],
            $ranges,
        );
    }

    public function testFetchStopsWhenOneFamilyIsMissing(): void
    {
        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('tidak memuat IPv4 dan IPv6 sekaligus');

        CloudflareRanges::fetch(static fn (): string => "173.245.48.0/20\n");
    }

    public function testFetchReportsADownloadFailure(): void
    {
        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('tidak dapat dibaca');

        CloudflareRanges::fetch(static function (string $url): string {
            throw new SmileException('Daftar tidak dapat dibaca.');
        });
    }

    public function testParseRejectsALineThatIsNotACidrBlock(): void
    {
        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('bukan blok CIDR');

        CloudflareRanges::parse("173.245.48.0/20\nbukan-cidr\n");
    }

    public function testParseRejectsHostBitsInsideTheRange(): void
    {
        $this->expectException(SmileException::class);

        CloudflareRanges::parse("173.245.48.7/20\n");
    }

    public function testParseRejectsAPrefixOutsideTheFamily(): void
    {
        $this->expectException(SmileException::class);

        CloudflareRanges::parse("173.245.48.0/33\n");
    }

    public function testParseRejectsAnEmptyList(): void
    {
        $this->expectException(SmileException::class);
        $this->expectExceptionMessage('Daftar rentang kosong');

        CloudflareRanges::parse("# hanya komentar\n\n");
    }

    public function testParseIgnoresCommentsBlankLinesAndDuplicates(): void
    {
        $ranges = CloudflareRanges::parse("# catatan\n173.245.48.0/20\n\n173.245.48.0/20\n2606:4700::/32\n");

        self::assertSame(['173.245.48.0/20', '2606:4700::/32'], $ranges);
    }

    public function testWriteReplacesTheWholeFile(): void
    {
        $directory = sys_get_temp_dir() . '/smilecore-cloudflare-' . bin2hex(random_bytes(6));
        $path = $directory . '/cloudflare-proxies.txt';

        try {
            CloudflareRanges::write($path, ['173.245.48.0/20', '2606:4700::/32'], '2026-01-01T00:00:00+00:00');

            $first = (string) file_get_contents($path);

            self::assertStringContainsString('# Diperbarui: 2026-01-01T00:00:00+00:00', $first);
            self::assertStringContainsString('173.245.48.0/20', $first);
            self::assertStringContainsString('2606:4700::/32', $first);
            self::assertSame(0644, fileperms($path) & 0777);

            CloudflareRanges::write($path, ['162.158.0.0/15'], '2026-01-02T00:00:00+00:00');

            $second = (string) file_get_contents($path);

            self::assertStringContainsString('162.158.0.0/15', $second);
            self::assertStringNotContainsString('173.245.48.0/20', $second);
            self::assertStringNotContainsString('2606:4700::/32', $second);
            self::assertSame(['162.158.0.0/15'], CloudflareRanges::parse($second));
        } finally {
            @unlink($path);
            @rmdir($directory);
        }
    }
}
