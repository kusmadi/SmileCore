<?php

declare(strict_types=1);

namespace SmileCore\Auth\Mail;

/**
 * Development transport: appends the verification link to a file outside the web root.
 *
 * The file contains a token that grants account confirmation, so it is created with 0600
 * permissions and must never be served.
 */
final class FileVerificationLinkSender implements VerificationLinkSender
{
    public function __construct(private readonly string $file)
    {
    }

    public function send(string $email, string $url): void
    {
        $directory = dirname($this->file);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $line = sprintf("[%s] %s %s\n", gmdate('c'), $email, $url);

        file_put_contents($this->file, $line, FILE_APPEND);

        @chmod($this->file, 0600);
    }
}
