<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\ThemeCustomizeCommand;
use SmileCore\Cli\Command\ThemeInstallCommand;
use SmileCore\Cli\Command\ThemeUseCommand;
use SmileCore\Tests\Support\TempProject;
use SmileCore\Theme\ThemeManager;
use Symfony\Component\Console\Tester\CommandTester;

final class ThemeCommandsTest extends TestCase
{
    private string $project;

    private string $source;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        $this->source = TempProject::create();
        TempProject::writeFile($this->source, 'theme.json', '{"name":"demo","version":"1.0.0","description":"Demo"}');
        TempProject::writeFile($this->source, 'templates/layout.php', 'layout-v1');
        TempProject::writeFile($this->source, 'assets/theme.css', 'body{color:red}');

        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/theme-test\"\n}\n");
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");

        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
        TempProject::remove($this->source);

        parent::tearDown();
    }

    public function testInstallFromPathUsesBundledFallbackAndRejectsInvalidInput(): void
    {
        $install = new CommandTester(new ThemeInstallCommand());
        self::assertSame(0, $install->execute(['name' => 'demo', '--path' => $this->source]), $install->getDisplay());
        self::assertStringContainsString('Tema "demo" siap', $install->getDisplay());
        self::assertStringContainsString('Tema aktif: demo', $install->getDisplay());
        self::assertFileExists($this->project . '/themes/demo/theme.json');
        self::assertFileExists($this->project . '/themes/demo/templates/layout.php');
        self::assertFileExists($this->project . '/public/themes/demo/theme.css');
        self::assertSame('demo', (new ThemeManager($this->project))->current());

        $missing = new CommandTester(new ThemeInstallCommand());
        self::assertSame(6, $missing->execute(['name' => 'tidak-ada']), $missing->getDisplay());
        self::assertStringContainsString('tidak ditemukan', $missing->getDisplay());

        $invalid = new CommandTester(new ThemeInstallCommand());
        self::assertSame(1, $invalid->execute(['name' => '../evil', '--path' => $this->source]), $invalid->getDisplay());
    }

    public function testUseActivatesInstalledThemeAndRejectsUnknownTheme(): void
    {
        $manager = new ThemeManager($this->project);
        $manager->install('demo', $this->source);
        TempProject::writeFile($this->source, 'theme.json', '{"name":"second","version":"1.0.0"}');
        TempProject::writeFile($this->source, 'templates/other.php', 'other');
        $manager->install('second', $this->source);
        self::assertSame('demo', $manager->current());

        $use = new CommandTester(new ThemeUseCommand());
        self::assertSame(0, $use->execute(['name' => 'second']), $use->getDisplay());
        self::assertStringContainsString('Tema aktif: second', $use->getDisplay());
        self::assertSame('second', $manager->current());

        $unknown = new CommandTester(new ThemeUseCommand());
        self::assertSame(6, $unknown->execute(['name' => 'missing']), $unknown->getDisplay());
        self::assertStringContainsString('belum terpasang', $unknown->getDisplay());
        self::assertSame('second', $manager->current());
    }

    public function testCustomizeWritesCssValidatesOptionsAndResets(): void
    {
        $manager = new ThemeManager($this->project);
        $manager->install('demo', $this->source);

        $customize = new CommandTester(new ThemeCustomizeCommand());
        self::assertSame(0, $customize->execute(['--accent' => '#7C5CFF', '--radius' => '12px']), $customize->getDisplay());
        self::assertStringContainsString('Kustomisasi tema ditulis', $customize->getDisplay());
        $css = (string) file_get_contents($this->project . '/themes/demo/custom.css');
        self::assertStringContainsString('--sc-color-accent: #7C5CFF;', $css);
        self::assertStringContainsString('--sc-radius-md: 12px;', $css);

        $invalidAccent = new CommandTester(new ThemeCustomizeCommand());
        self::assertSame(1, $invalidAccent->execute(['demo', '--accent' => 'merah']), $invalidAccent->getDisplay());
        self::assertStringContainsString('--accent harus warna hex', $invalidAccent->getDisplay());

        $reset = new CommandTester(new ThemeCustomizeCommand());
        self::assertSame(0, $reset->execute(['demo', '--reset' => true]), $reset->getDisplay());
        self::assertStringContainsString('Kustomisasi tema dihapus.', $reset->getDisplay());
        self::assertFileDoesNotExist($this->project . '/themes/demo/custom.css');

        $noTheme = TempProject::create();
        try {
            chdir($noTheme);
            TempProject::writeFile($noTheme, 'composer.json', "{\n    \"name\": \"smilecodes/theme-empty\"\n}\n");
            TempProject::writeFile($noTheme, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
            $empty = new CommandTester(new ThemeCustomizeCommand());
            self::assertSame(6, $empty->execute([]), $empty->getDisplay());
            self::assertStringContainsString('Belum ada tema aktif', $empty->getDisplay());
        } finally {
            chdir($this->project);
            TempProject::remove($noTheme);
        }
    }
}
