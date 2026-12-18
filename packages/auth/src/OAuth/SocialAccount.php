<?php

declare(strict_types=1);

namespace SmileCore\Auth\OAuth;

use SmileCore\Database\Connection\Connection;

/**
 * Tautan akun OAuth (provider + id pengguna provider) ke baris `users`.
 */
final class SocialAccount
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $table = 'social_accounts',
    ) {
    }

    public function findUserId(string $provider, string $providerUid): ?int
    {
        $value = $this->connection->table($this->table)
            ->where('provider_uid', $provider . ':' . $providerUid)
            ->value('user_id');

        return $value === null ? null : (int) $value;
    }

    public function link(int $userId, string $provider, string $providerUid, ?string $email, ?string $name): void
    {
        $uid = $provider . ':' . $providerUid;

        if ($this->connection->table($this->table)->where('provider_uid', $uid)->exists()) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');

        $this->connection->table($this->table)->insert([
            'user_id' => $userId,
            'provider' => $provider,
            'provider_uid' => $uid,
            'provider_user_id' => $providerUid,
            'email' => $email,
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
