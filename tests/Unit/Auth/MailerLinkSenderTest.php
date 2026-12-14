<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use SmileCore\Auth\Mail\MailerResetLinkSender;
use SmileCore\Auth\Mail\MailerVerificationLinkSender;
use SmileCore\Notification\ArrayMailer;

/**
 * The two link senders must hand a complete message to the application mailer: recipient,
 * subject, and the link both as action URL and in the plain-text body.
 */
final class MailerLinkSenderTest extends TestCase
{
    public function testResetLinkGoesThroughTheMailer(): void
    {
        $mailer = new ArrayMailer();
        $url = 'https://sekolah.test/reset-password/abc123?email=budi%40example.test';

        (new MailerResetLinkSender($mailer))->send('budi@example.test', $url);

        $messages = $mailer->messages();
        self::assertCount(1, $messages);
        self::assertSame('budi@example.test', $messages[0]['to']);
        self::assertSame('Atur ulang password akun Anda', $messages[0]['message']->subject);
        self::assertSame($url, $messages[0]['message']->actionUrl);
        self::assertSame('Atur ulang password', $messages[0]['message']->actionText);
        self::assertStringContainsString($url, $messages[0]['message']->body());
    }

    public function testVerificationLinkGoesThroughTheMailer(): void
    {
        $mailer = new ArrayMailer();
        $url = 'https://sekolah.test/email/verify/abc.def';

        (new MailerVerificationLinkSender($mailer))->send('siti@example.test', $url);

        $messages = $mailer->messages();
        self::assertCount(1, $messages);
        self::assertSame('siti@example.test', $messages[0]['to']);
        self::assertSame('Verifikasi alamat email Anda', $messages[0]['message']->subject);
        self::assertSame($url, $messages[0]['message']->actionUrl);
        self::assertStringContainsString($url, $messages[0]['message']->body());
    }
}
