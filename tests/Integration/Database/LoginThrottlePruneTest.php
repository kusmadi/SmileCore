<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration\Database;

use SmileCore\Auth\Exception\TooManyAttemptsException;
use SmileCore\Auth\LoginThrottle;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Tests\Support\Database\DatabaseTestCase;

/**
 * Deterministic coverage for the `login_attempts` housekeeping.
 *
 * The cadence is injected as `$pruneEvery`: `1` prunes on every recorded attempt, so these
 * tests never depend on the random draw used in production (`50`). The assertions are about
 * which rows survive, not about timing, so they cannot flake.
 */
final class LoginThrottlePruneTest extends DatabaseTestCase
{
    private const EMAIL = 'pemangkasan@example.test';

    private const IP = '127.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection->pdo();
        $this->dropTable();

        // Same shape as the auth migration so the test exercises the real queries.
        $this->schema->create('login_attempts', static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->index();
            $table->string('ip', 45)->index();
            $table->boolean('success')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        $this->dropTable();

        parent::tearDown();
    }

    public function testPruneRemovesOnlyAttemptsOutsideTheWindow(): void
    {
        $this->insertAttempt('lama-satu@example.test', '10.0.0.1', 3600);
        $this->insertAttempt('lama-dua@example.test', '10.0.0.2', 1800);
        $this->insertAttempt(self::EMAIL, self::IP, 60);
        $this->insertAttempt('lain@example.test', '10.0.0.3', 7200);

        $throttle = new LoginThrottle($this->connection, 5, 900, 1);
        $throttle->record(self::EMAIL, self::IP, false);

        self::assertSame(2, $this->countRows(), 'Hanya dua baris dalam jendela 900 detik yang boleh tersisa.');

        $emails = $this->emails();

        self::assertNotContains('lama-satu@example.test', $emails, 'Baris 3600 detik harus terhapus.');
        self::assertNotContains('lama-dua@example.test', $emails, 'Baris 1800 detik harus terhapus.');
        self::assertNotContains('lain@example.test', $emails, 'Baris 7200 detik harus terhapus.');
        self::assertSame(['pemangkasan@example.test', 'pemangkasan@example.test'], $emails, 'Baris segar (60 detik dan yang baru dicatat) harus bertahan.');
    }

    public function testPruneKeepsTheCurrentBlockDecision(): void
    {
        $throttle = new LoginThrottle($this->connection, 5, 900, 1);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $throttle->record(self::EMAIL, self::IP, false);
        }

        self::assertSame(5, $this->countRows(), 'Pemangkasan hanya menyentuh baris di luar jendela.');
        self::assertGreaterThan(0, $throttle->retryAfter(self::EMAIL, self::IP), 'Lima kegagalan segar harus memblokir.');

        $this->expectException(TooManyAttemptsException::class);

        $throttle->ensureNotBlocked(self::EMAIL, self::IP);
    }

    public function testAccountWindowBlocksFailuresAcrossDifferentAddresses(): void
    {
        $throttle = new LoginThrottle($this->connection, 5, 900, 0, 3);

        for ($i = 1; $i <= 3; $i++) {
            $throttle->record(self::EMAIL, '10.0.0.' . $i, false);
        }

        self::assertGreaterThan(0, $throttle->retryAfter(self::EMAIL, '10.0.0.9'), 'Tiga IP berbeda harus memblokir akun.');

        $this->expectException(TooManyAttemptsException::class);

        $throttle->ensureNotBlocked(self::EMAIL, '10.0.0.9');
    }

    public function testSuccessfulLoginClearsEarlierFailuresInBothWindows(): void
    {
        $throttle = new LoginThrottle($this->connection, 5, 900, 0, 3);

        $throttle->record(self::EMAIL, self::IP, false);
        $throttle->record(self::EMAIL, '10.0.0.2', false);
        $throttle->record(self::EMAIL, self::IP, true);

        self::assertSame(0, $throttle->retryAfter(self::EMAIL, self::IP));
        self::assertSame(0, $throttle->retryAfter(self::EMAIL, '10.0.0.2'));
        self::assertSame(0, (int) $this->connection->table('login_attempts')->where('success', 0)->count());
    }

    public function testRetryAfterStaysInTheFullWindowOutsideUtc(): void
    {
        $previous = date_default_timezone_get();
        date_default_timezone_set('Asia/Jakarta');

        try {
            $throttle = new LoginThrottle($this->connection, 5, 900, 0);

            for ($attempt = 1; $attempt <= 5; $attempt++) {
                $throttle->record(self::EMAIL, self::IP, false);
            }

            $retryAfter = $throttle->retryAfter(self::EMAIL, self::IP);

            self::assertGreaterThan(800, $retryAfter, 'Blokir harus bertahan ~15 menit, bukan 1 detik.');
            self::assertLessThanOrEqual(900, $retryAfter);
        } finally {
            date_default_timezone_set($previous);
        }
    }

    public function testPruneCadenceZeroLeavesEveryRowAlone(): void
    {
        $this->insertAttempt(self::EMAIL, self::IP, 3600);

        $throttle = new LoginThrottle($this->connection, 5, 900, 0);
        $throttle->record(self::EMAIL, self::IP, false);

        self::assertSame(2, $this->countRows(), 'pruneEvery=0 harus menonaktifkan housekeeping sepenuhnya.');
    }

    private function insertAttempt(string $email, string $ip, int $ageSeconds): void
    {
        $stamp = gmdate('Y-m-d H:i:s', time() - $ageSeconds);

        $this->connection->table('login_attempts')->insert([
            'email' => $email,
            'ip' => $ip,
            'success' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }

    private function countRows(): int
    {
        return (int) $this->connection->table('login_attempts')->count();
    }

    /**
     * @return list<string>
     */
    private function emails(): array
    {
        $emails = [];

        foreach ($this->connection->table('login_attempts')->get() as $row) {
            if (is_array($row)) {
                $emails[] = (string) $row['email'];
            }
        }

        return $emails;
    }

    private function dropTable(): void
    {
        try {
            $this->connection->pdo()->exec('DROP TABLE IF EXISTS `login_attempts`');
        } catch (\Throwable) {
            // Nothing to clean up yet.
        }
    }
}
