<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SmileCore\Cli\Command\LandingBuildCommand;
use SmileCore\Cli\Command\LandingExportCommand;
use SmileCore\Cli\Command\LandingPreviewCommand;
use SmileCore\Cli\Command\LandingPublishCommand;
use SmileCore\Cli\Command\LandingRollbackCommand;
use SmileCore\Cli\Command\LandingVersionsCommand;
use SmileCore\Cli\Command\MakeLandingCommand;
use SmileCore\Cli\Command\MakeLandingPageCommand;
use SmileCore\LandingStudio\EditorServer;
use SmileCore\LandingStudio\LandingProject;
use SmileCore\LandingStudio\PreviewServer;
use SmileCore\LandingStudio\SectionLibrary;
use SmileCore\LandingStudio\SiteDocument;
use SmileCore\LandingStudio\Templates;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Acceptance gate from SmileCore.md PHASE 10:
 * "Developer dapat membuat dan menerbitkan website statis yang responsif."
 *
 * The static output is inspected as real files: no PHP/Node runtime is required to
 * serve it, so the tests assert HTML, CSS, sitemap, robots, escaping and publishing
 * behaviour instead of starting a web server.
 */
final class LandingStudioTest extends TestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        TempProject::writeFile($this->project, 'bootstrap/app.php', "<?php\n\nreturn null;\n");
        TempProject::writeFile($this->project, 'composer.json', "{\n    \"name\": \"smilecodes/landing-test\"\n}\n");
        TempProject::writeFile($this->project, 'vendor/autoload.php', "<?php\n\nreturn true;\n");

        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
    }

    public function testEveryTemplateProducesAValidatedSite(): void
    {
        self::assertCount(9, Templates::names());

        foreach (Templates::names() as $template) {
            $document = SiteDocument::create('Contoh ' . $template, $template, 'https://contoh.test');
            $pages = $document->pages();

            self::assertNotEmpty($pages, $template);
            self::assertSame('', $pages[0]['slug'], $template);
            self::assertSame('Contoh ' . $template, $document->name());

            foreach ($pages as $page) {
                self::assertNotSame('', (string) $page['title']);
                self::assertIsArray($page['sections']);

                if ($template !== 'blank') {
                    self::assertNotEmpty($page['sections'], sprintf('%s/%s', $template, $page['slug']));
                }
            }

            $roundTrip = SiteDocument::fromArray($document->data);
            self::assertSame($document->data['pages'], $roundTrip->data['pages']);
        }
    }

    public function testMakeLandingWritesSiteAndRefusesToOverwrite(): void
    {
        $command = new CommandTester(new MakeLandingCommand());
        $exitCode = $command->execute(['name' => 'Nama Sekolah', '--base-url' => 'https://sekolah.test']);

        self::assertSame(0, $exitCode, $command->getDisplay());
        self::assertFileExists($this->project . '/landing/site.json');

        $decoded = json_decode((string) file_get_contents($this->project . '/landing/site.json'), true);
        self::assertIsArray($decoded);
        self::assertSame('Nama Sekolah', $decoded['name']);
        self::assertSame('https://sekolah.test', $decoded['baseUrl']);

        self::assertSame(7, $command->execute(['name' => 'Lain']), $command->getDisplay());
        self::assertSame(0, $command->execute(['name' => 'Lain', '--force' => true]), $command->getDisplay());

        $invalid = new CommandTester(new MakeLandingCommand());
        self::assertSame(5, $invalid->execute(['name' => 'X', '--force' => true, '--template' => 'tidak-ada']));
    }

    public function testMakePageAddsPagesAndRejectsDuplicateSlugs(): void
    {
        (new CommandTester(new MakeLandingCommand()))->execute(['name' => 'Nama Sekolah']);

        $command = new CommandTester(new MakeLandingPageCommand());
        $exitCode = $command->execute(['title' => 'FAQ', '--slug' => 'faq', '--section' => 'faq']);

        self::assertSame(0, $exitCode, $command->getDisplay());

        $site = SiteDocument::load($this->project . '/landing/site.json');
        self::assertTrue($site->hasPage('faq'));
        $page = $site->page('faq');
        self::assertNotNull($page);
        self::assertSame('FAQ', $page['title']);

        self::assertSame(7, $command->execute(['title' => 'FAQ lagi', '--slug' => 'faq']));
        self::assertSame(5, $command->execute(['title' => 'Aneh', '--slug' => 'aneh', '--section' => 'tidak-ada']));
        self::assertSame(2, $command->execute(['title' => 'Slug Salah', '--slug' => 'Slug Salah']));
    }

    public function testBuildProducesResponsiveSeoStaticHtmlWithoutEscapingLeaks(): void
    {
        (new CommandTester(new MakeLandingCommand()))->execute([
            'name' => 'Nama Sekolah',
            '--base-url' => 'https://sekolah.test',
        ]);

        $path = $this->project . '/landing/site.json';
        $decoded = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($decoded);

        $decoded['description'] = 'Situs sekolah untuk semua.';
        $decoded['pages'][0]['sections'][] = SectionLibrary::make('features', 'grid', [
            'title' => '<script>alert(1)</script>',
        ]);
        SiteDocument::fromArray($decoded, $path)->save();

        $command = new CommandTester(new LandingBuildCommand());
        $exitCode = $command->execute([]);

        self::assertSame(0, $exitCode, $command->getDisplay());

        $html = (string) file_get_contents($this->project . '/landing/build/index.html');

        self::assertStringContainsString('<meta name="viewport" content="width=device-width, initial-scale=1">', $html);
        self::assertStringContainsString('<link rel="canonical" href="https://sekolah.test/">', $html);
        self::assertStringContainsString('<meta property="og:title"', $html);
        self::assertStringContainsString('application/ld+json', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringNotContainsString('<?php', $html);

        $css = (string) file_get_contents($this->project . '/landing/build/assets/style.css');
        self::assertStringContainsString('@media', $css);
        self::assertStringContainsString('#2563eb', $css);

        self::assertFileExists($this->project . '/landing/build/sitemap.xml');
        self::assertFileExists($this->project . '/landing/build/robots.txt');
        self::assertFileExists($this->project . '/landing/build/404.html');
        self::assertFileExists($this->project . '/landing/build/.landing-manifest.json');

        self::assertStringContainsString('https://sekolah.test/', (string) file_get_contents($this->project . '/landing/build/sitemap.xml'));
        self::assertStringContainsString('Sitemap: https://sekolah.test/sitemap.xml', (string) file_get_contents($this->project . '/landing/build/robots.txt'));

        foreach (Templates::names() as $template) {
            $document = SiteDocument::create('Uji ' . $template, $template, '');
            self::assertNotEmpty($document->pages());
        }
    }

    public function testPublishVersionsAndRollbackRestorePreviousOutput(): void
    {
        (new CommandTester(new MakeLandingCommand()))->execute([
            'name' => 'Nama Sekolah',
            '--base-url' => 'https://sekolah.test',
        ]);

        $publish = new CommandTester(new LandingPublishCommand());
        self::assertSame(0, $publish->execute(['--output' => 'public/site', '--message' => 'Rilis pertama']), $publish->getDisplay());

        $first = (string) file_get_contents($this->project . '/public/site/index.html');
        self::assertFileExists($this->project . '/landing/current.json');

        $decoded = json_decode((string) file_get_contents($this->project . '/landing/site.json'), true);
        self::assertIsArray($decoded);
        $decoded['name'] = 'Nama Sekolah Baru';
        SiteDocument::fromArray($decoded, $this->project . '/landing/site.json')->save();

        self::assertSame(0, $publish->execute(['--output' => 'public/site', '--message' => 'Rilis kedua']), $publish->getDisplay());

        $second = (string) file_get_contents($this->project . '/public/site/index.html');
        self::assertNotSame($first, $second);

        $versions = new CommandTester(new LandingVersionsCommand());
        self::assertSame(0, $versions->execute(['--limit' => '10']), $versions->getDisplay());
        self::assertStringContainsString('Rilis kedua', $versions->getDisplay());
        self::assertStringContainsString('Rilis pertama', $versions->getDisplay());

        $firstId = '';

        foreach ((new \SmileCore\LandingStudio\Publisher(new LandingProject($this->project)))->versions(10) as $version) {
            if ($version['message'] === 'Rilis pertama') {
                $firstId = $version['id'];
            }
        }

        self::assertNotSame('', $firstId);
        self::assertStringContainsString($firstId, $versions->getDisplay());

        $rollback = new CommandTester(new LandingRollbackCommand());
        self::assertSame(0, $rollback->execute(['id' => $firstId]), $rollback->getDisplay());
        self::assertSame($first, (string) file_get_contents($this->project . '/public/site/index.html'));

        self::assertSame(2, $rollback->execute(['id' => 'bukan-id']));
        self::assertSame(6, $rollback->execute(['id' => '20260101000000-abcdef']));
    }

    public function testExportPreservesForeignFilesAndNeedsForceForUnknownTargets(): void
    {
        (new CommandTester(new MakeLandingCommand()))->execute(['name' => 'Nama Sekolah']);

        $export = new CommandTester(new LandingExportCommand());
        self::assertSame(0, $export->execute([]), $export->getDisplay());

        self::assertFileExists($this->project . '/landing/export/index.html');
        TempProject::writeFile($this->project, 'landing/export/catatan.txt', 'milik pengguna');
        self::assertSame(0, $export->execute(['--force' => true]), $export->getDisplay());
        self::assertFileExists($this->project . '/landing/export/catatan.txt');

        TempProject::writeFile($this->project, 'dist/asing.txt', 'jangan dihapus');
        self::assertSame(7, $export->execute(['--output' => 'dist']), $export->getDisplay());
        self::assertSame(0, $export->execute(['--output' => 'dist', '--force' => true]), $export->getDisplay());
        self::assertFileExists($this->project . '/dist/asing.txt');
        self::assertFileExists($this->project . '/dist/index.html');
    }

    public function testEditorServerRequiresTokenAndRebuildsOnSave(): void
    {
        (new CommandTester(new MakeLandingCommand()))->execute(['name' => 'Nama Sekolah']);
        (new CommandTester(new LandingBuildCommand()))->execute([]);

        $server = new EditorServer(new LandingProject($this->project), 'rahasia-editor');

        $editor = $server->handle('GET', '/', '');
        self::assertSame(200, $editor['status']);
        self::assertStringContainsString('rahasia-editor', $editor['body']);
        self::assertStringContainsString('/assets/editor.js', $editor['body']);

        $site = json_decode((string) file_get_contents($this->project . '/landing/site.json'), true);
        self::assertIsArray($site);
        $payload = (string) json_encode(['site' => $site]);

        self::assertSame(403, $server->handle('POST', '/api/site', $payload)['status']);
        self::assertSame(403, $server->handle('POST', '/api/site', $payload, [
            'X-Landing-Token' => 'salah',
            'Sec-Fetch-Site' => 'same-origin',
        ])['status']);
        self::assertSame(403, $server->handle('POST', '/api/site', $payload, [
            'X-Landing-Token' => 'rahasia-editor',
            'Sec-Fetch-Site' => 'cross-site',
        ])['status']);
        self::assertSame(422, $server->handle('POST', '/api/site', '{"bukan":"situs"}', [
            'X-Landing-Token' => 'rahasia-editor',
        ])['status']);

        $site['name'] = 'Nama Sekolah Baru';
        $saved = $server->handle('POST', '/api/site', (string) json_encode(['site' => $site]), [
            'X-Landing-Token' => 'rahasia-editor',
            'Sec-Fetch-Site' => 'same-origin',
        ]);

        self::assertSame(200, $saved['status']);
        self::assertStringContainsString('Nama Sekolah Baru', (string) file_get_contents($this->project . '/landing/site.json'));
        self::assertStringContainsString('Nama Sekolah Baru', (string) file_get_contents($this->project . '/landing/build/index.html'));

        self::assertSame(404, $server->handle('GET', '/preview/../../composer.json', '')['status']);
        self::assertSame(404, $server->handle('GET', '/preview/tidak-ada.html', '')['status']);

        $preview = $server->handle('GET', '/preview/', '');
        self::assertSame(200, $preview['status']);
        self::assertStringContainsString('text/html', $preview['headers']['Content-Type']);

        $asset = $server->handle('GET', '/assets/editor.js', '');
        self::assertSame(200, $asset['status']);
        self::assertStringContainsString('LANDING_EDITOR', $asset['body']);
    }

    public function testPreviewServerKeepsEditorOnLoopback(): void
    {
        (new CommandTester(new MakeLandingCommand()))->execute(['name' => 'Nama Sekolah']);

        $preview = new CommandTester(new LandingPreviewCommand());
        self::assertSame(2, $preview->execute(['--host' => '0.0.0.0']), $preview->getDisplay());
        self::assertSame(2, $preview->execute(['--port' => '99999']), $preview->getDisplay());

        $server = new PreviewServer(new LandingProject($this->project), '127.0.0.1', 8124, true, 'token-uji');

        self::assertSame('http://127.0.0.1:8124/', $server->url());
        self::assertSame(['php', '-S', '127.0.0.1:8124', '-t', $this->project . '/landing/build', EditorServer::routerPath()], $server->command());

        $environment = $server->environment();
        self::assertSame('token-uji', $environment['LANDING_TOKEN']);
        self::assertSame($this->project, $environment['LANDING_ROOT']);
        self::assertSame($this->project . '/vendor/autoload.php', $environment['LANDING_AUTOLOAD']);

        $static = new PreviewServer(new LandingProject($this->project));
        self::assertSame(['php', '-S', '127.0.0.1:8124', '-t', $this->project . '/landing/build'], $static->command());
        self::assertArrayNotHasKey('LANDING_TOKEN', $static->environment());
    }
}
