<?php

declare(strict_types=1);

namespace SmileCore\Auth\Mail;

use SmileCore\Notification\Mailer;
use SmileCore\Notification\MailMessage;

/**
 * Sends email verification links through the application mailer
 * (`notification.channels.mail`, usually PHP `mail()` on shared hosting).
 *
 * Uses the same configured transport as every other notification, so production only
 * needs `MAIL_TRANSPORT=mail` (and a valid `MAIL_FROM`) to deliver real email.
 */
final class MailerVerificationLinkSender implements VerificationLinkSender
{
    public function __construct(private readonly Mailer $mailer)
    {
    }

    public function send(string $email, string $url): void
    {
        $this->mailer->send($email, new MailMessage(
            'Verifikasi alamat email Anda',
            [
                'Terima kasih sudah mendaftar.',
                'Buka tautan berikut untuk memverifikasi alamat email Anda. Tautan berlaku untuk waktu terbatas.',
                'Abaikan email ini bila Anda tidak membuat akun.',
            ],
            'Verifikasi email',
            $url,
        ));
    }
}
