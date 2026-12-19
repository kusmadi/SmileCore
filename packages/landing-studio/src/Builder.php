<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * Renders a site to plain HTML/CSS. The output has no PHP, Node or database dependency,
 * so it can be uploaded to shared hosting as-is (§57).
 */
final class Builder
{
    public const MANIFEST = '.landing-manifest.json';

    public function __construct(private readonly LandingProject $project)
    {
    }

    public function build(SiteDocument $site, string $output, string $baseUrl = '', bool $force = false): BuildResult
    {
        $this->project->assertSafeOutput($output);
        $outputPath = $this->project->absolute($output);
        $source = $this->project->directory();

        if (str_starts_with($outputPath . '/', $source . '/') && $outputPath !== $this->project->buildPath()) {
            throw new SmileException('Output build di dalam landing/ hanya boleh landing/build (gunakan landing:export untuk folder lain).');
        }

        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : $site->baseUrl(), '/');
        $notes = [];
        $files = [];

        if ($baseUrl === '') {
            $notes[] = 'baseUrl kosong: canonical, Open Graph URL, sitemap, dan robots tidak ditulis. Isi baseUrl atau pakai --base-url.';
        }

        foreach ($site->pages() as $page) {
            $files[SiteDocument::pageFileName((string) $page['slug'])] = $this->renderPage($site, $page, $baseUrl);
        }

        $files['assets/style.css'] = $this->stylesheet($site);
        $files['404.html'] = $this->notFound($site, $baseUrl);

        if ($baseUrl !== '') {
            $files['sitemap.xml'] = $this->sitemap($site, $baseUrl);
            $files['robots.txt'] = "User-agent: *\nAllow: /\n\nSitemap: " . $baseUrl . "/sitemap.xml\n";
        }

        $this->prepareOutput($outputPath, $force);
        $previous = $this->readManifest($outputPath);
        $written = [];

        foreach ($files as $path => $contents) {
            $this->write($outputPath . '/' . $path, $contents);
            $written[$path] = hash('sha256', $contents);
        }

        foreach ($this->copyAssets($outputPath) as $path => $hash) {
            $written[$path] = $hash;
        }

        foreach (array_keys($previous) as $path) {
            if (!isset($written[$path]) && is_file($outputPath . '/' . $path)) {
                @unlink($outputPath . '/' . $path);
            }
        }

        $manifest = [
            'name' => $site->name(),
            'builtAt' => gmdate('c'),
            'baseUrl' => $baseUrl,
            'files' => $written,
        ];

        $this->write(
            $outputPath . '/' . self::MANIFEST,
            (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
        );

        return new BuildResult($outputPath, count($site->pages()), array_keys($written), $notes);
    }

    /**
     * @param array<string, mixed> $page
     */
    private function renderPage(SiteDocument $site, array $page, string $baseUrl): string
    {
        $slug = (string) $page['slug'];
        /** @var array<string, mixed> $seo */
        $seo = $page['seo'];
        $title = $this->pageTitle($site, $page);
        $description = (string) $seo['description'] !== ''
            ? (string) $seo['description']
            : (string) $site->data['description'];
        $canonical = $baseUrl === '' ? '' : SiteDocument::pageUrl($baseUrl, $slug);

        $head = '<meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $this->e($title) . '</title>';

        if ($description !== '') {
            $head .= '<meta name="description" content="' . $this->e($description) . '">';
        }

        $head .= '<meta name="theme-color" content="' . $this->e((string) $site->theme()['primary']) . '">'
            . '<link rel="stylesheet" href="assets/style.css">';

        if ($canonical !== '') {
            $head .= '<link rel="canonical" href="' . $this->e($canonical) . '">';
        }

        if ((bool) $seo['noindex']) {
            $head .= '<meta name="robots" content="noindex, nofollow">';
        }

        $head .= '<meta property="og:type" content="website">'
            . '<meta property="og:title" content="' . $this->e($title) . '">';

        if ($description !== '') {
            $head .= '<meta property="og:description" content="' . $this->e($description) . '">';
        }

        if ($canonical !== '') {
            $head .= '<meta property="og:url" content="' . $this->e($canonical) . '">';
        }

        $head .= '<meta property="og:site_name" content="' . $this->e($site->name()) . '">';

        $image = (string) $seo['image'];

        if ($image !== '') {
            $head .= '<meta property="og:image" content="' . $this->e($this->absoluteUrl($image, $baseUrl)) . '">'
                . '<meta name="twitter:card" content="summary_large_image">';
        }

        $head .= '<script type="application/ld+json">' . $this->structuredData($site, $page, $baseUrl) . '</script>';

        $header = $this->header($site, $slug);
        $main = '';

        foreach ($page['sections'] as $section) {
            /** @var array<string, mixed> $section */
            if (($section['visible'] ?? true) !== true) {
                continue;
            }

            $main .= SectionRenderer::render($section, $baseUrl);
        }

        return '<!doctype html>' . "\n"
            . '<html lang="' . $this->e((string) $site->data['locale']) . '">' . "\n"
            . '<head>' . "\n" . $head . "\n</head>\n"
            . '<body>' . "\n"
            . '<a class="sc-skip" href="#main">Lompat ke konten</a>' . "\n"
            . $header
            . '<main id="main">' . "\n" . $main . '</main>' . "\n"
            . '</body>' . "\n</html>" . "\n";
    }

    /**
     * @param array<string, mixed> $page
     */
    private function pageTitle(SiteDocument $site, array $page): string
    {
        /** @var array<string, mixed> $seo */
        $seo = $page['seo'];
        $title = trim((string) $seo['title']);
        $slug = (string) $page['slug'];

        if ($slug === '') {
            if ($title === '' || $title === 'Beranda' || $title === $site->name()) {
                return $site->name();
            }

            return $title . ' — ' . $site->name();
        }

        if ($title === '') {
            return (string) $page['title'] . ' — ' . $site->name();
        }

        return $title;
    }

    private function header(SiteDocument $site, string $currentSlug): string
    {
        $nav = '<nav class="sc-nav" aria-label="Navigasi utama">';

        foreach ($site->pages() as $page) {
            if (($page['nav'] ?? true) !== true) {
                continue;
            }

            $slug = (string) $page['slug'];
            $href = SiteDocument::pageFileName($slug);
            $current = $slug === $currentSlug ? ' aria-current="page"' : '';
            $nav .= '<a href="' . $this->e($href) . '"' . $current . '>' . $this->e((string) $page['title']) . '</a>';
        }

        $nav .= '</nav>';

        return '<header class="sc-header"><div class="sc-container sc-header__inner">'
            . '<a class="sc-brand" href="' . $this->e(SiteDocument::pageFileName('')) . '">' . $this->e($site->name()) . '</a>'
            . $nav
            . '</div></header>' . "\n";
    }

    /**
     * @param array<string, mixed> $page
     */
    private function structuredData(SiteDocument $site, array $page, string $baseUrl): string
    {
        /** @var array<string, mixed> $seo */
        $seo = $page['seo'];
        $url = $baseUrl === '' ? null : SiteDocument::pageUrl($baseUrl, (string) $page['slug']);
        $graph = [
            [
                '@type' => 'WebSite',
                'name' => $site->name(),
                'inLanguage' => (string) $site->data['locale'],
                'url' => $baseUrl === '' ? null : $baseUrl . '/',
            ],
            [
                '@type' => 'WebPage',
                'name' => $this->pageTitle($site, $page),
                'description' => (string) $seo['description'],
                'url' => $url,
                'isPartOf' => ['@type' => 'WebSite', 'name' => $site->name()],
            ],
        ];

        foreach ($page['sections'] as $section) {
            /** @var array<string, mixed> $section */
            if (($section['type'] ?? '') !== 'faq' || ($section['visible'] ?? true) !== true) {
                continue;
            }

            /** @var array<string, mixed> $content */
            $content = $section['content'];
            /** @var list<array<string, mixed>> $items */
            $items = is_array($content['items'] ?? null) ? $content['items'] : [];
            $questions = [];

            foreach ($items as $item) {
                $questions[] = [
                    '@type' => 'Question',
                    'name' => (string) ($item['question'] ?? ''),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => (string) ($item['answer'] ?? ''),
                    ],
                ];
            }

            if ($questions !== []) {
                $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $questions];
            }
        }

        return (string) json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP,
        );
    }

    private function sitemap(SiteDocument $site, string $baseUrl): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $updated = gmdate('Y-m-d', strtotime((string) $site->data['updatedAt']) ?: time());

        foreach ($site->pages() as $page) {
            if ((bool) ($page['seo']['noindex'] ?? false)) {
                continue;
            }

            $xml .= '  <url><loc>' . $this->e(SiteDocument::pageUrl($baseUrl, (string) $page['slug'])) . '</loc>'
                . '<lastmod>' . $updated . '</lastmod></url>' . "\n";
        }

        return $xml . '</urlset>' . "\n";
    }

    private function notFound(SiteDocument $site, string $baseUrl): string
    {
        return '<!doctype html>' . "\n"
            . '<html lang="' . $this->e((string) $site->data['locale']) . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>Halaman tidak ditemukan — '
            . $this->e($site->name()) . '</title><link rel="stylesheet" href="assets/style.css">'
            . '<meta name="robots" content="noindex"></head><body>'
            . '<main id="main" class="sc-section sc-pad--spacious"><div class="sc-container sc-notfound">'
            . '<p class="sc-eyebrow">404</p><h1>Halaman tidak ditemukan</h1>'
            . '<p class="sc-subtitle">Periksa kembali alamatnya atau kembali ke beranda.</p>'
            . '<a class="sc-button sc-button--primary" href="index.html">Kembali ke beranda</a>'
            . '</div></main></body></html>' . "\n";
    }

    private function prepareOutput(string $outputPath, bool $force): void
    {
        if (!is_dir($outputPath) && !mkdir($outputPath, 0775, true) && !is_dir($outputPath)) {
            throw new SmileException(sprintf('Direktori output "%s" tidak dapat dibuat.', $outputPath));
        }

        if (is_file($outputPath . '/' . self::MANIFEST)) {
            return;
        }

        $entries = array_values(array_filter(scandir($outputPath) ?: [], static fn (string $entry): bool => $entry !== '.' && $entry !== '..'));

        if ($entries !== [] && !$force) {
            throw new SmileException(sprintf(
                'Direktori "%s" sudah berisi berkas yang bukan hasil Landing Studio. Gunakan --force untuk menulis di atasnya.',
                $outputPath,
            ));
        }
    }

    /**
     * @return array<string, string>
     */
    private function readManifest(string $outputPath): array
    {
        $path = $outputPath . '/' . self::MANIFEST;

        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $files = is_array($decoded) && is_array($decoded['files'] ?? null) ? $decoded['files'] : [];
        $hashes = [];

        foreach ($files as $file => $hash) {
            if (is_string($file) && is_string($hash) && $this->isSafeRelativePath($file)) {
                $hashes[$file] = $hash;
            }
        }

        return $hashes;
    }

    /**
     * @return array<string, string>
     */
    private function copyAssets(string $outputPath): array
    {
        $source = $this->project->directory() . '/assets';

        if (!is_dir($source)) {
            return [];
        }

        $copied = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $item) {
            if ($item->isLink() || !$item->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));
            $target = $outputPath . '/assets/' . $relative;
            $directory = dirname($target);

            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $directory));
            }

            if (!copy($item->getPathname(), $target)) {
                throw new SmileException(sprintf('Aset "%s" tidak dapat disalin.', $relative));
            }

            $copied['assets/' . $relative] = (string) hash_file('sha256', $target);
        }

        return $copied;
    }

    private function write(string $path, string $contents): void
    {
        $directory = dirname($path);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $directory));
        }

        $temporary = tempnam($directory, '.landing');

        if ($temporary === false || file_put_contents($temporary, $contents) === false || !rename($temporary, $path)) {
            if (is_string($temporary)) {
                @unlink($temporary);
            }

            throw new SmileException(sprintf('Berkas "%s" tidak dapat ditulis.', $path));
        }
    }

    private function absoluteUrl(string $url, string $baseUrl): string
    {
        if (preg_match('/^https?:/i', $url) === 1 || $baseUrl === '') {
            return $url;
        }

        return $baseUrl . '/' . ltrim($url, '/');
    }

    private function stylesheet(SiteDocument $site): string
    {
        $theme = $site->theme();
        $font = SiteDocument::FONTS[(string) $theme['font']] ?? SiteDocument::FONTS['system'];
        $onPrimary = $this->contrastColor((string) $theme['primary']);
        $onAccent = $this->contrastColor((string) $theme['accent']);

        return strtr((string) file_get_contents(__DIR__ . '/../resources/site.css'), [
            '{{primary}}' => (string) $theme['primary'],
            '{{accent}}' => (string) $theme['accent'],
            '{{background}}' => (string) $theme['background'],
            '{{surface}}' => (string) $theme['surface'],
            '{{text}}' => (string) $theme['text'],
            '{{radius}}' => (string) $theme['radius'],
            '{{font}}' => $font,
            '{{onPrimary}}' => $onPrimary,
            '{{onAccent}}' => $onAccent,
        ]);
    }

    private function contrastColor(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (strlen($hex) < 6) {
            return '#ffffff';
        }

        $channels = [];

        for ($index = 0; $index < 3; $index++) {
            $value = hexdec(substr($hex, $index * 2, 2)) / 255;
            $channels[] = $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance > 0.45 ? '#0b1020' : '#ffffff';
    }

    private function isSafeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_starts_with($path, '/')) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
