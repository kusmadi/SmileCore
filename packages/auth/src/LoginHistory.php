<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use SmileCore\Database\Connection\Connection;

/**
 * Riwayat percobaan login per akun (berhasil dan gagal).
 *
 * Berbeda dengan `login_attempts` yang dipangkas sesuai jendela throttle, tabel ini
 * menyimpan riwayat lebih lama (`auth.login_history.retention_days`, default 90 hari)
 * untuk ditampilkan ke pemilik akun di `/account/login-history`.
 */
final class LoginHistory
{
    public const TABLE = 'login_histories';

    public function __construct(
        private readonly Connection $connection,
        private readonly int $retentionDays = 90,
    ) {
    }

    public function record(?int $userId, string $email, ?string $ip, ?string $userAgent, bool $success): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->connection->table(self::TABLE)->insert([
            'user_id' => $userId,
            'email' => mb_strtolower(trim($email)),
            'ip' => $this->clip($ip, 45),
            'user_agent' => $this->clip($userAgent, 255),
            'success' => $success ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (random_int(1, 20) === 1) {
            $this->prune();
        }
    }

    /**
     * @return list<array{id: int, email: string, ip: ?string, user_agent: ?string, success: bool, created_at: string}>
     */
    public function forUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $rows = $this->connection->table(self::TABLE)
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get();

        $history = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $history[] = [
                'id' => (int) ($row['id'] ?? 0),
                'email' => is_string($row['email'] ?? null) ? $row['email'] : '',
                'ip' => is_string($row['ip'] ?? null) ? $row['ip'] : null,
                'user_agent' => is_string($row['user_agent'] ?? null) ? $row['user_agent'] : null,
                'success' => (int) ($row['success'] ?? 0) === 1,
                'created_at' => is_string($row['created_at'] ?? null) ? $row['created_at'] : '',
            ];
        }

        return $history;
    }

    public function prune(): int
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - max(1, $this->retentionDays) * 86400);

        return $this->connection->table(self::TABLE)
            ->where('created_at', '<', $cutoff)
            ->delete();
    }

    private function clip(?string $value, int $length): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : mb_substr($value, 0, $length);
    }
}
