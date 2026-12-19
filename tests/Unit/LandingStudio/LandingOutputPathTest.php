<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\LandingStudio;

use PHPUnit\Framework\TestCase;
use SmileCore\Exception\SmileException;
use SmileCore\LandingStudio\Builder;
use SmileCore\LandingStudio\LandingProject;
use SmileCore\LandingStudio\Publisher;
use SmileCore\LandingStudio\SiteDocument;
use SmileCore\Tests\Support\TempProject;

final class LandingOutputPathTest extends TestCase
{
    private string $project;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->project = TempProject::create();
        $this->previousDirectory = (string) getcwd();
        chdir($this->project);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        TempProject::remove($this->project);
    }

    public function testAbsolutePathNormalizesDotSegments(): void
    {
        $project = new LandingProject($this->project);

        self::assertSame($this->project . '/landing/build', $project->absolute('public/../landing/build'));
        self::assertSame($this->project . '/landing', $project->absolute('landing/./assets/..'));
    }

    public function testUnsafeOutputTargetsAreRejectedAfterNormalization(): void
    {
        $project = new LandingProject($this->project);

        foreach (['public/../landing', 'landing/./assets/..', 'public/../..', '.', '/'] as $path) {
            try {
                $project->assertSafeOutput($path);
                self::fail(sprintf('Output "%s" seharusnya ditolak.', $path));
            } catch (SmileException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testBuilderRejectsOutputInsideLandingOtherThanBuild(): void
    {
        $project = new LandingProject($this->project);
        $builder = new Builder($project);
        $site = SiteDocument::create('Uji', 'blank', '');

        try {
            $builder->build($site, 'landing/../landing/evil');
            self::fail('Output di dalam landing/ selain landing/build seharusnya ditolak.');
        } catch (SmileException) {
            self::addToAssertionCount(1);
        }

        self::assertDirectoryDoesNotExist($this->project . '/landing/evil');
    }

    public function testBuilderIgnoresTraversalEntriesInManifestAndSkipsAssetSymlinks(): void
    {
        $project = new LandingProject($this->project);
        $builder = new Builder($project);
        $site = SiteDocument::create('Uji', 'blank', '');

        $builder->build($site, 'landing/build', '', true);

        $victim = $this->project . '/victim.txt';
        file_put_contents($victim, 'jangan dihapus');

        $manifestPath = $project->buildPath() . '/' . Builder::MANIFEST;
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        self::assertIsArray($manifest);
        $manifest['files']['../victim.txt'] = 'x';
        file_put_contents($manifestPath, (string) json_encode($manifest));

        $builder->build($site, 'landing/build', '', true);
        self::assertFileExists($victim);

        mkdir($project->directory() . '/assets', 0775, true);
        symlink($victim, $project->directory() . '/assets/leak.txt');

        $builder->build($site, 'landing/build', '', true);
        self::assertFileDoesNotExist($project->buildPath() . '/assets/leak.txt');
    }

    public function testPublisherIgnoresTraversalEntriesInTargetManifest(): void
    {
        $project = new LandingProject($this->project);
        $publisher = new Publisher($project);
        $site = SiteDocument::create('Uji', 'blank', '');

        $publisher->publish($site, 'public/site', 'satu', '', true);

        $victim = $this->project . '/victim.txt';
        file_put_contents($victim, 'jangan dihapus');

        $manifestPath = $this->project . '/public/site/' . Builder::MANIFEST;
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        self::assertIsArray($manifest);
        $manifest['files']['../../victim.txt'] = 'x';
        file_put_contents($manifestPath, (string) json_encode($manifest));

        $publisher->publish($site, 'public/site', 'dua', '', true);
        self::assertFileExists($victim);
    }
}
