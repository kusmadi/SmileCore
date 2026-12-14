<?php

declare(strict_types=1);

namespace SmileCore\Auth\Mail;

/**
 * Transport boundary for password reset links. Applications replace the default file
 * sender with their real mail transport when one is configured.
 */
interface ResetLinkSender
{
    public function send(string $email, string $url): void;
}
