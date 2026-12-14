<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Kesalahan validasi input. Ditangani controller: form ditampilkan ulang dengan 422.
 */
final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors field => pesan
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Validasi gagal.');
    }
}
