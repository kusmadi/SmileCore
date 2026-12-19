<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use DateTimeImmutable;
use DateTimeZone;
use SmileCore\Database\Connection\Connection;

/**
 * Password reset tokens (blueprint §9.2–§9.3): 32 random bytes, stored as SHA-256,
 * single use, expire after 60 minutes by default. A request for an unknown email returns
 * null and the controller still answers with the same generic message.
 */
final class PasswordBroker
{
    /**
     * @param class-string<User> $userModel
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly PasswordHasher $hasher,
        private readonly string $userModel,
        private readonly int $expiresMinutes = 60,
    ) {
    }

    public function create(string $email): ?string
    {
        $email = mb_strtolower(trim($email));

        $model = $this->userModel;
        /** @var User|null $user */
        $user = $model::query()->where('email', $email)->first();

        if (!$user instanceof User) {
            return null;
        }

        $token = bin2hex(random_bytes(32));

        $this->connection->table('password_reset_tokens')
            ->where('email', $email)
            ->delete();

        $this->connection->table('password_reset_tokens')->insert([
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $this->expiresMinutes * 60),
            'used_at' => null,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return $token;
    }

    /**
     * Consumes a token and changes the password. Returns false for unknown, expired, or
     * already-used tokens — the caller must not distinguish those cases to the client.
     */
    public function consume(string $email, string $token, string $newPassword): bool
    {
        $email = mb_strtolower(trim($email));

        if ($token === '' || strlen($token) < 32) {
            return false;
        }

        $row = $this->connection->table('password_reset_tokens')
            ->where('email', $email)
            ->orderBy('id', 'desc')
            ->first();

        if ($row === null) {
            return false;
        }

        $expected = (string) ($row['token_hash'] ?? '');
        // expires_at ditulis dengan gmdate() (UTC), jadi harus dibaca sebagai UTC juga.
        // strtotime() akan menafsirkannya sebagai waktu lokal dan membuat token langsung
        // kedaluwarsa di zona waktu dengan offset positif.
        $expiresAt = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            (string) ($row['expires_at'] ?? ''),
            new DateTimeZone('UTC'),
        );

        if (
            ($row['used_at'] ?? null) !== null
            || $expiresAt === false
            || $expiresAt->getTimestamp() < time()
            || !hash_equals($expected, hash('sha256', $token))
        ) {
            return false;
        }

        $model = $this->userModel;
        /** @var User|null $user */
        $user = $model::query()->where('email', $email)->first();

        if (!$user instanceof User) {
            return false;
        }

        // Klaim token secara atomik sebelum mengubah password. Dua request bersamaan
        // dengan token yang sama hanya bisa lolos satu kali; yang kalah melihat
        // used_at sudah terisi dan ditolak.
        $now = gmdate('Y-m-d H:i:s');
        $claimed = $this->connection->table('password_reset_tokens')
            ->where('id', (int) ($row['id'] ?? 0))
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->update([
                'used_at' => $now,
                'updated_at' => $now,
            ]);

        if ($claimed !== 1) {
            return false;
        }

        $user->setAttribute('password', $this->hasher->hash($newPassword));
        $user->save();

        return true;
    }
}
