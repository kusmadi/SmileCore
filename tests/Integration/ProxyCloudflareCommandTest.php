<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\ProxyCloudflareCommand;
use SmileCore\Cli\Support\ExitCode;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `proxy:cloudflare` mengganti config/cloudflare-proxies.txt sebagai satu kesatuan:
 * gagal di tengah tidak boleh merusak daftar lama, dan config/http.php membacanya.
 */
final class ProxyCloudflareCommandTest extends TestCase
{
    private const RANGES = "173.245.48.0/20\n103.21.244.0/22\n2606:4700::/32\n2400:cb00::/32\n";

    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/proxy-cloudflare\"\n}\n");
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n");
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
    }

    public function testWithoutWriteItOnlyPrintsTheRanges(): void
    {
        $this->writeInput('ips.txt', self::RANGES);

        $tester = new CommandTester(new ProxyCloudflareCommand());
        $exitCode = $tester->execute(['--file' => 'ips.txt']);

        self::assertSame(ExitCode::SUCCESS, $exitCode, $tester->getDisplay());
        self::assertStringContainsString('173.245.48.0/20', $tester->getDisplay());
        self::assertStringContainsString('2606:4700::/32', $tester->getDisplay());
        self::assertFileDoesNotExist($this->project . '/config/cloudflare-proxies.txt');
    }

    public function testWriteSavesTheRangesAndReplacesTheOldList(): void
    {
        $this->writeInput('ips.txt', self::RANGES);

        $tester = new CommandTester(new ProxyCloudflareCommand());
        self::assertSame(ExitCode::SUCCESS, $tester->execute(['--file' => 'ips.txt', '--write' => true]), $tester->getDisplay());
        self::assertStringContainsString('4 rentang Cloudflare ditulis', $tester->getDisplay());

        $target = $this->project . '/config/cloudflare-proxies.txt';
        self::assertFileExists($target);

        $first = (string) file_get_contents($target);
        self::assertStringContainsString('173.245.48.0/20', $first);
        self::assertStringContainsString('config:clear', $tester->getDisplay());

        $this->writeInput('ips-baru.txt', "162.158.0.0/15\n");

        $again = new CommandTester(new ProxyCloudflareCommand());
        self::assertSame(ExitCode::SUCCESS, $again->execute(['--file' => 'ips-baru.txt', '--write' => true]), $again->getDisplay());

        $second = (string) file_get_contents($target);
        self::assertStringContainsString('162.158.0.0/15', $second);
        self::assertStringNotContainsString('173.245.48.0/20', $second, 'Rentang lama harus hilang, bukan ditumpuk.');
        self::assertStringNotContainsString('2606:4700::/32', $second);
    }

    public function testAnInvalidListLeavesThePreviousFileUntouched(): void
    {
        $this->writeInput('ips.txt', self::RANGES);

        $first = new CommandTester(new ProxyCloudflareCommand());
        self::assertSame(ExitCode::SUCCESS, $first->execute(['--file' => 'ips.txt', '--write' => true]), $first->getDisplay());

        $target = $this->project . '/config/cloudflare-proxies.txt';
        $before = (string) file_get_contents($target);

        $this->writeInput('rusak.txt', "173.245.48.0/20\nbukan-cidr\n");

        $broken = new CommandTester(new ProxyCloudflareCommand());
        self::assertSame(ExitCode::FAILURE, $broken->execute(['--file' => 'rusak.txt', '--write' => true]));
        self::assertStringContainsString('bukan blok CIDR', $broken->getDisplay());
        self::assertStringContainsString('173.245.48.0/20', (string) file_get_contents($target));
        self::assertSame($before, (string) file_get_contents($target));
    }

    public function testAMissingInputFileIsAConfigurationError(): void
    {
        $tester = new CommandTester(new ProxyCloudflareCommand());

        self::assertSame(ExitCode::CONFIG, $tester->execute(['--file' => 'tidak-ada.txt']));
        self::assertStringContainsString('tidak dapat dibaca', $tester->getDisplay());
    }

    public function testTheShippedConfigMergesTheGeneratedFile(): void
    {
        $config = sys_get_temp_dir() . '/smilecore-http-config-' . bin2hex(random_bytes(6));

        try {
            mkdir($config, 0775, true);
            copy(dirname(__DIR__, 2) . '/packages/appskeleton/config/http.php', $config . '/http.php');
            file_put_contents(
                $config . '/cloudflare-proxies.txt',
                "# dibuat command\n173.245.48.0/20\n2606:4700::/32\n",
            );

            $values = (static function (string $file): mixed {
                return require $file;
            })($config . '/http.php');

            self::assertIsArray($values);
            self::assertContains('173.245.48.0/20', $values['trusted_proxies'] ?? []);
            self::assertContains('2606:4700::/32', $values['trusted_proxies'] ?? []);
            self::assertNotContains('# dibuat command', $values['trusted_proxies'] ?? []);
        } finally {
            @unlink($config . '/http.php');
            @unlink($config . '/cloudflare-proxies.txt');
            @rmdir($config);
        }
    }

    private function writeInput(string $name, string $contents): void
    {
        TempProject::writeFile($this->project, $name, $contents);
    }
}
