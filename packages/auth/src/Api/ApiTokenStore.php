<?php

declare(strict_types=1);

namespace SmileCore\Auth\Api;

use DateTimeImmutable;
use DateTimeZone;
use SmileCore\Database\Connection\Connection;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Exception\SmileException;

/**
 * Opaque API tokens for cookie-less clients (blueprint §40 authentication).
 *
 * Only the SHA-256 hash is stored, so a database leak does not expose usable tokens. The
 * plaintext is returned once by `issue()` and can never be recovered afterwards.
 */
final class ApiTokenStore
{
    public const PREFIX = 'smile_';

    private readonly string $table;

    /**
     * $touchIntervalSeconds is the minimum seconds between `last_used_at` writes for the
     * same token; `0` writes on every lookup.
     */
    public function __construct(
        private readonly Connection $connection,
        string $table = 'api_tokens',
        private readonly int $touchIntervalSeconds = 60,
    ) {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table) !== 1) {
            throw new ConfigurationException(sprintf('auth.tokens.table tidak valid: "%s".', $table));
        }

        $this->table = $table;
    }

    /**
     * @param list<string> $abilities `['*']` grants every ability; otherwise pass names like
     *                                `students.read`
     *
     * @throws SmileException when the name or abilities are unusable
     */
    public function issue(
        int $userId,
        string $name = 'api',
        array $abilities = ['*'],
        ?int $expiresInDays = null,
    ): IssuedApiToken {
        if ($userId < 1) {
            throw new SmileException('Token API harus dimiliki pengguna.');
        }

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 120) {
            throw new SmileException('Nama token harus 1–120 karakter.');
        }

        $abilities = $this->normalizeAbilities($abilities);
        $expiresAt = $expiresInDays === null
            ? null
            : $this->timestamp(max(1, $expiresInDays) * 86400);
        $now = $this->now();
        $plainText = self::PREFIX . bin2hex(random_bytes(32));

        $id = $this->guard(fn (): int => $this->connection->table($this->table)->insertGetId([
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => hash('sha256', $plainText),
            'abilities' => json_encode($abilities, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'last_used_at' => null,
            'expires_at' => $expiresAt,
            'created_at' => $now,
            'updated_at' => $now,
        ]));

        return new IssuedApiToken(
            $plainText,
            new ApiToken($id, $userId, $name, $abilities, $expiresAt),
        );
    }

    /**
     * Resolves a plaintext token. Unknown, malformed, or expired tokens return null.
     *
     * A successful lookup records `last_used_at`, but at most once per touch interval so
     * every API call does not pay for a write.
     */
    public function find(string $plainText): ?ApiToken
    {
        $length = strlen($plainText);

        if (!str_starts_with($plainText, self::PREFIX) || $length < 20 || $length > 120) {
            return null;
        }

        $row = $this->guard(fn (): ?array => $this->connection->table($this->table)
            ->where('token_hash', hash('sha256', $plainText))
            ->first());

        if ($row === null) {
            return null;
        }

        $token = $this->hydrate($row);

        if ($token->isExpired()) {
            return null;
        }

        if ($this->shouldTouch($token)) {
            $this->guard(fn (): int => $this->connection->table($this->table)
                ->where('id', $token->id)
                ->update(['last_used_at' => $this->now()]));
        }

        return $token;
    }

    /**
     * Tokens owned by one user, newest first. Hashes never leave this class.
     *
     * @return list<ApiToken>
     */
    public function forUser(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }

        $rows = $this->guard(fn (): array => $this->connection->table($this->table)
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->get());

        $tokens = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $tokens[] = $this->hydrate($row);
            }
        }

        return $tokens;
    }

    /**
     * Deletes a token. Passing `$userId` scopes the deletion to its owner.
     */
    public function revoke(int $id, ?int $userId = null): bool
    {
        if ($id < 1) {
            return false;
        }

        $query = $this->connection->table($this->table)->where('id', $id);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $this->guard(fn (): int => $query->delete()) > 0;
    }

    private function shouldTouch(ApiToken $token): bool
    {
        if ($this->touchIntervalSeconds <= 0 || $token->lastUsedAt === null) {
            return true;
        }

        $lastUsed = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $token->lastUsedAt,
            new DateTimeZone('UTC'),
        );

        if ($lastUsed === false) {
            return true;
        }

        return $lastUsed->getTimestamp() <= time() - $this->touchIntervalSeconds;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ApiToken
    {
        $decoded = json_decode((string) $row['abilities'], true);
        $abilities = [];

        if (is_array($decoded)) {
            foreach ($decoded as $ability) {
                if (is_string($ability) && $ability !== '') {
                    $abilities[] = $ability;
                }
            }
        }

        // Gagal tertutup: ability kosong atau rusak tidak boleh menjadi wildcard `*`.
        // Token dengan ability kosong tidak dapat memakai route ber-ability.
        return new ApiToken(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['name'],
            $abilities,
            $row['expires_at'] === null ? null : (string) $row['expires_at'],
            $row['last_used_at'] === null ? null : (string) $row['last_used_at'],
        );
    }

    /**
     * @param array<mixed> $abilities
     *
     * @return list<string>
     */
    private function normalizeAbilities(array $abilities): array
    {
        $normalized = [];

        foreach ($abilities as $ability) {
            if (!is_string($ability)) {
                throw new SmileException('Ability token harus berupa string.');
            }

            $ability = trim($ability);

            if ($ability === '' || mb_strlen($ability) > 120) {
                throw new SmileException('Ability token harus 1–120 karakter.');
            }

            $normalized[$ability] = true;
        }

        if ($normalized === []) {
            throw new SmileException('Token API membutuhkan minimal satu ability.');
        }

        return array_keys($normalized);
    }

    private function now(): string
    {
        return $this->timestamp(0);
    }

    private function timestamp(int $offsetSeconds): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->modify(sprintf('%+d seconds', $offsetSeconds))
            ->format('Y-m-d H:i:s');
    }

    /**
     * Turns the MySQL "table missing" error into the command that fixes it.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    private function guard(callable $operation): mixed
    {
        try {
            return $operation();
        } catch (SmileException $exception) {
            $message = strtolower($exception->getMessage());

            if (str_contains($message, '1146') || str_contains($message, "doesn't exist")) {
                throw new SmileException(sprintf(
                    'Tabel `%s` belum tersedia. Jalankan: php smile migrate',
                    $this->table,
                ), 0, $exception);
            }

            throw $exception;
        }
    }
}
