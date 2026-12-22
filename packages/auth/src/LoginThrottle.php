<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use DateTimeImmutable;
use DateTimeZone;
use SmileCore\Auth\Exception\TooManyAttemptsException;
use SmileCore\Database\Connection\Connection;
use SmileCore\Database\Query\QueryBuilder;
use Throwable;

/**
 * Login throttling per (email + IP) and per account (blueprint §9.3, §13.1 no. 5).
 *
 * Failures are counted inside a rolling window; a blocked attempt never reaches password
 * verification, so timing does not reveal whether the account exists. The per-account
 * window stops an attacker who rotates IP addresses; it also means an attacker can lock a
 * known account for the window, which is an accepted trade-off for a short window.
 */
final class LoginThrottle
{
    /**
     * $pruneEvery controls housekeeping cadence: 1 prunes on every recorded attempt
     * (deterministic, used by tests), 0 disables it, and N > 1 prunes roughly one in N
     * attempts. Pruning never changes the current allow/block decision.
     *
     * $accountMaxAttempts counts failures per email across all IP addresses; 0 disables
     * that second window.
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly int $maxAttempts = 5,
        private readonly int $decaySeconds = 900,
        private readonly int $pruneEvery = 50,
        private readonly int $accountMaxAttempts = 20,
    ) {
    }

    public function ensureNotBlocked(string $email, string $ip): void
    {
        $seconds = $this->retryAfter($email, $ip);

        if ($seconds > 0) {
            throw new TooManyAttemptsException($seconds);
        }
    }

    /**
     * Seconds until another attempt is allowed; 0 means allowed now.
     */
    public function retryAfter(string $email, string $ip): int
    {
        return max(
            $this->retryAfterFor($email, $ip, $this->maxAttempts),
            $this->retryAfterFor($email, null, $this->accountMaxAttempts),
        );
    }

    /**
     * Seconds until the window allows another attempt; null IP means "all addresses".
     */
    private function retryAfterFor(string $email, ?string $ip, int $maxAttempts): int
    {
        if ($maxAttempts < 1) {
            return 0;
        }

        $since = gmdate('Y-m-d H:i:s', time() - $this->decaySeconds);

        if ($this->window($email, $ip, $since)->count() < $maxAttempts) {
            return 0;
        }

        $oldest = $this->window($email, $ip, $since)->orderBy('created_at', 'asc')->first();

        if ($oldest === null) {
            return $this->decaySeconds;
        }

        // created_at ditulis dengan gmdate() (UTC); parse sebagai UTC agar jendela
        // blokir tidak bergeser mengikuti zona waktu PHP (Asia/Jakarta, dll.).
        $createdAt = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            (string) ($oldest['created_at'] ?? ''),
            new DateTimeZone('UTC'),
        );
        $createdTimestamp = $createdAt === false ? time() : $createdAt->getTimestamp();

        return max(1, $this->decaySeconds - (time() - $createdTimestamp));
    }

    private function window(string $email, ?string $ip, string $since): QueryBuilder
    {
        $query = $this->connection->table('login_attempts')
            ->where('email', $this->normalize($email))
            ->where('success', 0)
            ->where('created_at', '>=', $since);

        if ($ip !== null) {
            $query = $query->where('ip', $ip);
        }

        return $query;
    }

    public function record(string $email, string $ip, bool $success): void
    {
        $now = gmdate('Y-m-d H:i:s');

        if ($success) {
            // A successful login clears earlier failures so the user starts from zero in both
            // windows. It cannot unlock a blocked account: the block is checked first.
            $this->connection->table('login_attempts')
                ->where('email', $this->normalize($email))
                ->where('success', 0)
                ->delete();
        }

        $this->connection->table('login_attempts')->insert([
            'email' => $this->normalize($email),
            'ip' => $ip,
            'success' => $success ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Every login (successful or not) adds a row, so an internet-facing site would grow
        // this table forever. Rows outside the throttle window are useless, so prune them
        // on the configured cadence to keep the table and the counting query small.
        if ($this->shouldPrune()) {
            $this->prune();
        }
    }

    private function shouldPrune(): bool
    {
        if ($this->pruneEvery <= 0) {
            return false;
        }

        if ($this->pruneEvery === 1) {
            return true;
        }

        return random_int(1, $this->pruneEvery) === 1;
    }

    /**
     * Deletes attempts that have left the rolling window. Only rows older than the window
     * are removed, so a prune never changes the current block/allow decision.
     */
    private function prune(): void
    {
        try {
            $this->connection->table('login_attempts')
                ->where('created_at', '<', gmdate('Y-m-d H:i:s', time() - $this->decaySeconds))
                ->delete();
        } catch (Throwable) {
            // A missing table, a read-only replica, or a lock timeout must never break
            // login handling: the older rows are merely housekeeping debt.
        }
    }

    private function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
