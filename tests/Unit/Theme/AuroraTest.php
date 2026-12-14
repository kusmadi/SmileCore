<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Theme;

use PHPUnit\Framework\TestCase;
use SmileCore\Foundation\Version;
use SmileCore\Tests\Support\TempProject;
use SmileCore\Theme\Aurora\Aurora;
use SmileCore\Theme\Aurora\Exception\ThemeException;

/**
 * PHASE 7 acceptance: the prebuilt design system is consistent, accessible,
 * self-hosted and safe to publish from PHP without Node on the server.
 */
final class AuroraTest extends TestCase
{
    private const PACKAGE = __DIR__ . '/../../../packages/theme-aurora';

    private string $public = '';

    protected function setUp(): void
    {
        $this->public = sys_get_temp_dir() . '/smilecore-aurora-' . bin2hex(random_bytes(6));
        mkdir($this->public, 0775, true);
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->public);
    }

    public function testManifestListsEveryDistFileWithMatchingChecksum(): void
    {
        $aurora = Aurora::from(self::PACKAGE);
        $manifest = $aurora->manifest();

        self::assertSame([], $aurora->verify());
        self::assertSame(
            ['aurora.css', 'aurora.js', 'tokens.css', 'aurora.tokens.json'],
            $aurora->files(),
        );

        foreach ($manifest['files'] as $file) {
            $path = $aurora->distPath($file['path']);
            self::assertFileExists($path);
            self::assertSame($file['bytes'], filesize($path), $file['path']);
            self::assertSame($file['sha256'], hash_file('sha256', $path), $file['path']);
        }

        $package = json_decode((string) file_get_contents(self::PACKAGE . '/package.json'), true);
        self::assertIsArray($package);
        self::assertSame($package['version'], $manifest['version']);
        self::assertSame(Version::CURRENT, $manifest['version'], 'theme-aurora harus mengikuti versi framework.');
    }

    public function testGzipBudgetIsRespectedAndRecorded(): void
    {
        $manifest = Aurora::from(self::PACKAGE)->manifest();

        self::assertLessThanOrEqual($manifest['budget']['cssGzip'], $manifest['totals']['cssGzipBytes']);
        self::assertLessThanOrEqual($manifest['budget']['jsGzip'], $manifest['totals']['jsGzipBytes']);
        self::assertGreaterThan(0, $manifest['totals']['cssGzipBytes']);
        self::assertGreaterThan(0, $manifest['totals']['jsGzipBytes']);
    }

    public function testTokensDefineMatchingLightAndDarkKeys(): void
    {
        $tokens = $this->tokens();
        $semantic = $tokens['color']['semantic'];

        self::assertSame(['light', 'dark'], array_keys($semantic));
        self::assertSame(array_keys($semantic['light']), array_keys($semantic['dark']));

        foreach (['bg', 'surface', 'text', 'text-muted', 'border', 'accent', 'accent-contrast', 'danger'] as $required) {
            self::assertArrayHasKey($required, $semantic['light']);
            self::assertArrayHasKey($required, $semantic['dark']);
        }

        foreach (['typography', 'size', 'shadow', 'motion', 'z'] as $group) {
            self::assertArrayHasKey($group, $tokens);
        }
    }

    public function testSemanticColorPairsMeetWcagContrast(): void
    {
        $semantic = $this->tokens()['color']['semantic'];

        $pairs = [
            ['text', 'bg'],
            ['text', 'surface'],
            ['text', 'surface-2'],
            ['text-muted', 'bg'],
            ['text-muted', 'surface'],
            ['accent-contrast', 'accent'],
            ['danger', 'surface'],
            ['success', 'surface'],
            ['success', 'success-soft'],
            ['warning', 'warning-soft'],
            ['danger', 'danger-soft'],
        ];

        foreach (['light', 'dark'] as $mode) {
            foreach ($pairs as [$foreground, $background]) {
                $ratio = $this->contrast(
                    (string) $semantic[$mode][$foreground],
                    (string) $semantic[$mode][$background],
                );

                self::assertGreaterThanOrEqual(
                    4.5,
                    $ratio,
                    sprintf(
                        'Kontras %s/%s pada mode %s hanya %.2f:1 (minimum 4,5:1).',
                        $foreground,
                        $background,
                        $mode,
                        $ratio,
                    ),
                );
            }
        }
    }

    public function testStylesheetOnlyReferencesDefinedTokens(): void
    {
        $css = (string) file_get_contents(self::PACKAGE . '/src/styles/aurora.css');
        preg_match_all('/var\((--sc-[a-z0-9-]+)\)/', $css, $matches);
        self::assertNotEmpty($matches[1]);

        $generated = (string) file_get_contents(self::PACKAGE . '/dist/tokens.css');
        preg_match_all('/^\s*--(sc-[a-z0-9-]+):/m', $generated, $declared);

        // Component-local custom properties (e.g. --sc-btn-height) are declared in
        // this same stylesheet; only tokens that resolve to nothing are a defect.
        preg_match_all('/^\s*--(sc-[a-z0-9-]+):/m', $css, $local);

        $missing = array_values(array_diff(array_unique($matches[1]), array_map(
            static fn (string $name): string => '--' . $name,
            array_merge($declared[1], $local[1]),
        )));

        self::assertSame([], $missing, 'Variabel token tak terdefinisi: ' . implode(', ', $missing));

        foreach (['[data-theme=\'dark\']', 'prefers-color-scheme: dark', '[data-theme=\'light\']'] as $selector) {
            self::assertStringContainsString($selector, $generated);
        }
    }

    public function testRootColorSchemeFollowsTheSystemPreference(): void
    {
        $css = (string) file_get_contents(self::PACKAGE . '/src/styles/aurora.css');

        // The viewport scrollbars and native controls take the scheme of the
        // root element, so the dark media query must switch it there too.
        self::assertMatchesRegularExpression(
            '/@media \(prefers-color-scheme: dark\) \{\s*:root:not\(\[data-theme=\'light\'\]\) \{\s*color-scheme: dark;/',
            $css,
        );
        self::assertStringContainsString(":root {\n  color-scheme: light;", $css);
        self::assertStringNotContainsString('color-scheme: light;', $this->ruleBody($css, ':where(.sc-app, .sc-shell)'));
    }

    private function ruleBody(string $css, string $selector): string
    {
        $start = strpos($css, $selector . ' {');
        self::assertNotFalse($start, 'Aturan ' . $selector . ' tidak ditemukan.');
        $end = strpos($css, '}', $start);
        self::assertNotFalse($end);

        return substr($css, (int) $start, (int) $end - (int) $start);
    }

    public function testGeneratedTokenFilesAreInSyncWithTheSingleSource(): void
    {
        $dist = (string) file_get_contents(self::PACKAGE . '/dist/tokens.css');
        $src = (string) file_get_contents(self::PACKAGE . '/src/styles/aurora.css');
        $generatedCopy = (string) file_get_contents(self::PACKAGE . '/src/styles/tokens.css');

        self::assertSame($generatedCopy, $dist);
        self::assertStringContainsString("@import './tokens.css';", $src);

        $tokens = $this->tokens();
        foreach (['light', 'dark'] as $mode) {
            foreach ($tokens['color']['semantic'][$mode] as $name => $value) {
                self::assertStringContainsString(
                    sprintf('--sc-color-%s: %s;', $name, $value),
                    $dist,
                    sprintf('Token %s/%s tidak muncul di tokens.css.', $mode, $name),
                );
            }
        }
    }

    public function testEveryComponentIsExportedFromThePublicEntry(): void
    {
        $entry = (string) file_get_contents(self::PACKAGE . '/src/index.ts');
        $files = $this->componentFiles();

        self::assertGreaterThanOrEqual(30, count($files), 'Jumlah komponen lebih sedikit dari yang didokumentasikan.');

        foreach ($files as $file) {
            $relative = substr($file, strlen(self::PACKAGE . '/src/'));
            $name = basename($file, '.svelte');
            self::assertStringContainsString(
                './' . $relative,
                $entry,
                sprintf('Komponen %s tidak diekspor dari src/index.ts.', $name),
            );
        }

        foreach (['AppShell', 'Sidebar', 'Navbar', 'DataTable', 'LineChart', 'BarChart', 'DonutChart', 'ToastHost'] as $required) {
            self::assertStringContainsString($required, $entry);
        }
    }

    public function testComponentsUseTokensInsteadOfHardcodedColors(): void
    {
        foreach ($this->componentFiles() as $file) {
            $contents = (string) file_get_contents($file);

            preg_match_all('/(?<![&\w])#[0-9a-fA-F]{3,8}\b/', $contents, $hex);
            self::assertSame([], $hex[0], sprintf('Warna hardcoded di %s harus memakai token --sc-*.', basename($file)));

            preg_match_all('/\b(?:rgb|hsl)a?\(/', $contents, $functions);
            self::assertSame([], $functions[0], sprintf('Fungsi warna langsung di %s harus memakai token.', basename($file)));
        }
    }

    public function testInteractiveMarkupDeclaresAccessibilitySemantics(): void
    {
        foreach ($this->componentFiles() as $file) {
            $contents = (string) file_get_contents($file);
            $name = basename($file);

            preg_match_all('/<button\b[^>]*>/s', $contents, $buttons);
            foreach ($buttons[0] as $button) {
                self::assertMatchesRegularExpression(
                    '/\btype\s*=|\{type\}/',
                    $button,
                    sprintf('Tombol tanpa type di %s.', $name),
                );
            }

            if (str_contains($contents, 'role="dialog"')) {
                // Overlay dialogs trap focus and must be modal; popovers like the
                // notification panel are intentionally non-modal.
                if (in_array($name, ['Dialog.svelte', 'Drawer.svelte', 'CommandPalette.svelte'], true)) {
                    self::assertStringContainsString('aria-modal="true"', $contents, sprintf('Dialog %s tanpa aria-modal.', $name));
                }

                self::assertMatchesRegularExpression(
                    '/aria-labelledby\s*=|aria-label\s*=|aria-label=\{/',
                    $contents,
                    sprintf('Dialog %s tanpa nama aksesibel.', $name),
                );
            }

            if (str_contains($contents, 'iconOnly')) {
                self::assertStringContainsString('ariaLabel', $contents, sprintf('Tombol ikon di %s tanpa ariaLabel.', $name));
            }
        }

        $shell = (string) file_get_contents(self::PACKAGE . '/src/lib/shell/AppShell.svelte');
        $navbar = (string) file_get_contents(self::PACKAGE . '/src/lib/shell/Navbar.svelte');
        self::assertStringContainsString('<main class="sc-page"', $shell);
        self::assertStringContainsString('aria-keyshortcuts="Meta+K Control+K"', $navbar);
        self::assertStringContainsString("event.key === 'Escape' && mobileOpen", $shell, 'Drawer harus tertutup dengan tombol Escape.');
        self::assertStringContainsString("document.body.style.overflow = 'hidden'", $shell, 'Halaman di belakang drawer tidak boleh ikut tergulir.');
        self::assertStringContainsString('menuExpanded={mobileOpen}', $shell);
        self::assertStringContainsString('aria-expanded={menuExpanded}', $navbar, 'Tombol menu harus melaporkan status drawer.');
    }

    public function testDemoExercisesTheRequiredPhaseSevenSurface(): void
    {
        $demo = (string) file_get_contents(self::PACKAGE . '/demo/App.svelte');

        foreach (['AppShell', 'DataTable', 'LineChart', 'BarChart', 'DonutChart', 'FormField', 'Dialog', 'Tooltip', 'Progress', 'Timeline'] as $component) {
            self::assertStringContainsString($component, $demo, sprintf('Demo tidak memakai %s.', $component));
        }

        self::assertStringContainsString('class="sc-form"', $demo, 'Formulir demo harus memakai lebar baca yang sama dengan formulir siswa.');

        foreach (['toasts.', 'notifications.set', 'bind:open', 'bind:value'] as $interaction) {
            self::assertStringContainsString($interaction, $demo);
        }

        $html = (string) file_get_contents(self::PACKAGE . '/index.html');
        self::assertStringContainsString('smilecore.theme', $html);
        self::assertStringContainsString('document.documentElement.dataset.theme', $html);
    }

    public function testDistHasNoExternalNetworkReferences(): void
    {
        foreach (['aurora.css', 'aurora.js'] as $file) {
            $contents = (string) file_get_contents(self::PACKAGE . '/dist/' . $file);

            self::assertDoesNotMatchRegularExpression(
                '#(?:src|href)\s*=\s*["\']?https?://|url\(\s*["\']?https?://#i',
                $contents,
                sprintf('dist/%s memuat aset eksternal; CSP default-src \'self\' akan memblokirnya.', $file),
            );
        }
    }

    public function testServerTemplatesRenderEscapedMarkup(): void
    {
        $aurora = Aurora::from(self::PACKAGE);

        $layout = $this->renderTemplate($aurora->template('layout'), [
            'title' => 'Data <script>alert(1)</script>',
            'brand' => 'DataSiswa',
            'nav' => [['label' => 'Beranda', 'href' => '/', 'active' => true]],
            'content' => '<p>Isi</p>',
            'lang' => 'en',
            'footer' => 'Kaki',
        ]);

        self::assertStringContainsString('<html lang="en">', $layout);
        self::assertStringContainsString('sc-footer', $layout);
        self::assertStringContainsString('sc-shell', $layout);
        self::assertStringContainsString('sc-nav-link--active', $layout);
        self::assertStringContainsString('aria-current="page"', $layout);
        self::assertStringNotContainsString('<script>alert(1)</script>', $layout);
        self::assertStringContainsString('&lt;script&gt;', $layout);
        self::assertStringContainsString('<p>Isi</p>', $layout, 'Konten HTML tidak boleh di-escape dua kali.');

        $auth = $this->renderTemplate($aurora->template('auth'), [
            'title' => 'Masuk',
            'action' => '/login',
            'email' => 'budi@example.test',
            'csrf' => 'abc123',
            'errors' => ['Email atau password salah.'],
        ]);

        self::assertStringContainsString('name="_token" value="abc123"', $auth);
        self::assertStringContainsString('sc-alert--danger', $auth);
        self::assertStringContainsString('budi@example.test', $auth);

        $table = $this->renderTemplate($aurora->template('table'), [
            'caption' => 'Daftar siswa',
            'columns' => ['NIS', 'Nama'],
            'rows' => [['001', 'Budi'], ['002', '<b>Sari</b>']],
        ]);

        self::assertStringContainsString('sc-table', $table);
        self::assertStringContainsString('&lt;b&gt;Sari&lt;/b&gt;', $table);
        self::assertStringNotContainsString('<b>Sari</b>', $table);

        // Cell count follows the header count: short rows pad, long rows are cut.
        $aligned = $this->renderTemplate($aurora->template('table'), [
            'columns' => ['NIS', 'Nama'],
            'rows' => [['001'], ['002', 'Budi', '999']],
        ]);

        // Two rows with two columns each, whatever the input rows contain.
        self::assertSame(4, substr_count($aligned, '<td>'));
        self::assertStringNotContainsString('999', $aligned);

        $empty = $this->renderTemplate($aurora->template('table'), [
            'columns' => ['NIS'],
            'rows' => [],
            'empty' => 'Belum ada siswa.',
        ]);

        self::assertStringContainsString('sc-empty', $empty);
        self::assertStringContainsString('Belum ada siswa.', $empty);
    }

    public function testLayoutFallsBackToTheDefaultLanguage(): void
    {
        $aurora = Aurora::from(self::PACKAGE);
        $layout = $this->renderTemplate($aurora->template('layout'), [
            'lang' => 'not a lang',
            'content' => '',
        ]);

        self::assertStringContainsString('<html lang="id">', $layout);
        self::assertStringNotContainsString('sc-footer', $layout);
    }

    public function testServerLayoutFillsTheWindowAndKeepsItsBoxesInsideTheirColumn(): void
    {
        $css = (string) file_get_contents(self::PACKAGE . '/src/styles/aurora.css');

        self::assertMatchesRegularExpression('/body\.sc-app\s*\{[^}]*margin:\s*0/', $css, 'Body bawaan 8px harus direset.');
        self::assertMatchesRegularExpression('/:where\(\[class\^=.sc-./', $css, 'Kelas sc-* harus border-box tanpa preflight.');
        self::assertMatchesRegularExpression('/box-sizing:\s*border-box/', $css);
        self::assertMatchesRegularExpression('/\.sc-table td\s*\{[^}]*white-space:\s*nowrap/', $css, 'Sel tabel tidak boleh membungkus.');
        self::assertStringContainsString('.sc-shell--nav-open > .sc-sidebar', $css);
        self::assertStringContainsString('.sc-shell--collapsed .sc-sidebar__brand span:not(.sc-sidebar__logo)', $css, 'Logo harus tetap tampil saat sidebar diciutkan.');
        self::assertMatchesRegularExpression('/\.sc-sidebar\s*\{[^}]*position:\s*fixed[^}]*top:\s*0[^}]*bottom:\s*0/', $css, 'Sidebar harus tetap di atas saat halaman digulir, dengan offset eksplisit (bukan inset).');
        self::assertMatchesRegularExpression('/\.sc-shell__content\s*\{[^}]*grid-column:/', $css, 'Konten harus tetap di kolom kedua saat sidebar fixed.');
        self::assertStringContainsString('.sc-page > * + *', $css);
        self::assertStringContainsString('container-type: inline-size', $css, 'Kartu statistik harus mengikuti lebar isi, bukan lebar jendela.');
        self::assertMatchesRegularExpression('/@container \(min-width: 26rem\)\s*\{[^}]*\.sc-stat-grid\s*\{[^}]*repeat\(2, minmax\(0, 1fr\)\)/', $css, 'Dua kolom saat ruang isi cukup.');
        self::assertMatchesRegularExpression('/@container \(min-width: 53rem\)\s*\{[^}]*repeat\(4, minmax\(0, 1fr\)\)/', $css, 'Empat kartu statistik saat ruang isi cukup.');
        self::assertStringContainsString('.sc-stat-grid:has(> :nth-child(3):last-child)', $css, 'Tiga kartu statistik harus memakai tiga kolom, bukan dua plus satu.');
        self::assertStringNotContainsString('@media (min-width: 75rem)', $css, 'Kartu statistik tidak boleh memakai tangga media query jendela.');
        self::assertMatchesRegularExpression('/\.sc-form\s*\{[^}]*max-width:\s*40rem/', $css, 'Isian formulir harus punya lebar baca maksimum.');

        $dist = (string) file_get_contents(self::PACKAGE . '/dist/aurora.css');

        self::assertMatchesRegularExpression('/box-sizing:\s*border-box/', $dist, 'dist/aurora.css harus dibangun ulang.');
        self::assertStringContainsString('.sc-shell--nav-open', $dist);
    }

    public function testWideTableModifierAndActionRowExist(): void
    {
        $css = (string) file_get_contents(self::PACKAGE . '/src/styles/aurora.css');
        $dist = (string) file_get_contents(self::PACKAGE . '/dist/aurora.css');

        self::assertMatchesRegularExpression('/\.sc-table--wide\s*\{[^}]*min-width:/', $css);
        self::assertMatchesRegularExpression('/\.sc-table thead th\s*\{[^}]*white-space:\s*normal/', $css, 'Label kolom harus boleh membungkus agar tabel muat.');
        self::assertMatchesRegularExpression('/\.sc-table--wide td:last-child\s*\{[^}]*position:\s*sticky/', $css, 'Kolom aksi harus tetap terlihat saat tabel digeser.');
        self::assertStringContainsString('@media (max-width: 64rem)', $css, 'Sidebar harus tetap ada pada layar 1280px (80rem).');
        self::assertMatchesRegularExpression('/\.sc-table__actions\s*\{[^}]*display:\s*flex/', $css);
        self::assertStringContainsString('.sc-table--wide', $dist);
        self::assertStringContainsString('.sc-table__actions', $dist);
    }

    public function testLayoutOffersNavigationOnSmallScreens(): void
    {
        $layout = (string) file_get_contents(Aurora::from(self::PACKAGE)->template('layout'));

        self::assertStringContainsString('data-sc-nav-open', $layout);
        self::assertStringContainsString('aria-controls="sc-sidebar"', $layout);
        self::assertStringContainsString('aria-expanded="false"', $layout);
        self::assertStringContainsString('class="sc-shell__backdrop"', $layout);
        self::assertStringContainsString('nonce', $layout, 'Skrip inline harus memakai nonce CSP.');
        self::assertStringContainsString('<aside class="sc-sidebar" id="sc-sidebar">', $layout);
        self::assertStringContainsString('data-sc-nav-dismiss', $layout, 'Drawer harus punya tombol tutup sendiri.');
        self::assertMatchesRegularExpression('/\.sc-shell--nav-open > \.sc-sidebar \.sc-sidebar__close\s*\{[^}]*display:\s*inline-flex/', (string) file_get_contents(self::PACKAGE . '/src/styles/aurora.css'));
    }

    public function testDefaultPackagePathIsThePackageRoot(): void
    {
        $aurora = Aurora::from();

        self::assertSame((string) realpath(self::PACKAGE), $aurora->packagePath());
        self::assertFileExists($aurora->template('layout'));
    }

    public function testTemplatePathRejectsUnknownAndUnsafeNames(): void
    {
        $aurora = Aurora::from(self::PACKAGE);

        self::assertStringEndsWith(DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'layout.php', $aurora->template('layout'));

        foreach (['../composer', 'Layout', 'layout.php', ''] as $name) {
            try {
                $aurora->template($name);
                self::fail(sprintf('Nama template "%s" seharusnya ditolak.', $name));
            } catch (ThemeException) {
                self::assertTrue(true);
            }
        }
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function renderTemplate(string $file, array $variables): string
    {
        ob_start();

        (static function (string $__file, array $__variables): void {
            extract($__variables, EXTR_SKIP);
            require $__file;
        })($file, $variables);

        return (string) ob_get_clean();
    }

    public function testPublishCopiesTheVerifiedBundle(): void
    {
        $written = Aurora::from(self::PACKAGE)->publish($this->public);

        self::assertSame([
            'assets/aurora/aurora.css',
            'assets/aurora/aurora.js',
            'assets/aurora/tokens.css',
            'assets/aurora/aurora.tokens.json',
        ], $written);

        foreach (['aurora.css', 'aurora.js', 'tokens.css', 'aurora.tokens.json'] as $file) {
            $published = $this->public . '/assets/aurora/' . $file;
            self::assertFileExists($published);
            self::assertSame(
                hash_file('sha256', self::PACKAGE . '/dist/' . $file),
                hash_file('sha256', $published),
            );
        }

        self::assertSame(0644, fileperms($this->public . '/assets/aurora/aurora.css') & 0777);
    }

    public function testPublishRejectsTamperedBundle(): void
    {
        $copy = $this->public . '/tampered';
        mkdir($copy . '/dist', 0775, true);
        copy(self::PACKAGE . '/composer.json', $copy . '/composer.json');

        foreach (Aurora::from(self::PACKAGE)->files() as $file) {
            copy(self::PACKAGE . '/dist/' . $file, $copy . '/dist/' . $file);
        }

        copy(self::PACKAGE . '/dist/manifest.json', $copy . '/dist/manifest.json');
        file_put_contents($copy . '/dist/aurora.js', 'alert(1)');

        $aurora = Aurora::from($copy);
        self::assertNotSame([], $aurora->verify());

        $this->expectException(ThemeException::class);
        $this->expectExceptionMessage('tidak lolos verifikasi');

        $aurora->publish($this->public);
    }

    public function testAuroraRejectsUnsafePathsAndRemoteBaseUrls(): void
    {
        $aurora = Aurora::from(self::PACKAGE);

        try {
            $aurora->distPath('../composer.json');
            self::fail('distPath harus menolak "..".');
        } catch (ThemeException) {
            self::assertTrue(true);
        }

        try {
            $aurora->publish($this->public, '../outside');
            self::fail('publish harus menolak target dengan "..".');
        } catch (ThemeException) {
            self::assertTrue(true);
        }

        $this->expectException(ThemeException::class);
        $aurora->stylesheets('https://cdn.example.com/aurora');
    }

    public function testStylesheetAndScriptTagsAreSelfHosted(): void
    {
        $aurora = Aurora::from(self::PACKAGE);

        self::assertSame(
            '<link rel="stylesheet" href="/assets/aurora/aurora.css">',
            $aurora->stylesheets(),
        );
        self::assertSame(
            '<script type="module" src="/assets/aurora/aurora.js"></script>',
            $aurora->script(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function tokens(): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode(
            (string) file_get_contents(self::PACKAGE . '/tokens/aurora.tokens.json'),
            true,
            32,
            JSON_THROW_ON_ERROR,
        );

        return $decoded;
    }

    /**
     * @return list<string>
     */
    private function componentFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(self::PACKAGE . '/src/lib', \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'svelte') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    private function contrast(string $foreground, string $background): float
    {
        $lighter = max($this->luminance($foreground), $this->luminance($background));
        $darker = min($this->luminance($foreground), $this->luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function luminance(string $hex): float
    {
        $value = ltrim($hex, '#');

        if (strlen($value) === 3) {
            $value = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
        }

        self::assertMatchesRegularExpression('/^[0-9a-fA-F]{6}$/', $value, sprintf('Warna "%s" bukan hex 6 digit.', $hex));

        $channels = [
            hexdec(substr($value, 0, 2)) / 255,
            hexdec(substr($value, 2, 2)) / 255,
            hexdec(substr($value, 4, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $channel): float => $channel <= 0.03928
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4,
            $channels,
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
