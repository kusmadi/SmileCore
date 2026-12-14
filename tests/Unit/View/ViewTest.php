<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\View;

use PHPUnit\Framework\TestCase;
use SmileCore\Routing\Router;
use SmileCore\Routing\UrlGenerator;
use SmileCore\Tests\Support\TempProject;
use SmileCore\View\Engine;
use SmileCore\View\Exception\ViewException;

final class ViewTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
        TempProject::writeFile($this->base, 'resources/views/layouts/test.php', <<<'PHP'
            <!doctype html>
            <title><?= $this->e($this->section('title', 'Default')) ?></title>
            <main><?= $this->raw($content) ?></main>
            PHP);
        TempProject::writeFile($this->base, 'resources/views/partials/badge.php', '<span class="badge"><?= $this->e($label) ?></span>');
        TempProject::writeFile($this->base, 'resources/views/page.php', <<<'PHP'
            <?php $this->layout('layouts.test'); ?>
            <?php $this->start('title'); ?>Halo<?php $this->stop(); ?>
            <h1><?= $this->e($name) ?></h1>
            <?= $this->component('partials.badge', ['label' => $name]) ?>
            <?= $this->attr(['class' => 'x', 'disabled' => true, 'hidden' => false]) ?>
            PHP);
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testRendersViewWithLayoutAndSection(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        $html = $engine->render('page', ['name' => 'Budi']);

        self::assertStringContainsString('<title>Halo</title>', $html);
        self::assertStringContainsString('<h1>Budi</h1>', $html);
        self::assertStringContainsString('<main>', $html);
    }

    public function testEscapesByDefault(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        $html = $engine->render('page', ['name' => '<script>alert("x")</script>']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('&quot;x&quot;', $html);
    }

    public function testRendersComponents(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        $html = $engine->render('page', ['name' => 'Sari']);

        self::assertStringContainsString('<span class="badge">Sari</span>', $html);
    }

    public function testAttrHelperRendersBooleanAndSkipsFalse(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        $html = $engine->render('page', ['name' => 'Budi']);

        self::assertStringContainsString('class="x"', $html);
        self::assertStringContainsString('disabled', $html);
        self::assertStringNotContainsString('hidden', $html);
    }

    public function testDotNotationAndRouteHelper(): void
    {
        TempProject::writeFile($this->base, 'resources/views/guestbook/item.php', '<a href="<?= $this->e($this->route("guestbook.show", ["id" => 3])) ?>"><?= $this->e($label) ?></a>');

        $router = new Router();
        $router->get('/tamu/{id}', static fn (): string => 'ok')->name('guestbook.show');

        $engine = new Engine($this->base . '/resources/views', new UrlGenerator($router));
        $html = $engine->render('guestbook.item', ['label' => 'Lihat']);

        self::assertSame('<a href="/tamu/3">Lihat</a>', $html);
    }

    public function testMissingViewThrows(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        $this->expectException(ViewException::class);

        $engine->render('nope');
    }

    public function testTraversalInViewNameIsRejected(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('tidak valid');

        $engine->render('../secret');
    }

    public function testExistsReflectsTheFilesystem(): void
    {
        $engine = new Engine($this->base . '/resources/views');

        self::assertTrue($engine->exists('page'));
        self::assertFalse($engine->exists('missing.page'));
    }
}
