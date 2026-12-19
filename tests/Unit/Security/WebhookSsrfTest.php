<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\Notification\StreamWebhookSender;

final class WebhookSsrfTest extends TestCase
{
    #[DataProvider('blockedUrls')]
    public function testBlocksSsrfTargets(string $url): void
    {
        $sender = new StreamWebhookSender(1, false);

        $this->expectException(SmileException::class);

        $sender->post($url, '{}', []);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blockedUrls(): iterable
    {
        yield 'loopback v4' => ['http://127.0.0.1/hook'];
        yield 'loopback v6' => ['http://[::1]/hook'];
        yield 'mapped v6' => ['http://[::ffff:127.0.0.1]/hook'];
        yield 'private v4' => ['http://10.0.0.5/hook'];
        yield 'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'];
        yield 'unique local v6' => ['http://[fd00::1]/hook'];
        yield 'link local v6' => ['http://[fe80::1]/hook'];
        yield 'localhost' => ['http://localhost/hook'];
        yield 'dot localhost' => ['http://foo.localhost/hook'];
        yield 'decimal ip' => ['http://2130706433/hook'];
    }
}
