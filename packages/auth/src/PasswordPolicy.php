<?php

declare(strict_types=1);

namespace SmileCore\Auth;

/**
 * Local password policy (blueprint §9.3): minimum length plus a bundled common-password
 * list, so no paid API is needed. Returns human-readable Indonesian messages.
 */
final class PasswordPolicy
{
    /**
     * @var list<string>
     */
    private const COMMON = [
        '1234567890', 'password', 'password1', 'password123', 'qwertyuiop', 'qwerty123',
        'iloveyou', 'admin123', 'administrator', 'letmein123', 'welcome123', 'monkey123',
        'dragon123', 'sunshine', 'princess', 'football', 'baseball', 'abc123456',
        '123456789', '12345678', '12345678901', 'password!', 'p@ssw0rd', 'rahasia123',
        'indonesia', 'jakarta123', 'bandung123', 'smilecore', 'smile12345',
    ];

    public function __construct(private readonly int $minimumLength = 10)
    {
    }

    /**
     * @return list<string>
     */
    public function validate(string $password, ?string $email = null, ?string $name = null): array
    {
        $errors = [];

        if (mb_strlen($password) < $this->minimumLength) {
            $errors[] = sprintf('Password minimal %d karakter.', $this->minimumLength);
        }

        if (mb_strlen($password) > 4096) {
            $errors[] = 'Password maksimal 4096 karakter.';
        }

        if (in_array(mb_strtolower($password), self::COMMON, true)) {
            $errors[] = 'Password terlalu umum. Pilih password lain.';
        }

        $email = $email === null ? '' : mb_strtolower($email);
        $candidate = str_contains($email, '@') ? strstr($email, '@', true) : $email;
        $localPart = is_string($candidate) ? $candidate : '';

        if ($localPart !== '' && mb_strlen($localPart) >= 4 && str_contains(mb_strtolower($password), $localPart)) {
            $errors[] = 'Password tidak boleh memuat bagian alamat email.';
        }

        if ($name !== null && mb_strlen(trim($name)) >= 4 && str_contains(mb_strtolower($password), mb_strtolower(trim($name)))) {
            $errors[] = 'Password tidak boleh memuat nama Anda.';
        }

        return $errors;
    }
}
