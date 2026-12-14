<?php

declare(strict_types=1);

namespace SmileCore\Auth\Mail;

use SmileCore\Notification\Mailer;
use SmileCore\Notification\MailMessage;

/**
 * Sends password reset links through the application mailer
 * (`notification.channels.mail`, usually PHP `mail()` on shared hosting).
 *
 * The link is the only secret in the message; the mailer handles the From address,
 * headers, and the real transport. Replace the `ResetLinkSender` binding for a different
 * template or vendor.
 */
final class MailerResetLinkSender implements ResetLinkSender
{
    public function __construct(private readonly Mailer $mailer)
    {
    }

    public function send(string $email, string $url): void
    {
        $this->mailer->send($email, new MailMessage(
            'Atur ulang password akun Anda',
            [
                'Kami menerima permintaan untuk mengatur ulang password akun Anda.',
                'Buka tautan berikut untuk membuat password baru. Tautan hanya bisa dipakai sekali dan berlaku untuk waktu terbatas.',
                'Abaikan email ini bila Anda tidak meminta reset password.',
            ],
            'Atur ulang password',
            $url,
        ));
    }
}
