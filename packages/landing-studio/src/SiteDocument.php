<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * `landing/site.json` is the single source of truth for a Landing Studio site.
 *
 * The document is validated on every load and save so the CLI, the builder and the
 * section editor cannot drift apart. Unknown section types and malformed slugs are
 * rejected instead of silently rendering a broken page.
 */
final class SiteDocument
{
    public const FILE = 'site.json';

    public const THEME_DEFAULTS = [
        'primary' => '#2563eb',
        'accent' => '#0ea5e9',
        'background' => '#ffffff',
        'surface' => '#f8fafc',
        'text' => '#0f172a',
        'radius' => '18px',
        'font' => 'system',
    ];

    public const FONTS = [
        'system' => "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
        'serif' => "Georgia, 'Times New Roman', serif",
        'mono' => "ui-monospace, SFMono-Regular, Menlo, monospace",
    ];

    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        public readonly string $path,
        public readonly array $data,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, string $path = ''): self
    {
        return new self($path, self::validate($data));
    }

    public static function load(string $path): self
    {
        if (!is_file($path)) {
            throw new SmileException(sprintf(
                'Situs Landing Studio belum ada di "%s". Jalankan: php smile make:landing <Nama>',
                $path,
            ));
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (!is_array($decoded)) {
            throw new SmileException(sprintf('Berkas "%s" bukan JSON objek yang valid.', $path));
        }

        return self::fromArray($decoded, $path);
    }

    public static function create(string $name, string $template = 'blank', string $baseUrl = ''): self
    {
        $data = [
            'version' => 1,
            'name' => $name,
            'slug' => self::slugify($name),
            'description' => '',
            'baseUrl' => $baseUrl,
            'locale' => 'id',
            'theme' => self::THEME_DEFAULTS,
            'pages' => Templates::pages($template, $name),
            'updatedAt' => gmdate('c'),
        ];

        return new self('', self::validate($data));
    }

    public function save(): void
    {
        if ($this->path === '') {
            throw new SmileException('Dokumen situs tidak memiliki path untuk disimpan.');
        }

        $directory = dirname($this->path);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new SmileException(sprintf('Direktori "%s" tidak dapat dibuat.', $directory));
        }

        $json = (string) json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $temporary = tempnam($directory, '.landing');

        if ($temporary === false || file_put_contents($temporary, $json . "\n") === false || !rename($temporary, $this->path)) {
            if (is_string($temporary)) {
                @unlink($temporary);
            }

            throw new SmileException(sprintf('Berkas "%s" tidak dapat ditulis.', $this->path));
        }
    }

    /**
     * Saves a new document after validation, e.g. from the editor API.
     *
     * @param array<string, mixed> $data
     */
    public function replaceWith(array $data): self
    {
        $replacement = new self($this->path, self::validate($data));
        $replacement->save();

        return $replacement;
    }

    public function name(): string
    {
        return (string) $this->data['name'];
    }

    public function slug(): string
    {
        return (string) $this->data['slug'];
    }

    public function baseUrl(): string
    {
        return (string) $this->data['baseUrl'];
    }

    /**
     * @return array<string, mixed>
     */
    public function theme(): array
    {
        /** @var array<string, mixed> $theme */
        $theme = $this->data['theme'];

        return $theme;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pages(): array
    {
        /** @var list<array<string, mixed>> $pages */
        $pages = $this->data['pages'];

        return $pages;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function page(string $slug): ?array
    {
        foreach ($this->pages() as $page) {
            if ((string) $page['slug'] === $slug) {
                return $page;
            }
        }

        return null;
    }

    public function hasPage(string $slug): bool
    {
        return $this->page($slug) !== null;
    }

    /**
     * @param array<string, mixed> $page
     */
    public function withPage(array $page): self
    {
        $data = $this->data;
        /** @var list<array<string, mixed>> $pages */
        $pages = $data['pages'];
        $pages[] = $page;
        $data['pages'] = $pages;
        $data['updatedAt'] = gmdate('c');

        return new self($this->path, self::validate($data));
    }

    public static function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');

        return $value === '' ? 'situs' : $value;
    }

    public static function pageFileName(string $slug): string
    {
        return $slug === '' ? 'index.html' : $slug . '.html';
    }

    public static function pageUrl(string $baseUrl, string $slug): string
    {
        $baseUrl = rtrim($baseUrl, '/');

        if ($slug === '') {
            return $baseUrl === '' ? './' : $baseUrl . '/';
        }

        return ($baseUrl === '' ? '' : $baseUrl . '/') . $slug . '.html';
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function validate(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw new SmileException('Nama situs wajib diisi.');
        }

        $baseUrl = rtrim(trim((string) ($data['baseUrl'] ?? '')), '/');

        if ($baseUrl !== '') {
            $scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));

            if (!in_array($scheme, ['http', 'https'], true) || filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
                throw new SmileException('baseUrl harus URL http(s) yang valid, mis. https://contoh.test.');
            }
        }

        $theme = self::THEME_DEFAULTS;

        if (isset($data['theme']) && is_array($data['theme'])) {
            /** @var array<string, mixed> $incomingTheme */
            $incomingTheme = $data['theme'];

            foreach (['primary', 'accent', 'background', 'surface', 'text'] as $color) {
                $value = $incomingTheme[$color] ?? null;

                if (is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1) {
                    $theme[$color] = strtolower($value);
                }
            }

            $radius = $incomingTheme['radius'] ?? null;

            if (is_string($radius) && preg_match('/^(0|[0-9]{1,3})(px|rem|em|%)$/', $radius) === 1) {
                $theme['radius'] = $radius;
            }

            $font = $incomingTheme['font'] ?? null;

            if (is_string($font) && isset(self::FONTS[$font])) {
                $theme['font'] = $font;
            }
        }

        $pagesIn = $data['pages'] ?? null;

        if (!is_array($pagesIn) || $pagesIn === []) {
            throw new SmileException('Situs harus memiliki minimal satu halaman.');
        }

        $pages = [];
        $slugs = [];
        $sectionIds = [];

        foreach ($pagesIn as $page) {
            if (!is_array($page)) {
                throw new SmileException('Setiap halaman harus berupa objek.');
            }

            /** @var array<string, mixed> $page */
            $title = trim((string) ($page['title'] ?? ''));

            if ($title === '') {
                throw new SmileException('Judul halaman wajib diisi.');
            }

            $slug = strtolower(trim((string) ($page['slug'] ?? '')));

            if ($slug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                throw new SmileException(sprintf('Slug halaman "%s" tidak valid (gunakan huruf kecil, angka, tanda hubung).', $slug));
            }

            if (isset($slugs[$slug])) {
                throw new SmileException(sprintf('Slug halaman "%s" dipakai lebih dari sekali.', $slug));
            }

            $slugs[$slug] = true;

            $seoIn = $page['seo'] ?? [];
            $seoIn = is_array($seoIn) ? $seoIn : [];
            $seo = [
                'title' => trim((string) ($seoIn['title'] ?? '')),
                'description' => trim((string) ($seoIn['description'] ?? '')),
                'image' => trim((string) ($seoIn['image'] ?? '')),
                'noindex' => (bool) ($seoIn['noindex'] ?? false),
            ];

            $sectionsIn = $page['sections'] ?? [];

            if (!is_array($sectionsIn)) {
                throw new SmileException(sprintf('Sections halaman "%s" harus berupa daftar.', $title));
            }

            $sections = [];

            foreach ($sectionsIn as $section) {
                if (!is_array($section)) {
                    continue;
                }

                $normalized = SectionLibrary::normalize($section);

                if (isset($sectionIds[$normalized['id']])) {
                    $normalized['id'] = SectionLibrary::id();
                }

                $sectionIds[$normalized['id']] = true;
                $sections[] = $normalized;
            }

            $pages[] = [
                'title' => $title,
                'slug' => $slug,
                'nav' => (bool) ($page['nav'] ?? true),
                'seo' => $seo,
                'sections' => $sections,
            ];
        }

        if (!isset($slugs[''])) {
            throw new SmileException('Situs harus memiliki halaman beranda dengan slug kosong.');
        }

        return [
            'version' => 1,
            'name' => $name,
            'slug' => trim((string) ($data['slug'] ?? '')) !== ''
                ? self::slugify((string) $data['slug'])
                : self::slugify($name),
            'description' => trim((string) ($data['description'] ?? '')),
            'baseUrl' => $baseUrl,
            'locale' => preg_match('/^[a-z]{2}(?:-[A-Z]{2})?$/', (string) ($data['locale'] ?? 'id')) === 1
                ? (string) ($data['locale'] ?? 'id')
                : 'id',
            'theme' => $theme,
            'pages' => $pages,
            'updatedAt' => (string) ($data['updatedAt'] ?? gmdate('c')),
        ];
    }
}
