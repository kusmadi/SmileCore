<?php

declare(strict_types=1);

namespace SmileCore\Auth\Exception;

use SmileCore\Exception\SmileException;

final class TooManyAttemptsException extends SmileException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Terlalu banyak percobaan login. Coba lagi nanti.');
    }
}
