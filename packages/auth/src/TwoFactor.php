<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use DateTimeImmutable;
use DateTimeZone;
use SmileCore\Database\Connection\Connection;
use SmileCore\Database\Query\QueryBuilder;
use SmileCore\Exception\SmileException;
use SmileCore\Session\Session;

/**
 * TOTP two-factor authentication (RFC 6238) with single-use recovery codes.
 *
 * The shared secret is generated here (no external dependency), stored encrypted with
 * AES-256-GCM derived from `APP_KEY`, and never sent back to the browser after enrollment
 * confirmation. Codes are 6 digits, 30 seconds, and accepted inside a small clock window.
 *
 * A matched time step is recorded in `last_used_step`; the same code can never be used
 * twice, even inside its validity window. Recovery codes are stored as SHA-256 hashes and
 * removed when used.
 *
 * Login is two-phase: after the password (and email verification) the user id is parked in
 * the session by `beginPending()`, and no authenticated state exists until the challenge
 * controller calls `Auth::login()`.
 */
final class TwoFactor
{
    public const TABLE = 'two_factor_authentications';

    public const PENDING_KEY = 'auth.2fa.pending';

    private const PERIOD = 30;

    private const DIGITS = 6;

    private const MAX_PENDING_ATTEMPTS = 5;

    /** Batas kegagalan kode per pengguna+IP yang bertahan melewati login ulang. */
    private const MAX_FAILED_CHALLENGES = 5;

    private const CHALLENGE_DECAY_SECONDS = 900;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * @param array<string, mixed> $config
     * @param class-string<User> $userModel
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly string $key,
        private readonly array $config = [],
        private readonly string $userModel = User::class,
        private readonly ?Rbac $rbac = null,
    ) {
    }

    public function enabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    /**
     * True when this user must use 2FA before a session may exist.
     *
     * Only active while the feature is enabled: an installation that has not turned 2FA on
     * keeps its old login behaviour. `require_system_roles` (default true) then makes every
     * user with an `is_system` role mandatory; the login controllers refuse to create a
     * session for a user who has not confirmed enrollment yet.
     */
    public function requiredFor(User $user): bool
    {
        if (!$this->enabled() || $this->rbac === null) {
            return false;
        }

        if ((bool) ($this->config['require_system_roles'] ?? true) === false) {
            return false;
        }

        return $this->rbac->isSystem((int) $user->getKey());
    }

    private function issuer(): string
    {
        $issuer = $this->config['issuer'] ?? 'SmileCore';

        return is_string($issuer) && $issuer !== '' ? $issuer : 'SmileCore';
    }

    private function window(): int
    {
        $window = $this->config['window'] ?? 1;

        return max(0, is_numeric($window) ? (int) $window : 1);
    }

    private function recoveryCodeCount(): int
    {
        $count = $this->config['recovery_codes'] ?? 10;

        return max(1, is_numeric($count) ? (int) $count : 10);
    }

    private function pendingMinutes(): int
    {
        $minutes = $this->config['pending_minutes'] ?? 5;

        return max(1, is_numeric($minutes) ? (int) $minutes : 5);
    }

    public function isEnabledFor(User $user): bool
    {
        $row = $this->row($user);

        return is_array($row) && ($row['confirmed_at'] ?? null) !== null && $row['confirmed_at'] !== '';
    }

    /**
     * Starts (or restarts) enrollment and returns the new Base32 secret.
     */
    public function beginEnrollment(User $user): string
    {
        $secret = self::base32Encode(random_bytes(20));
        $now = gmdate('Y-m-d H:i:s');

        $this->connection->table(self::TABLE)->where('user_id', (int) $user->getKey())->delete();
        $this->connection->table(self::TABLE)->insert([
            'user_id' => (int) $user->getKey(),
            'secret' => $this->encrypt($secret),
            'confirmed_at' => null,
            'recovery_codes' => null,
            'last_used_step' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $secret;
    }

    /**
     * Confirms enrollment with the first code from the authenticator app.
     *
     * @return list<string>|null plain recovery codes, or null when the code is wrong
     */
    public function confirmEnrollment(User $user, string $code): ?array
    {
        // Confirming enrollment must not consume the time step: the user often signs in
        // again within the same 30 seconds with the same code.
        if (!$this->isPendingEnrollment($user) || !$this->matchCode($user, $code, false)) {
            return null;
        }

        $codes = $this->newRecoveryCodes();

        $this->connection->table(self::TABLE)
            ->where('user_id', (int) $user->getKey())
            ->update([
                'confirmed_at' => gmdate('Y-m-d H:i:s'),
                'recovery_codes' => json_encode($this->hashRecoveryCodes($codes), JSON_THROW_ON_ERROR),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

        return $codes;
    }

    public function disable(User $user): void
    {
        $this->connection->table(self::TABLE)->where('user_id', (int) $user->getKey())->delete();
    }

    /**
     * Replaces every recovery code after checking a current TOTP code.
     *
     * @return list<string>|null new plain codes, or null when the code is wrong
     */
    public function regenerateRecoveryCodes(User $user, string $code): ?array
    {
        if (!$this->isEnabledFor($user) || !$this->verify($user, $code)) {
            return null;
        }

        $codes = $this->newRecoveryCodes();

        $this->connection->table(self::TABLE)
            ->where('user_id', (int) $user->getKey())
            ->update([
                'recovery_codes' => json_encode($this->hashRecoveryCodes($codes), JSON_THROW_ON_ERROR),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

        return $codes;
    }

    /**
     * Number of recovery codes that have not been used yet.
     */
    public function remainingRecoveryCodes(User $user): int
    {
        $row = $this->row($user);
        $codes = is_array($row) ? $this->decodeRecoveryCodes($row['recovery_codes'] ?? null) : [];

        return count($codes);
    }

    /**
     * The decrypted Base32 secret, for the enrollment page only.
     *
     * @internal Package code only. Apps must not read the shared secret; show it once from
     * `beginEnrollment()` and store it nowhere outside the encrypted column.
     */
    public function secretFor(User $user): ?string
    {
        $row = $this->row($user);

        if (!is_array($row)) {
            return null;
        }

        $secret = is_string($row['secret'] ?? null) ? $row['secret'] : '';

        return $secret === '' ? null : $this->decrypt($secret);
    }

    /**
     * Builds the `otpauth://` URI an authenticator app reads. The built-in page shows it
     * as text; an application that wants a QR code renders one from this value.
     *
     * @internal Package code only; part of the enrollment screen, not an app contract.
     */
    public function provisioningUri(User $user, string $secret): string
    {
        $account = (string) $user->getAttribute('email');
        $label = rawurlencode($this->issuer()) . ':' . rawurlencode($account);

        return 'otpauth://totp/' . $label
            . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode($this->issuer())
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /**
     * Checks a TOTP code and records the step so it cannot be replayed.
     */
    public function verify(User $user, string $code): bool
    {
        return $this->matchCode($user, $code, true);
    }

    private function matchCode(User $user, string $code, bool $record): bool
    {
        $normalized = preg_replace('/\D/', '', $code) ?? '';

        if (strlen($normalized) !== self::DIGITS) {
            return false;
        }

        $row = $this->row($user);
        $secret = $this->secretFor($user);

        if (!is_array($row) || $secret === null) {
            return false;
        }

        $lastStep = is_numeric($row['last_used_step'] ?? null) ? (int) $row['last_used_step'] : -1;
        $current = intdiv(time(), self::PERIOD);

        for ($delta = -$this->window(); $delta <= $this->window(); $delta++) {
            $step = $current + $delta;

            if ($step <= $lastStep) {
                continue;
            }

            if (hash_equals(self::code($secret, $step * self::PERIOD), $normalized)) {
                if ($record) {
                    // Klaim langkah waktu secara atomik. Dua request bersamaan dengan kode
                    // yang sama hanya boleh lolos satu kali; yang kalah ditolak.
                    $claimed = $this->connection->statement(
                        'update `' . self::TABLE . '` set last_used_step = ?, updated_at = ?'
                        . ' where user_id = ? and (last_used_step is null or last_used_step < ?)',
                        [$step, gmdate('Y-m-d H:i:s'), (int) $user->getKey(), $step],
                    );

                    if ($claimed !== 1) {
                        return false;
                    }
                }

                return true;
            }
        }

        return false;
    }

    /**
     * Consumes a single-use recovery code. A used code is removed immediately.
     */
    public function verifyRecoveryCode(User $user, string $code): bool
    {
        $normalized = self::normalizeRecoveryCode($code);

        if ($normalized === '') {
            return false;
        }

        $row = $this->row($user);

        if (!is_array($row)) {
            return false;
        }

        $hashes = $this->decodeRecoveryCodes($row['recovery_codes'] ?? null);
        $candidate = hash('sha256', $normalized);
        $matched = null;

        foreach ($hashes as $index => $hash) {
            if (hash_equals((string) $hash, $candidate)) {
                $matched = $index;
                break;
            }
        }

        if ($matched === null) {
            return false;
        }

        unset($hashes[$matched]);
        $raw = $row['recovery_codes'] ?? null;

        if (!is_string($raw)) {
            return false;
        }

        // Bandingkan dengan nilai lama sebagai syarat update: dua request bersamaan yang
        // memakai kode pemulihan yang sama tidak bisa sama-sama berhasil.
        $updated = $this->connection->table(self::TABLE)
            ->where('user_id', (int) $user->getKey())
            ->where('recovery_codes', $raw)
            ->update([
                'recovery_codes' => json_encode(array_values($hashes), JSON_THROW_ON_ERROR),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

        return $updated === 1;
    }

    /**
     * Parks the user until the challenge is solved. No session is authenticated yet.
     */
    public function beginPending(Session $session, User $user, bool $remember = false): void
    {
        $session->regenerate();
        $session->set(self::PENDING_KEY, [
            'user_id' => (int) $user->getKey(),
            'expires_at' => time() + $this->pendingMinutes() * 60,
            'attempts' => 0,
            'remember' => $remember,
            'enroll' => false,
        ]);
    }

    /**
     * Parks a user who must use 2FA but has not confirmed enrollment yet.
     *
     * The new secret is created here, and the pending record only allows the enrollment
     * page: without a confirmed second factor no authenticated session exists.
     */
    public function beginPendingEnrollment(Session $session, User $user, bool $remember = false): string
    {
        $secret = $this->beginEnrollment($user);

        $session->regenerate();
        $session->set(self::PENDING_KEY, [
            'user_id' => (int) $user->getKey(),
            'expires_at' => time() + $this->pendingMinutes() * 60,
            'attempts' => 0,
            'remember' => $remember,
            'enroll' => true,
        ]);

        return $secret;
    }

    /**
     * @return array{user_id: int, expires_at: int, attempts: int, remember: bool, enroll: bool}|null
     */
    public function pending(Session $session): ?array
    {
        $pending = $session->get(self::PENDING_KEY);

        if (!is_array($pending)) {
            return null;
        }

        $userId = $pending['user_id'] ?? null;
        $expires = $pending['expires_at'] ?? null;

        if (!is_numeric($userId) || !is_numeric($expires) || (int) $expires < time()) {
            $session->remove(self::PENDING_KEY);

            return null;
        }

        if ((int) ($pending['attempts'] ?? 0) >= self::MAX_PENDING_ATTEMPTS) {
            $session->remove(self::PENDING_KEY);

            return null;
        }

        return [
            'user_id' => (int) $userId,
            'expires_at' => (int) $expires,
            'attempts' => (int) ($pending['attempts'] ?? 0),
            'remember' => (bool) ($pending['remember'] ?? false),
            'enroll' => (bool) ($pending['enroll'] ?? false),
        ];
    }

    public function pendingUser(Session $session): ?User
    {
        $pending = $this->pending($session);

        if ($pending === null) {
            return null;
        }

        $class = $this->userModel;

        if (!is_a($class, User::class, true)) {
            return null;
        }

        $user = $class::query()->where('id', $pending['user_id'])->first();

        // A pending enrollment has no confirmed second factor yet; every other pending
        // state needs one, otherwise the challenge would have nothing to check.
        if (
            !$user instanceof User
            || !$user->isActive()
            || (!$pending['enroll'] && !$this->isEnabledFor($user))
        ) {
            $this->clearPending($session);

            return null;
        }

        return $user;
    }

    /**
     * Counts a wrong challenge answer; the fifth wrong answer ends the pending login.
     */
    public function recordFailedAttempt(Session $session): void
    {
        $pending = $session->get(self::PENDING_KEY);

        if (!is_array($pending)) {
            return;
        }

        $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;

        if ($pending['attempts'] >= self::MAX_PENDING_ATTEMPTS) {
            $session->remove(self::PENDING_KEY);

            return;
        }

        $session->set(self::PENDING_KEY, $pending);
    }

    public function clearPending(Session $session): void
    {
        $session->remove(self::PENDING_KEY);
    }

    /**
     * Detik sampai kode berikutnya boleh dicoba untuk pengguna+IP ini; 0 berarti boleh.
     *
     * Hitungan disimpan di tabel `login_attempts` dengan kunci `2fa:<user id>`, jadi
     * login ulang (sesi pending baru) tidak mereset percobaan yang gagal.
     */
    public function retryAfterFailedChallenge(User $user, string $ip): int
    {
        $query = $this->failedChallengeWindow($user, $ip);

        if ($query->count() < self::MAX_FAILED_CHALLENGES) {
            return 0;
        }

        $oldest = $this->failedChallengeWindow($user, $ip)->orderBy('created_at', 'asc')->first();

        if ($oldest === null) {
            return self::CHALLENGE_DECAY_SECONDS;
        }

        $createdAt = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            (string) ($oldest['created_at'] ?? ''),
            new DateTimeZone('UTC'),
        );
        $createdTimestamp = $createdAt === false ? time() : $createdAt->getTimestamp();

        return max(1, self::CHALLENGE_DECAY_SECONDS - (time() - $createdTimestamp));
    }

    public function recordFailedChallenge(User $user, string $ip): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->connection->table('login_attempts')->insert([
            'email' => $this->challengeKey($user),
            'ip' => $ip,
            'success' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->connection->table('login_attempts')
            ->where('email', $this->challengeKey($user))
            ->where('created_at', '<', gmdate('Y-m-d H:i:s', time() - self::CHALLENGE_DECAY_SECONDS))
            ->delete();
    }

    public function clearFailedChallenges(User $user, string $ip): void
    {
        $this->connection->table('login_attempts')
            ->where('email', $this->challengeKey($user))
            ->where('ip', $ip)
            ->where('success', 0)
            ->delete();
    }

    private function failedChallengeWindow(User $user, string $ip): QueryBuilder
    {
        return $this->connection->table('login_attempts')
            ->where('email', $this->challengeKey($user))
            ->where('ip', $ip)
            ->where('success', 0)
            ->where('created_at', '>=', gmdate('Y-m-d H:i:s', time() - self::CHALLENGE_DECAY_SECONDS));
    }

    private function challengeKey(User $user): string
    {
        return '2fa:' . (int) $user->getKey();
    }

    /**
     * @internal Package code and tests only.
     */
    public static function code(string $base32Secret, int $timestamp): string
    {
        $counter = intdiv(max(0, $timestamp), self::PERIOD);
        $binary = self::base32Decode($base32Secret);
        $hash = hash_hmac('sha1', pack('NN', 0, $counter), $binary, true);
        $offset = ord($hash[19]) & 0x0F;

        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * @internal Package code and tests only.
     */
    public static function base32Encode(string $bytes): string
    {
        $buffer = 0;
        $bits = 0;
        $output = '';

        foreach (str_split($bytes) as $byte) {
            $buffer = ($buffer << 8) | ord($byte);
            $bits += 8;

            while ($bits >= 5) {
                $bits -= 5;
                $output .= self::ALPHABET[($buffer >> $bits) & 31];
            }
        }

        if ($bits > 0) {
            $output .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $output;
    }

    /**
     * @internal Package code and tests only.
     */
    public static function base32Decode(string $value): string
    {
        $buffer = 0;
        $bits = 0;
        $output = '';

        foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/i', '', $value) ?? '')) as $char) {
            $index = strpos(self::ALPHABET, $char);

            if ($index === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $index;
            $bits += 5;

            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 0xFF);
            }
        }

        return $output;
    }

    /**
     * @internal Package code and tests only.
     */
    public static function normalizeRecoveryCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    private function isPendingEnrollment(User $user): bool
    {
        $row = $this->row($user);

        return is_array($row) && ($row['confirmed_at'] ?? null) === null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function row(User $user): ?array
    {
        $row = $this->connection->table(self::TABLE)
            ->where('user_id', (int) $user->getKey())
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<string>
     */
    private function newRecoveryCodes(): array
    {
        $codes = [];

        for ($i = 0; $i < $this->recoveryCodeCount(); $i++) {
            $codes[] = self::groupCode($this->randomCode());
        }

        return $codes;
    }

    private function randomCode(): string
    {
        $code = '';
        $max = strlen(self::RECOVERY_ALPHABET) - 1;

        for ($i = 0; $i < 10; $i++) {
            $code .= self::RECOVERY_ALPHABET[random_int(0, $max)];
        }

        return $code;
    }

    private static function groupCode(string $code): string
    {
        return substr($code, 0, 5) . '-' . substr($code, 5);
    }

    /**
     * @param list<string> $codes
     *
     * @return list<string>
     */
    private function hashRecoveryCodes(array $codes): array
    {
        return array_map(
            static fn (string $code): string => hash('sha256', self::normalizeRecoveryCode($code)),
            $codes,
        );
    }

    /**
     * @return list<string>
     */
    private function decodeRecoveryCodes(mixed $value): array
    {
        if (!is_string($value) || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, 'is_string'));
    }

    private function encrypt(string $plain): string
    {
        $key = $this->encryptionKey();
        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($cipher === false) {
            throw new SmileException('Secret 2FA tidak dapat dienkripsi.');
        }

        return 'v1:' . base64_encode($nonce . $tag . $cipher);
    }

    private function decrypt(string $payload): string
    {
        if (!str_starts_with($payload, 'v1:')) {
            throw new SmileException('Format secret 2FA tidak dikenal.');
        }

        $raw = base64_decode(substr($payload, 3), true);

        if (!is_string($raw) || strlen($raw) < 29) {
            throw new SmileException('Secret 2FA rusak.');
        }

        $nonce = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);

        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $this->encryptionKey(), OPENSSL_RAW_DATA, $nonce, $tag);

        if ($plain === false) {
            throw new SmileException('Secret 2FA tidak dapat didekripsi; periksa APP_KEY.');
        }

        return $plain;
    }

    private function encryptionKey(): string
    {
        if ($this->key === '') {
            throw new SmileException('2FA membutuhkan APP_KEY; isi APP_KEY minimal 32 karakter di .env.');
        }

        return hash('sha256', $this->key, true);
    }
}
