<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use SmileCore\Auth\TwoFactor;

/**
 * RFC 6238 Appendix B vectors (SHA-1, secret "12345678901234567890", 8 digits).
 * The package uses 6 digits, so the expected value is the last six digits.
 */
final class TwoFactorTotpTest extends TestCase
{
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function testCodesMatchTheRfc6238Vectors(): void
    {
        self::assertSame('287082', TwoFactor::code(self::SECRET, 59));
        self::assertSame('081804', TwoFactor::code(self::SECRET, 1111111109));
        self::assertSame('050471', TwoFactor::code(self::SECRET, 1111111111));
        self::assertSame('005924', TwoFactor::code(self::SECRET, 1234567890));
        self::assertSame('279037', TwoFactor::code(self::SECRET, 2000000000));
    }

    public function testBase32RoundTrip(): void
    {
        $binary = '12345678901234567890';

        self::assertSame(self::SECRET, TwoFactor::base32Encode($binary));
        self::assertSame($binary, TwoFactor::base32Decode(self::SECRET));
        self::assertSame($binary, TwoFactor::base32Decode(strtolower('gezd gnbv-gy3t qojq gezd gnbv gy3t qojq')));
    }

    public function testRecoveryCodesAreNormalized(): void
    {
        self::assertSame('ABCDE12345', TwoFactor::normalizeRecoveryCode('abcde-12345'));
        self::assertSame('', TwoFactor::normalizeRecoveryCode('------'));
    }
}
