<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use SmileCore\Database\Connection\Connection;
use SmileCore\Session\Session;

/**
 * One row per authenticated login, so a single device can be signed out.
 *
 * The row stores only the SHA-256 of the session id, never the id itself: a database leak
 * cannot be replayed as a session cookie. `Auth` checks the row on every request and
 * rejects a session whose row is gone, which is what makes `revoke()` and
 * `revokeOthers()` take effect on the next request.
 *
 * That check costs one SELECT by the unique `session_hash` on each request of a signed-in
 * user, and no query for guests. It buys instant revocation without a database session
 * driver; see docs/auth.md "Perangkat dan sesi".
 */
final class AuthSessions
{
    public const TABLE = 'auth_sessions';

    public function __construct(
        private readonly Connection $connection,
        private readonly int $retentionDays = 30,
    ) {
    }

    /**
     * Records a new login. Call after the session id has been regenerated.
     */
    public function register(Session $session, int $userId, ?string $ip = null, ?string $userAgent = null): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->connection->table(self::TABLE)->insert([
            'session_hash' => $this->hash($session->id()),
            'user_id' => $userId,
            'ip' => $this->clip($ip, 45),
            'user_agent' => $this->clip($userAgent, 255),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Housekeeping stays off the hot path: roughly one login in twenty prunes old rows.
        if (random_int(1, 20) === 1) {
            $this->prune();
        }
    }

    public function active(Session $session): bool
    {
        return $this->connection->table(self::TABLE)
            ->where('session_hash', $this->hash($session->id()))
            ->exists();
    }

    public function revoke(Session $session): void
    {
        $this->connection->table(self::TABLE)
            ->where('session_hash', $this->hash($session->id()))
            ->delete();
    }

    /**
     * Moves the row when a session id is regenerated (password change), so the current
     * device stays signed in but the old id is no longer accepted.
     */
    public function rotate(string $oldSessionId, string $newSessionId): void
    {
        $this->connection->table(self::TABLE)
            ->where('session_hash', $this->hash($oldSessionId))
            ->update([
                'session_hash' => $this->hash($newSessionId),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
    }

    /**
     * Revokes every other session of the user; the current one keeps working.
     */
    public function revokeOthers(Session $session, int $userId): int
    {
        return $this->connection->table(self::TABLE)
            ->where('user_id', $userId)
            ->where('session_hash', '!=', $this->hash($session->id()))
            ->delete();
    }

    /**
     * Active sessions of one user, newest first, with the current one marked.
     *
     * @return list<array{id: int, ip: ?string, user_agent: ?string, created_at: string, current: bool}>
     */
    public function allForUser(int $userId, Session $session): array
    {
        $current = $this->hash($session->id());
        $rows = $this->connection->table(self::TABLE)
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        $sessions = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $sessions[] = [
                'id' => (int) ($row['id'] ?? 0),
                'ip' => is_string($row['ip'] ?? null) ? $row['ip'] : null,
                'user_agent' => is_string($row['user_agent'] ?? null) ? $row['user_agent'] : null,
                'created_at' => is_string($row['created_at'] ?? null) ? $row['created_at'] : '',
                'current' => hash_equals($current, (string) ($row['session_hash'] ?? '')),
            ];
        }

        // The device that is reading the page comes first; the sort is stable, so the
        // newest-first order from the query stays for the remaining devices.
        usort($sessions, static fn (array $a, array $b): int => (int) $b['current'] <=> (int) $a['current']);

        return $sessions;
    }

    /**
     * Revokes one row by id, limited to the owner so an id from another account does
     * nothing.
     */
    public function revokeById(int $id, int $userId): bool
    {
        return $this->connection->table(self::TABLE)
            ->where('id', $id)
            ->where('user_id', $userId)
            ->delete() > 0;
    }

    public function prune(): int
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - max(1, $this->retentionDays) * 86400);

        return $this->connection->table(self::TABLE)
            ->where('created_at', '<', $cutoff)
            ->delete();
    }

    private function hash(string $sessionId): string
    {
        return hash('sha256', $sessionId);
    }

    private function clip(?string $value, int $length): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : mb_substr($value, 0, $length);
    }
}
