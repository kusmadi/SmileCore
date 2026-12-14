<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Tests\Support\TempProject;

/**
 * Jalur sukses `mail:test` tanpa server email.
 *
 * `sendmail_path` adalah setelan PHP_INI_SYSTEM, jadi tidak bisa diubah dengan ini_set()
 * di dalam proses PHPUnit. Test menjalankan CLI asli di proses PHP anak dengan
 * `-d sendmail_path=<skrip palsu>`; skrip itu menangkap pesan ke file, bukan mengirimnya.
 */
final class MailTestCommandTest extends TestCase
{
    private string $project = '';

    private string $capture = '';

    private string $sendmail = '';

    protected function setUp(): void
    {
        // Jalur sukses ini memakai `sendmail_path` dan skrip shell `cat`; Windows tidak
        // punya keduanya, jadi test dilewati di sana alih-alih gagal.
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('mail:test hanya diuji lewat sendmail_path di Linux/macOS; Windows memakai SMTP atau sendmail bawaan tanpa opsi ini.');
        }

        $this->project = TempProject::create();
        $root = dirname(__DIR__, 2);
        $this->capture = $this->project . '/sendmail-capture.txt';
        $this->sendmail = $this->project . '/fake-sendmail';

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/mail-test\"\n}\n");

        TempProject::writeFile($this->project, 'vendor/autoload.php', <<<PHP
<?php
require '{$root}/vendor/autoload.php';
PHP);

        TempProject::writeFile($this->project, 'bootstrap/app.php', <<<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Foundation\Application;
use SmileCore\Notification\NotificationServiceProvider;

$app = new Application(dirname(__DIR__));
$app->register(new NotificationServiceProvider($app));

return $app;
PHP);

        TempProject::writeConfig($this->project, 'notification', [
            'channels' => [
                'mail' => [
                    'transport' => 'mail',
                    'from' => 'no-reply@example.test',
                    'from_name' => 'SmileCore Test',
                ],
            ],
        ]);

        file_put_contents($this->sendmail, "#!/bin/sh\ncat > " . escapeshellarg($this->capture) . "\nexit 0\n");
        chmod($this->sendmail, 0755);
    }

    protected function tearDown(): void
    {
        if ($this->project !== '') {
            TempProject::remove($this->project);
        }
    }

    public function testMailTestSendsTheResetMessageThroughTheMailFunction(): void
    {
        [$exitCode, $output] = $this->runCommand();

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('Email reset percobaan dikirim ke budi@example.test lewat mail().', $output);
        self::assertStringContainsString('mail() = true berarti server menerima pesan', $output);

        self::assertFileExists($this->capture, 'Perintah sendmail palsu tidak dijalankan.');
        $message = (string) file_get_contents($this->capture);

        self::assertStringContainsString('To: budi@example.test', $message);
        self::assertStringContainsString('Subject: Atur ulang password akun Anda', $message);
        self::assertStringContainsString('From: SmileCore Test <no-reply@example.test>', $message);
        self::assertSame(1, substr_count($message, 'Atur ulang password akun Anda'), 'Hanya satu pesan yang boleh dikirim.');
        self::assertMatchesRegularExpression('#http://localhost/reset-password/uji-[a-f0-9]{16}#', $message);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function runCommand(): array
    {
        $command = escapeshellarg(PHP_BINARY)
            . ' -d ' . escapeshellarg('sendmail_path=' . $this->sendmail)
            . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/packages/cli/bin/smile')
            . ' mail:test budi@example.test 2>&1';

        $output = [];
        $exitCode = 1;
        exec('cd ' . escapeshellarg($this->project) . ' && ' . $command, $output, $exitCode);

        return [$exitCode, implode("\n", $output)];
    }
}
