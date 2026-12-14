<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * The v1 section library (§52): 17 section types, each with a few layout variants.
 *
 * Field metadata doubles as the editor's property panel schema, so adding a section
 * type in one place makes it available to the CLI templates, the renderer and the editor.
 */
final class SectionLibrary
{
    /**
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     variants: list<string>,
     *     fields: list<array<string, mixed>>,
     *     defaults: array<string, mixed>
     * }>
     */
    public static function definitions(): array
    {
        return [
            'hero' => [
                'label' => 'Hero',
                'description' => 'Judul utama, subjudul, dan tombol aksi.',
                'variants' => ['centered', 'split', 'gradient'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow', 'type' => 'text'],
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'subtitle', 'label' => 'Subjudul', 'type' => 'textarea'],
                    ['key' => 'ctaLabel', 'label' => 'Label tombol utama', 'type' => 'text'],
                    ['key' => 'ctaUrl', 'label' => 'URL tombol utama', 'type' => 'url'],
                    ['key' => 'secondaryLabel', 'label' => 'Label tombol kedua', 'type' => 'text'],
                    ['key' => 'secondaryUrl', 'label' => 'URL tombol kedua', 'type' => 'url'],
                    ['key' => 'image', 'label' => 'URL gambar', 'type' => 'image'],
                    ['key' => 'imageAlt', 'label' => 'Alt gambar', 'type' => 'text'],
                ],
                'defaults' => [
                    'eyebrow' => 'Baru',
                    'title' => 'Judul yang menjual dalam satu baris',
                    'subtitle' => 'Jelaskan manfaat utama produk Anda dengan kalimat singkat dan jelas.',
                    'ctaLabel' => 'Mulai sekarang',
                    'ctaUrl' => '#kontak',
                    'secondaryLabel' => 'Pelajari lebih lanjut',
                    'secondaryUrl' => '#fitur',
                    'image' => '',
                    'imageAlt' => '',
                ],
            ],
            'features' => [
                'label' => 'Fitur',
                'description' => 'Daftar fitur atau kemampuan produk.',
                'variants' => ['grid', 'list'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow', 'type' => 'text'],
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'subtitle', 'label' => 'Subjudul', 'type' => 'textarea'],
                    ['key' => 'items', 'label' => 'Fitur', 'type' => 'repeater', 'fields' => [
                        ['key' => 'icon', 'label' => 'Ikon (check, bolt, shield, chart, clock, heart)', 'type' => 'text'],
                        ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                        ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
                    ]],
                ],
                'defaults' => [
                    'eyebrow' => 'Fitur',
                    'title' => 'Semua yang Anda butuhkan',
                    'subtitle' => 'Dirancang agar cepat dipakai, mudah dirawat, dan tetap aman.',
                    'items' => [
                        ['icon' => 'bolt', 'title' => 'Cepat', 'description' => 'Halaman ringan dengan waktu muat di bawah satu detik.'],
                        ['icon' => 'shield', 'title' => 'Aman', 'description' => 'Validasi berlapis dan output yang selalu di-escape.'],
                        ['icon' => 'chart', 'title' => 'Terukur', 'description' => 'Struktur konten yang siap untuk analitik dan SEO.'],
                    ],
                ],
            ],
            'benefits' => [
                'label' => 'Manfaat',
                'description' => 'Manfaat yang dirasakan pengguna, dengan angka pendukung.',
                'variants' => ['split', 'cards'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'text', 'label' => 'Teks', 'type' => 'textarea'],
                    ['key' => 'image', 'label' => 'URL gambar', 'type' => 'image'],
                    ['key' => 'imageAlt', 'label' => 'Alt gambar', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Poin manfaat', 'type' => 'repeater', 'fields' => [
                        ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                        ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Lebih sedikit pekerjaan, lebih banyak hasil',
                    'text' => 'Otomatiskan bagian yang berulang dan fokus pada hal yang benar-benar penting.',
                    'image' => '',
                    'imageAlt' => '',
                    'items' => [
                        ['title' => 'Hemat waktu', 'description' => 'Kurangi pekerjaan manual yang memakan waktu.'],
                        ['title' => 'Kurangi kesalahan', 'description' => 'Alur yang konsisten mencegah salah input.'],
                    ],
                ],
            ],
            'stats' => [
                'label' => 'Statistik',
                'description' => 'Angka pencapaian dalam grid ringkas.',
                'variants' => ['inline', 'cards'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Angka', 'type' => 'repeater', 'fields' => [
                        ['key' => 'value', 'label' => 'Nilai', 'type' => 'text'],
                        ['key' => 'label', 'label' => 'Keterangan', 'type' => 'text'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Dipercaya oleh tim yang tumbuh',
                    'items' => [
                        ['value' => '12.000+', 'label' => 'pengguna aktif'],
                        ['value' => '99,9%', 'label' => 'waktu aktif'],
                        ['value' => '4,9/5', 'label' => 'rating pengguna'],
                    ],
                ],
            ],
            'logos' => [
                'label' => 'Logo cloud',
                'description' => 'Logo klien atau partner dalam satu baris.',
                'variants' => ['row', 'grid'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Logo', 'type' => 'repeater', 'fields' => [
                        ['key' => 'name', 'label' => 'Nama', 'type' => 'text'],
                        ['key' => 'image', 'label' => 'URL gambar', 'type' => 'image'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Dipakai oleh tim di berbagai industri',
                    'items' => [
                        ['name' => 'Nusantara', 'image' => ''],
                        ['name' => 'CakLogik', 'image' => ''],
                        ['name' => 'SmileBiz', 'image' => ''],
                        ['name' => 'JagoTKA', 'image' => ''],
                    ],
                ],
            ],
            'testimonials' => [
                'label' => 'Testimoni',
                'description' => 'Kutipan pelanggan dengan nama dan jabatan.',
                'variants' => ['cards', 'quote'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Testimoni', 'type' => 'repeater', 'fields' => [
                        ['key' => 'quote', 'label' => 'Kutipan', 'type' => 'textarea'],
                        ['key' => 'name', 'label' => 'Nama', 'type' => 'text'],
                        ['key' => 'role', 'label' => 'Jabatan', 'type' => 'text'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Kata mereka yang sudah mencoba',
                    'items' => [
                        ['quote' => 'Proses yang tadinya berhari-hari sekarang selesai dalam satu sore.', 'name' => 'Rani', 'role' => 'Operasional, SmileBiz'],
                        ['quote' => 'Tim kami langsung paham cara memakainya tanpa pelatihan panjang.', 'name' => 'Bagas', 'role' => 'Founder, CakLogik'],
                    ],
                ],
            ],
            'pricing' => [
                'label' => 'Harga',
                'description' => 'Paket harga dengan daftar fitur dan CTA.',
                'variants' => ['cards', 'compact'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow', 'type' => 'text'],
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'subtitle', 'label' => 'Subjudul', 'type' => 'textarea'],
                    ['key' => 'plans', 'label' => 'Paket', 'type' => 'repeater', 'fields' => [
                        ['key' => 'name', 'label' => 'Nama paket', 'type' => 'text'],
                        ['key' => 'price', 'label' => 'Harga', 'type' => 'text'],
                        ['key' => 'period', 'label' => 'Periode', 'type' => 'text'],
                        ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'text'],
                        ['key' => 'features', 'label' => 'Fitur (satu per baris)', 'type' => 'lines'],
                        ['key' => 'ctaLabel', 'label' => 'Label tombol', 'type' => 'text'],
                        ['key' => 'ctaUrl', 'label' => 'URL tombol', 'type' => 'url'],
                        ['key' => 'featured', 'label' => 'Sorot paket ini', 'type' => 'boolean'],
                    ]],
                ],
                'defaults' => [
                    'eyebrow' => 'Harga',
                    'title' => 'Harga sederhana, tanpa kejutan',
                    'subtitle' => 'Mulai gratis, tingkatkan saat tim Anda bertumbuh.',
                    'plans' => [
                        ['name' => 'Gratis', 'price' => 'Rp0', 'period' => '/bulan', 'description' => 'Untuk mencoba.', 'features' => ['1 situs', 'SSL', 'Dukungan email'], 'ctaLabel' => 'Mulai gratis', 'ctaUrl' => '#kontak', 'featured' => false],
                        ['name' => 'Pro', 'price' => 'Rp99rb', 'period' => '/bulan', 'description' => 'Untuk tim kecil.', 'features' => ['10 situs', 'Domain kustom', 'Prioritas dukungan'], 'ctaLabel' => 'Pilih Pro', 'ctaUrl' => '#kontak', 'featured' => true],
                    ],
                ],
            ],
            'comparison' => [
                'label' => 'Perbandingan',
                'description' => 'Tabel perbandingan paket atau produk.',
                'variants' => ['table'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'columns', 'label' => 'Kolom (satu per baris)', 'type' => 'lines'],
                    ['key' => 'rows', 'label' => 'Baris', 'type' => 'repeater', 'fields' => [
                        ['key' => 'label', 'label' => 'Label', 'type' => 'text'],
                        ['key' => 'values', 'label' => 'Nilai (satu per baris, urut kolom)', 'type' => 'lines'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Bandingkan paket',
                    'columns' => ['Fitur', 'Gratis', 'Pro'],
                    'rows' => [
                        ['label' => 'Jumlah situs', 'values' => ['1', '10']],
                        ['label' => 'Domain kustom', 'values' => ['Tidak', 'Ya']],
                        ['label' => 'Dukungan prioritas', 'values' => ['Tidak', 'Ya']],
                    ],
                ],
            ],
            'gallery' => [
                'label' => 'Galeri',
                'description' => 'Grid gambar dengan alt text wajib.',
                'variants' => ['grid', 'masonry'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Gambar', 'type' => 'repeater', 'fields' => [
                        ['key' => 'image', 'label' => 'URL gambar', 'type' => 'image'],
                        ['key' => 'alt', 'label' => 'Alt text', 'type' => 'text'],
                        ['key' => 'caption', 'label' => 'Keterangan', 'type' => 'text'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Galeri',
                    'items' => [
                        ['image' => '', 'alt' => 'Contoh karya pertama', 'caption' => 'Contoh karya'],
                    ],
                ],
            ],
            'video' => [
                'label' => 'Video',
                'description' => 'Sematan video YouTube/Vimeo yang responsif.',
                'variants' => ['wide', 'narrow'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'embedUrl', 'label' => 'URL sematan (YouTube/Vimeo embed)', 'type' => 'url'],
                    ['key' => 'caption', 'label' => 'Keterangan', 'type' => 'text'],
                ],
                'defaults' => [
                    'title' => 'Lihat cara kerjanya',
                    'embedUrl' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                    'caption' => '',
                ],
            ],
            'team' => [
                'label' => 'Tim',
                'description' => 'Profil anggota tim.',
                'variants' => ['grid', 'compact'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Anggota', 'type' => 'repeater', 'fields' => [
                        ['key' => 'name', 'label' => 'Nama', 'type' => 'text'],
                        ['key' => 'role', 'label' => 'Jabatan', 'type' => 'text'],
                        ['key' => 'image', 'label' => 'URL foto', 'type' => 'image'],
                        ['key' => 'alt', 'label' => 'Alt foto', 'type' => 'text'],
                        ['key' => 'bio', 'label' => 'Bio singkat', 'type' => 'textarea'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Tim di balik layar',
                    'items' => [
                        ['name' => 'Nama Anggota', 'role' => 'Peran', 'image' => '', 'alt' => '', 'bio' => 'Satu kalimat tentang pengalaman.'],
                    ],
                ],
            ],
            'partners' => [
                'label' => 'Partner',
                'description' => 'Daftar partner atau mitra.',
                'variants' => ['row', 'grid'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Partner', 'type' => 'repeater', 'fields' => [
                        ['key' => 'name', 'label' => 'Nama', 'type' => 'text'],
                        ['key' => 'url', 'label' => 'URL', 'type' => 'url'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Partner kami',
                    'items' => [
                        ['name' => 'Partner A', 'url' => '#'],
                        ['name' => 'Partner B', 'url' => '#'],
                    ],
                ],
            ],
            'faq' => [
                'label' => 'FAQ',
                'description' => 'Pertanyaan yang sering diajukan.',
                'variants' => ['list', 'two-columns'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'items', 'label' => 'Pertanyaan', 'type' => 'repeater', 'fields' => [
                        ['key' => 'question', 'label' => 'Pertanyaan', 'type' => 'text'],
                        ['key' => 'answer', 'label' => 'Jawaban', 'type' => 'textarea'],
                    ]],
                ],
                'defaults' => [
                    'title' => 'Pertanyaan yang sering diajukan',
                    'items' => [
                        ['question' => 'Apakah perlu kartu kredit?', 'answer' => 'Tidak. Paket gratis bisa dipakai tanpa kartu kredit.'],
                        ['question' => 'Bisa berhenti kapan saja?', 'answer' => 'Ya, langganan dapat dibatalkan kapan saja.'],
                    ],
                ],
            ],
            'contact' => [
                'label' => 'Kontak',
                'description' => 'Email, WhatsApp, dan alamat.',
                'variants' => ['split', 'centered'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'text', 'label' => 'Teks', 'type' => 'textarea'],
                    ['key' => 'email', 'label' => 'Email', 'type' => 'text'],
                    ['key' => 'whatsapp', 'label' => 'Nomor WhatsApp (62...)', 'type' => 'text'],
                    ['key' => 'whatsappMessage', 'label' => 'Pesan WhatsApp', 'type' => 'text'],
                    ['key' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
                ],
                'defaults' => [
                    'title' => 'Mari bicara',
                    'text' => 'Ceritakan kebutuhan Anda, kami balas dalam satu hari kerja.',
                    'email' => 'halo@contoh.test',
                    'whatsapp' => '',
                    'whatsappMessage' => 'Halo, saya ingin bertanya.',
                    'address' => '',
                ],
            ],
            'newsletter' => [
                'label' => 'Newsletter',
                'description' => 'Form pendaftaran email (action eksternal).',
                'variants' => ['banner', 'inline'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'text', 'label' => 'Teks', 'type' => 'textarea'],
                    ['key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text'],
                    ['key' => 'action', 'label' => 'URL action form', 'type' => 'url'],
                    ['key' => 'buttonLabel', 'label' => 'Label tombol', 'type' => 'text'],
                    ['key' => 'note', 'label' => 'Catatan kecil', 'type' => 'text'],
                ],
                'defaults' => [
                    'title' => 'Dapatkan kabar terbaru',
                    'text' => 'Satu email per bulan, tanpa spam.',
                    'placeholder' => 'email@contoh.test',
                    'action' => '',
                    'buttonLabel' => 'Berlangganan',
                    'note' => 'Kami tidak membagikan alamat email Anda.',
                ],
            ],
            'cta' => [
                'label' => 'CTA',
                'description' => 'Ajakan bertindak besar di akhir halaman.',
                'variants' => ['centered', 'banner'],
                'fields' => [
                    ['key' => 'title', 'label' => 'Judul', 'type' => 'text'],
                    ['key' => 'text', 'label' => 'Teks', 'type' => 'textarea'],
                    ['key' => 'label', 'label' => 'Label tombol', 'type' => 'text'],
                    ['key' => 'url', 'label' => 'URL tombol', 'type' => 'url'],
                ],
                'defaults' => [
                    'title' => 'Siap memulai?',
                    'text' => 'Buat akun gratis dan lihat sendiri bedanya.',
                    'label' => 'Mulai gratis',
                    'url' => '#kontak',
                ],
            ],
            'footer' => [
                'label' => 'Footer',
                'description' => 'Penutup halaman dengan tautan dan hak cipta.',
                'variants' => ['columns', 'simple'],
                'fields' => [
                    ['key' => 'text', 'label' => 'Teks', 'type' => 'textarea'],
                    ['key' => 'links', 'label' => 'Tautan', 'type' => 'repeater', 'fields' => [
                        ['key' => 'label', 'label' => 'Label', 'type' => 'text'],
                        ['key' => 'url', 'label' => 'URL', 'type' => 'url'],
                    ]],
                    ['key' => 'copyright', 'label' => 'Hak cipta', 'type' => 'text'],
                ],
                'defaults' => [
                    'text' => 'Dibangun dengan SmileCore Landing Studio.',
                    'links' => [
                        ['label' => 'Beranda', 'url' => './'],
                    ],
                    'copyright' => '',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    public static function make(string $type, ?string $variant = null, array $content = []): array
    {
        $definition = self::definition($type);
        $defaults = $definition['defaults'];

        foreach ($defaults as $key => $default) {
            if (array_key_exists($key, $content)) {
                $defaults[$key] = $content[$key];
            }
        }

        return [
            'id' => self::id(),
            'type' => $type,
            'variant' => self::variant($type, $variant),
            'visible' => true,
            'content' => self::normalizeContent($type, $defaults),
            'style' => self::normalizeStyle([]),
        ];
    }

    /**
     * @param array<string, mixed> $section
     * @return array<string, mixed>
     */
    public static function normalize(array $section): array
    {
        $type = (string) ($section['type'] ?? '');

        if (!isset(self::definitions()[$type])) {
            throw new SmileException(sprintf(
                'Tipe section "%s" tidak dikenal. Pilihan: %s.',
                $type,
                implode(', ', self::types()),
            ));
        }

        $content = $section['content'] ?? [];

        if (!is_array($content)) {
            $content = [];
        }

        $style = $section['style'] ?? [];

        if (!is_array($style)) {
            $style = [];
        }

        return [
            'id' => preg_match('/^[a-z0-9]{6,16}$/', (string) ($section['id'] ?? '')) === 1
                ? (string) $section['id']
                : self::id(),
            'type' => $type,
            'variant' => self::variant($type, isset($section['variant']) ? (string) $section['variant'] : null),
            'visible' => (bool) ($section['visible'] ?? true),
            'content' => self::normalizeContent($type, $content),
            'style' => self::normalizeStyle($style),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function definition(string $type): array
    {
        $definitions = self::definitions();

        if (!isset($definitions[$type])) {
            throw new SmileException(sprintf('Tipe section "%s" tidak dikenal.', $type));
        }

        return $definitions[$type];
    }

    public static function variant(string $type, ?string $variant): string
    {
        $variants = self::definition($type)['variants'];

        return is_string($variant) && in_array($variant, $variants, true) ? $variant : $variants[0];
    }

    public static function id(): string
    {
        return substr(bin2hex(random_bytes(5)), 0, 8);
    }

    /**
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    private static function normalizeContent(string $type, array $content): array
    {
        $definition = self::definition($type);
        $normalized = [];

        foreach ($definition['fields'] as $field) {
            /** @var array<string, mixed> $field */
            $key = (string) $field['key'];
            $fieldType = (string) ($field['type'] ?? 'text');
            $value = $content[$key] ?? $definition['defaults'][$key] ?? ($fieldType === 'repeater' ? [] : '');

            if ($fieldType === 'repeater') {
                $normalized[$key] = self::normalizeRepeater($field, $value);
            } elseif ($fieldType === 'lines') {
                $normalized[$key] = self::normalizeLines($value);
            } elseif ($fieldType === 'boolean') {
                $normalized[$key] = (bool) $value;
            } elseif ($fieldType === 'number') {
                $normalized[$key] = is_numeric($value) ? (float) $value : 0.0;
            } elseif (is_scalar($value)) {
                $normalized[$key] = trim((string) $value);
            } else {
                $normalized[$key] = '';
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $field
     * @return list<array<string, mixed>>
     */
    private static function normalizeRepeater(array $field, mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = [];
        /** @var list<array<string, mixed>> $itemFields */
        $itemFields = is_array($field['fields'] ?? null) ? array_values($field['fields']) : [];

        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }

            $normalized = [];

            foreach ($itemFields as $itemField) {
                /** @var array<string, mixed> $itemField */
                $key = (string) $itemField['key'];
                $itemType = (string) ($itemField['type'] ?? 'text');
                $raw = $item[$key] ?? '';

                if ($itemType === 'lines') {
                    $normalized[$key] = self::normalizeLines($raw);
                } elseif ($itemType === 'boolean') {
                    $normalized[$key] = (bool) $raw;
                } elseif (is_scalar($raw)) {
                    $normalized[$key] = trim((string) $raw);
                } else {
                    $normalized[$key] = '';
                }
            }

            $items[] = $normalized;
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    private static function normalizeLines(mixed $value): array
    {
        if (is_string($value)) {
            $value = preg_split('/\R/', $value) ?: [];
        }

        if (!is_array($value)) {
            return [];
        }

        $lines = [];

        foreach ($value as $line) {
            if (is_scalar($line) && trim((string) $line) !== '') {
                $lines[] = trim((string) $line);
            }
        }

        return $lines;
    }

    /**
     * @param array<string, mixed> $style
     * @return array{background: string, text: string, padding: string, align: string}
     */
    private static function normalizeStyle(array $style): array
    {
        $background = (string) ($style['background'] ?? '');
        $text = (string) ($style['text'] ?? '');
        $padding = (string) ($style['padding'] ?? 'normal');
        $align = (string) ($style['align'] ?? '');

        return [
            'background' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $background) === 1 ? strtolower($background) : '',
            'text' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $text) === 1 ? strtolower($text) : '',
            'padding' => in_array($padding, ['compact', 'normal', 'spacious'], true) ? $padding : 'normal',
            'align' => in_array($align, ['left', 'center'], true) ? $align : '',
        ];
    }
}
