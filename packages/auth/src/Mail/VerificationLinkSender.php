<?php

declare(strict_types=1);

namespace SmileCore\Auth\Mail;

/**
 * Transport for verification links. Replace the default file transport with a real mailer
 * in production, exactly like `ResetLinkSender`.
 */
interface VerificationLinkSender
{
    public function send(string $email, string $url): void;
}
