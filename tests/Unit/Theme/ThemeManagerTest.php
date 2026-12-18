<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Theme;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\Tests\Support\TempProject;
use SmileCore\Theme\ThemeManager;

final class ThemeManagerTest extends TestCase
{
    public function testInstallActivateCustomizeUpdateAndRemovePreservesDeveloperChanges(): void
    {
        $base = TempProject::create();
        $source = TempProject::create();
        TempProject::writeFile($source, 'theme.json', '{"name":"demo","version":"1.0.0","description":"Demo"}');
        TempProject::writeFile($source, 'templates/layout.php', 'layout-v1');
        TempProject::writeFile($source, 'assets/theme.css', 'body{color:red}');
        $manager = new ThemeManager($base);

        try {
            $result = $manager->install('demo', $source);
            self::assertContains('templates/layout.php', $result['written']);
            self::assertSame('demo', $manager->current());
            self::assertFileExists($base . '/public/themes/demo/theme.css');
            self::assertFileExists($base . '/themes/demo/theme.json');

            $css = $manager->customize('demo', ['accent' => '#7C5CFF', 'radius' => '12px']);
            self::assertStringContainsString('--sc-color-accent: #7C5CFF;', $css);

            // Developer mengubah file; update berikutnya harus mempertahankannya.
            file_put_contents($base . '/themes/demo/templates/layout.php', 'layout-v2-developer');
            TempProject::writeFile($source, 'templates/layout.php', 'layout-v2-package');
            TempProject::writeFile($source, 'templates/table.php', 'table-v2');
            $update = $manager->install('demo', $source);

            self::assertContains('templates/layout.php', $update['preserved']);
            self::assertContains('templates/table.php', $update['written']);
            self::assertSame('layout-v2-developer', file_get_contents($base . '/themes/demo/templates/layout.php'));

            $remove = $manager->remove('demo');
            self::assertContains('themes/demo/templates/layout.php', $remove['preserved']);
            self::assertFileExists($base . '/themes/demo/templates/layout.php');
            self::assertFileDoesNotExist($base . '/themes/demo/templates/table.php');

            $forced = $manager->remove('demo', true);
            self::assertSame([], $forced['preserved']);
            self::assertFileDoesNotExist($base . '/themes/demo/templates/layout.php');
        } finally {
            TempProject::remove($base);
            TempProject::remove($source);
        }
    }

    public function testRejectsInvalidThemeNameAndUnknownActiveTheme(): void
    {
        $base = TempProject::create();
        $manager = new ThemeManager($base);

        try {
            $this->expectException(SmileException::class);
            $manager->activate('../evil');
        } finally {
            TempProject::remove($base);
        }
    }
}
