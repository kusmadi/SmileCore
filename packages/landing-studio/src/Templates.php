<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * The nine `make:landing` templates from blueprint §51. Every template is ordinary
 * section data, so a developer keeps full control after generation.
 */
final class Templates
{
    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return ['saas', 'education', 'business', 'company', 'portfolio', 'event', 'campaign', 'coming-soon', 'blank'];
    }

    public static function resolve(string $template): string
    {
        $aliases = [
            'company-profile' => 'company',
            'product' => 'saas',
            'product-campaign' => 'campaign',
            'event-registration' => 'event',
            'portfolio-site' => 'portfolio',
        ];

        $template = strtolower(trim($template));
        $template = $aliases[$template] ?? $template;

        if (!in_array($template, self::names(), true)) {
            throw new SmileException(sprintf(
                'Template "%s" tidak dikenal. Pilihan: %s.',
                $template,
                implode(', ', self::names()),
            ));
        }

        return $template;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function pages(string $template, string $siteName): array
    {
        $template = self::resolve($template);

        return match ($template) {
            'saas' => self::saas($siteName),
            'education' => self::education($siteName),
            'business' => self::business($siteName),
            'company' => self::company($siteName),
            'portfolio' => self::portfolio($siteName),
            'event' => self::event($siteName),
            'campaign' => self::campaign($siteName),
            'coming-soon' => self::comingSoon($siteName),
            default => [
                self::page('Beranda', '', [], ''),
            ],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function saas(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'gradient', [
                    'eyebrow' => 'Platform all-in-one',
                    'title' => $site . ' membantu tim Anda bergerak lebih cepat',
                    'subtitle' => 'Kelola pelanggan, pekerjaan, dan laporan dalam satu tempat yang mudah dipakai.',
                    'ctaLabel' => 'Coba gratis',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => 'Lihat harga',
                    'secondaryUrl' => 'pricing.html',
                ]),
                self::section('logos', 'row', ['title' => 'Dipakai oleh tim yang tumbuh']),
                self::section('features', 'grid', ['eyebrow' => 'Fitur', 'title' => 'Semua yang dibutuhkan untuk bekerja', 'subtitle' => 'Tanpa integrasi rumit, tanpa biaya tersembunyi.']),
                self::section('benefits', 'split', ['title' => 'Lebih sedikit pekerjaan manual', 'text' => 'Otomatiskan alur berulang dan biarkan tim fokus pada pelanggan.']),
                self::section('stats', 'inline', []),
                self::section('testimonials', 'cards', []),
                self::section('pricing', 'cards', ['subtitle' => 'Mulai gratis. Tingkatkan saat tim bertumbuh.']),
                self::section('faq', 'list', []),
                self::section('cta', 'banner', []),
            ], $site . ' — platform untuk tim yang ingin bergerak lebih cepat.'),
            self::page('Harga', 'pricing', [
                self::section('hero', 'centered', [
                    'eyebrow' => 'Harga',
                    'title' => 'Harga yang tumbuh bersama Anda',
                    'subtitle' => 'Tanpa biaya tersembunyi. Batalkan kapan saja.',
                    'ctaLabel' => 'Mulai gratis',
                    'ctaUrl' => 'index.html#kontak',
                    'secondaryLabel' => '',
                ]),
                self::section('pricing', 'cards', []),
                self::section('comparison', 'table', []),
                self::section('faq', 'two-columns', []),
                self::section('cta', 'centered', []),
            ], 'Harga ' . $site . ': paket gratis dan pro tanpa biaya tersembunyi.'),
            self::page('Tentang', 'about', [
                self::section('hero', 'split', [
                    'eyebrow' => 'Tentang kami',
                    'title' => 'Kami membangun alat yang benar-benar dipakai',
                    'subtitle' => 'Berawal dari masalah nyata di lapangan, lalu disederhanakan sampai mudah.',
                    'ctaLabel' => 'Hubungi kami',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => '',
                ]),
                self::section('benefits', 'cards', ['title' => 'Nilai yang kami pegang', 'text' => 'Tiga prinsip yang menentukan setiap keputusan produk.']),
                self::section('stats', 'cards', []),
                self::section('team', 'grid', []),
                self::section('cta', 'banner', []),
            ], 'Tentang ' . $site . ': tim dan nilai di balik produk.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', [
                    'eyebrow' => 'Kontak',
                    'title' => 'Ada pertanyaan?',
                    'subtitle' => 'Kami biasanya membalas dalam satu hari kerja.',
                    'ctaLabel' => '',
                    'ctaUrl' => '',
                    'secondaryLabel' => '',
                ]),
                self::section('contact', 'split', []),
                self::section('faq', 'list', ['title' => 'Sebelum menghubungi kami']),
            ], 'Hubungi ' . $site . ' untuk pertanyaan, demo, atau kerja sama.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function education(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'split', [
                    'eyebrow' => 'Pendidikan',
                    'title' => 'Belajar dengan cara yang menyenangkan',
                    'subtitle' => 'Program terstruktur, guru berpengalaman, dan laporan perkembangan yang jelas untuk orang tua.',
                    'ctaLabel' => 'Daftar sekarang',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => 'Lihat program',
                    'secondaryUrl' => 'programs.html',
                ]),
                self::section('features', 'grid', [
                    'eyebrow' => 'Program',
                    'title' => 'Kelas sesuai kebutuhan siswa',
                    'subtitle' => 'Dari persiapan ujian sampai penguatan materi sekolah.',
                ]),
                self::section('stats', 'inline', []),
                self::section('benefits', 'split', ['title' => 'Kemajuan yang bisa dilihat', 'text' => 'Setiap sesi punya catatan, dan setiap bulan ada laporan untuk orang tua.']),
                self::section('testimonials', 'cards', []),
                self::section('faq', 'list', []),
                self::section('cta', 'banner', ['title' => 'Siap mencoba kelas percobaan?', 'text' => 'Daftar kelas percobaan gratis minggu ini.', 'label' => 'Daftar kelas percobaan', 'url' => 'contact.html']),
            ], $site . ' — program belajar terstruktur untuk siswa SD, SMP, dan SMA.'),
            self::page('Program', 'programs', [
                self::section('hero', 'centered', [
                    'eyebrow' => 'Program',
                    'title' => 'Pilih program yang tepat',
                    'subtitle' => 'Semua program tersedia online dan tatap muka.',
                    'ctaLabel' => 'Konsultasi gratis',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => '',
                ]),
                self::section('features', 'grid', [
                    'title' => 'Program unggulan',
                    'items' => [
                        ['icon' => 'chart', 'title' => 'Persiapan Ujian', 'description' => 'Latihan soal, pembahasan, dan simulasi ujian.'],
                        ['icon' => 'bolt', 'title' => 'Penguatan Materi', 'description' => 'Menyusul materi sekolah yang belum dipahami.'],
                        ['icon' => 'heart', 'title' => 'Kelas Kecil', 'description' => 'Maksimal enam siswa agar perhatian merata.'],
                    ],
                ]),
                self::section('pricing', 'cards', ['title' => 'Biaya program', 'subtitle' => 'Bayar per bulan, tanpa biaya pendaftaran.']),
                self::section('cta', 'centered', []),
            ], 'Program belajar ' . $site . ' untuk SD, SMP, dan SMA.'),
            self::page('Tentang', 'about', [
                self::section('hero', 'centered', [
                    'title' => 'Guru yang peduli pada proses',
                    'subtitle' => 'Kami percaya setiap siswa bisa berkembang dengan pendampingan yang tepat.',
                ]),
                self::section('team', 'grid', ['title' => 'Tim pengajar']),
                self::section('stats', 'cards', []),
                self::section('cta', 'banner', []),
            ], 'Mengenal tim pengajar dan pendekatan belajar ' . $site . '.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', [
                    'eyebrow' => 'Kontak',
                    'title' => 'Daftar atau bertanya',
                    'subtitle' => 'Isi data lewat WhatsApp atau email, kami akan menghubungi Anda.',
                ]),
                self::section('contact', 'split', []),
                self::section('faq', 'two-columns', []),
            ], 'Pendaftaran dan pertanyaan tentang program ' . $site . '.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function business(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'centered', [
                    'eyebrow' => 'Solusi bisnis',
                    'title' => 'Bantu bisnis Anda tumbuh dengan sistem yang rapi',
                    'subtitle' => 'Konsultasi, implementasi, dan pendampingan untuk UMKM dan perusahaan.',
                    'ctaLabel' => 'Jadwalkan konsultasi',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => 'Lihat layanan',
                    'secondaryUrl' => 'services.html',
                ]),
                self::section('logos', 'row', []),
                self::section('features', 'grid', ['eyebrow' => 'Layanan', 'title' => 'Dari strategi sampai eksekusi']),
                self::section('benefits', 'split', []),
                self::section('stats', 'inline', []),
                self::section('testimonials', 'quote', []),
                self::section('cta', 'banner', []),
            ], $site . ' — konsultasi dan sistem untuk pertumbuhan bisnis.'),
            self::page('Layanan', 'services', [
                self::section('hero', 'split', [
                    'eyebrow' => 'Layanan',
                    'title' => 'Layanan yang disesuaikan dengan tahap bisnis',
                    'subtitle' => 'Mulai dari audit sederhana sampai pendampingan penuh.',
                ]),
                self::section('features', 'list', ['title' => 'Apa yang kami kerjakan']),
                self::section('comparison', 'table', ['title' => 'Paket pendampingan']),
                self::section('faq', 'list', []),
                self::section('cta', 'banner', []),
            ], 'Layanan konsultasi dan implementasi ' . $site . '.'),
            self::page('Tentang', 'about', [
                self::section('hero', 'centered', ['title' => 'Partner yang ikut bertanggung jawab', 'subtitle' => 'Kami tidak berhenti di presentasi; kami membantu sampai sistem berjalan.']),
                self::section('benefits', 'cards', []),
                self::section('team', 'grid', []),
                self::section('cta', 'centered', []),
            ], 'Tentang ' . $site . ' dan cara kami bekerja.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', ['title' => 'Mulai dari percakapan singkat', 'subtitle' => 'Ceritakan tantangan bisnis Anda.']),
                self::section('contact', 'split', []),
            ], 'Hubungi ' . $site . ' untuk konsultasi bisnis.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function company(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'gradient', [
                    'eyebrow' => 'Profil perusahaan',
                    'title' => $site,
                    'subtitle' => 'Berkarya sejak 2015 untuk kebutuhan industri dan masyarakat.',
                    'ctaLabel' => 'Tentang kami',
                    'ctaUrl' => 'about.html',
                    'secondaryLabel' => 'Hubungi kami',
                    'secondaryUrl' => 'contact.html',
                ]),
                self::section('stats', 'inline', []),
                self::section('features', 'grid', ['title' => 'Bidang usaha']),
                self::section('benefits', 'split', ['title' => 'Komitmen pada kualitas', 'text' => 'Standar kerja yang konsisten di setiap proyek.']),
                self::section('partners', 'row', []),
                self::section('cta', 'banner', []),
            ], $site . ' — profil perusahaan, bidang usaha, dan kontak.'),
            self::page('Tentang', 'about', [
                self::section('hero', 'split', ['eyebrow' => 'Tentang', 'title' => 'Perjalanan dan nilai perusahaan', 'subtitle' => 'Dibangun bertahap dengan fokus pada kepercayaan.']),
                self::section('benefits', 'cards', []),
                self::section('team', 'grid', []),
                self::section('cta', 'centered', []),
            ], 'Sejarah, visi, dan nilai ' . $site . '.'),
            self::page('Bidang Usaha', 'services', [
                self::section('hero', 'centered', ['title' => 'Bidang usaha', 'subtitle' => 'Layanan yang kami sediakan untuk klien.']),
                self::section('features', 'list', []),
                self::section('gallery', 'grid', ['title' => 'Dokumentasi kegiatan']),
            ], 'Bidang usaha dan layanan ' . $site . '.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', ['title' => 'Hubungi kantor kami', 'subtitle' => 'Kami terbuka untuk kerja sama dan kunjungan.']),
                self::section('contact', 'split', []),
            ], 'Alamat dan kontak ' . $site . '.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function portfolio(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'split', [
                    'eyebrow' => 'Portofolio',
                    'title' => 'Desain dan kode yang bekerja untuk tujuan',
                    'subtitle' => 'Saya membantu brand dan tim kecil membangun kehadiran digital yang jelas.',
                    'ctaLabel' => 'Lihat karya',
                    'ctaUrl' => 'works.html',
                    'secondaryLabel' => 'Hubungi saya',
                    'secondaryUrl' => 'contact.html',
                ]),
                self::section('gallery', 'grid', ['title' => 'Karya terpilih']),
                self::section('testimonials', 'quote', []),
                self::section('stats', 'cards', []),
                self::section('cta', 'centered', []),
            ], $site . ' — portofolio desain dan pengembangan web.'),
            self::page('Karya', 'works', [
                self::section('hero', 'centered', ['title' => 'Karya', 'subtitle' => 'Beberapa proyek yang pernah dikerjakan.']),
                self::section('gallery', 'masonry', ['title' => 'Galeri proyek']),
                self::section('features', 'list', ['title' => 'Layanan', 'items' => [
                    ['icon' => 'bolt', 'title' => 'Website', 'description' => 'Desain dan implementasi website yang cepat.'],
                    ['icon' => 'heart', 'title' => 'Branding', 'description' => 'Identitas visual yang konsisten.'],
                ]]),
            ], 'Karya dan proyek ' . $site . '.'),
            self::page('Tentang', 'about', [
                self::section('hero', 'centered', ['title' => 'Halo, saya ' . $site, 'subtitle' => 'Latar belakang dan cara saya bekerja.']),
                self::section('benefits', 'cards', []),
                self::section('team', 'compact', ['title' => 'Kolaborator']),
            ], 'Tentang ' . $site . '.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', ['title' => 'Punya proyek?', 'subtitle' => 'Ceritakan ide Anda lewat email.']),
                self::section('contact', 'split', []),
            ], 'Hubungi ' . $site . '.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function event(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'gradient', [
                    'eyebrow' => 'Segera hadir',
                    'title' => $site,
                    'subtitle' => 'Satu hari penuh ide, praktik, dan jaringan. Daftar sekarang, kuota terbatas.',
                    'ctaLabel' => 'Daftar sekarang',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => 'Lihat agenda',
                    'secondaryUrl' => 'schedule.html',
                ]),
                self::section('stats', 'cards', ['title' => 'Sekilas acara', 'items' => [
                    ['value' => '12', 'label' => 'pembicara'],
                    ['value' => '300', 'label' => 'peserta'],
                    ['value' => '1', 'label' => 'hari'],
                ]]),
                self::section('features', 'grid', ['title' => 'Yang akan Anda dapatkan']),
                self::section('team', 'grid', ['title' => 'Pembicara']),
                self::section('pricing', 'cards', ['title' => 'Tiket', 'subtitle' => 'Harga early bird sampai kuota habis.']),
                self::section('faq', 'list', []),
                self::section('cta', 'banner', ['title' => 'Amankan kursi Anda', 'text' => 'Pendaftaran ditutup saat kuota penuh.', 'label' => 'Daftar', 'url' => 'contact.html']),
            ], $site . ' — acara satu hari untuk belajar dan bertemu.'),
            self::page('Agenda', 'schedule', [
                self::section('hero', 'centered', ['title' => 'Agenda acara', 'subtitle' => 'Susunan sesi dari pagi sampai sore.']),
                self::section('comparison', 'table', ['title' => 'Jadwal', 'columns' => ['Waktu', 'Sesi', 'Pembicara'], 'rows' => [
                    ['label' => '08.00', 'values' => ['Registrasi', 'Panitia']],
                    ['label' => '09.00', 'values' => ['Pembukaan', 'Panitia']],
                    ['label' => '10.00', 'values' => ['Sesi utama', 'Pembicara']],
                ]]),
                self::section('cta', 'centered', []),
            ], 'Agenda ' . $site . '.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', ['title' => 'Pendaftaran dan pertanyaan', 'subtitle' => 'Hubungi panitia lewat WhatsApp atau email.']),
                self::section('contact', 'split', []),
                self::section('faq', 'two-columns', []),
            ], 'Pendaftaran acara ' . $site . '.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function campaign(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'gradient', [
                    'eyebrow' => 'Penawaran terbatas',
                    'title' => $site . ': mulai lebih cepat, bayar lebih sedikit',
                    'subtitle' => 'Diskon 30% untuk 50 pendaftar pertama. Berakhir akhir bulan ini.',
                    'ctaLabel' => 'Ambil penawaran',
                    'ctaUrl' => 'contact.html',
                    'secondaryLabel' => '',
                    'secondaryUrl' => '',
                ]),
                self::section('benefits', 'split', ['title' => 'Apa yang Anda dapatkan', 'text' => 'Semua yang dibutuhkan untuk mulai tanpa hambatan.']),
                self::section('stats', 'inline', []),
                self::section('testimonials', 'cards', []),
                self::section('pricing', 'compact', ['title' => 'Pilih paket kampanye']),
                self::section('faq', 'list', []),
                self::section('cta', 'banner', []),
            ], $site . ' — penawaran terbatas untuk mulai lebih cepat.'),
            self::page('Kontak', 'contact', [
                self::section('hero', 'centered', ['title' => 'Klaim penawaran Anda', 'subtitle' => 'Isi kontak, tim kami akan mengonfirmasi.']),
                self::section('contact', 'split', []),
            ], 'Klaim penawaran ' . $site . '.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function comingSoon(string $site): array
    {
        $pages = [
            self::page('Beranda', '', [
                self::section('hero', 'centered', [
                    'eyebrow' => 'Segera hadir',
                    'title' => $site . ' sedang disiapkan',
                    'subtitle' => 'Kami sedang membangun sesuatu yang baru. Tinggalkan email untuk kabar pertama.',
                    'ctaLabel' => '',
                    'ctaUrl' => '',
                    'secondaryLabel' => '',
                ]),
                self::section('newsletter', 'banner', ['action' => 'https://example.test/newsletter']),
                self::section('contact', 'centered', ['title' => 'Ingin menghubungi kami?', 'text' => 'Kirim email, kami akan membalas.']),
            ], $site . ' — segera hadir.'),
        ];

        return self::withFooter($pages);
    }

    /**
     * @param list<array<string, mixed>> $pages
     * @return list<array<string, mixed>>
     */
    private static function withFooter(array $pages): array
    {
        $links = [];

        foreach ($pages as $page) {
            if ($page['nav'] !== true) {
                continue;
            }

            $links[] = [
                'label' => (string) $page['title'],
                'url' => $page['slug'] === '' ? './' : $page['slug'] . '.html',
            ];
        }

        foreach ($pages as $index => $page) {
            /** @var list<array<string, mixed>> $sections */
            $sections = $page['sections'];
            $sections[] = self::section('footer', 'columns', ['links' => $links]);
            $pages[$index]['sections'] = $sections;
        }

        return $pages;
    }

    /**
     * @param list<array<string, mixed>> $sections
     * @return array<string, mixed>
     */
    private static function page(string $title, string $slug, array $sections, string $description): array
    {
        return [
            'title' => $title,
            'slug' => $slug,
            'nav' => true,
            'seo' => [
                'title' => $title,
                'description' => $description,
                'image' => '',
                'noindex' => false,
            ],
            'sections' => $sections,
        ];
    }

    /**
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    private static function section(string $type, string $variant, array $content = []): array
    {
        return SectionLibrary::make($type, $variant, $content);
    }
}
