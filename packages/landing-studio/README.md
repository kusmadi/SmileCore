# smilecore/landing-studio

Section-based landing page builder untuk SmileCore (PHASE 10). Sumber kebenaran situs
adalah `landing/site.json`; hasil build berupa HTML/CSS statis tanpa runtime Node.js atau
PHP di server tujuan.

## Isi paket

| Kelas | Peran |
|---|---|
| `SiteDocument` | Memuat, memvalidasi, dan menyimpan `landing/site.json` secara atomik |
| `SectionLibrary` | 17 tipe section, varian layout, field metadata untuk panel editor |
| `SectionRenderer` | Merender section menjadi HTML yang selalu di-escape |
| `Templates` | 9 template `make:landing` (multi-halaman) |
| `Builder` | Build HTML, `assets/style.css`, `404.html`, sitemap, robots, manifest |
| `Publisher` | Publikasi aman, ekspor, riwayat versi, rollback |
| `EditorServer` | API editor + pratinjau statis untuk `landing:preview --edit` |
| `PreviewServer` | Perintah dan environment server loopback PHP |
| `LandingProject` | Tata letak folder `landing/` dan validasi target output |

## Pemakaian lewat CLI

Semua perintah tersedia dari `smilecore/cli`:

```bash
php smile make:landing "Nama Situs" --template=saas --base-url=https://contoh.test
php smile make:page "Layanan" --slug=layanan --section=features
php smile landing:build
php smile landing:preview            # pratinjau statis
php smile landing:preview --edit     # editor section
php smile landing:export --output=landing/export
php smile landing:publish --output=public/site --message="Rilis awal"
php smile landing:versions
php smile landing:rollback <id>
```

Panduan lengkap: [`docs/landing-studio.md`](../../docs/landing-studio.md).

## Tata letak folder

```text
landing/site.json              sumber kebenaran
landing/assets/                gambar/aset opsional (disalin ke assets/)
landing/build/                 build statis terakhir
landing/export/                ekspor untuk shared hosting (default)
landing/releases/<id>/files/   snapshot setiap publikasi
landing/current.json           versi yang sedang aktif
```

## Keamanan output

- Direktori output harus khusus (`landing/build`, `public/site`, `dist`, …); proyek root
  dan folder `landing/` selain `landing/build` ditolak.
- Build hanya menghapus berkas yang tercatat di `.landing-manifest.json`; berkas asing di
  folder tujuan tidak disentuh dan folder non-kosong tanpa manifest memerlukan `--force`.
- Semua teks section dirender lewat `htmlspecialchars`; URL disaring agar hanya `http(s)`,
  `mailto`, `tel`, atau path relatif yang boleh dipakai.
- Editor hanya menerima koneksi loopback, memakai token per-run di header
  `X-Landing-Token`, dan menolak permintaan lintas-origin (`Sec-Fetch-Site`).

## Test

```bash
SMILE_TEST_DB_PASSWORD=root vendor/bin/phpunit tests/Integration/LandingStudioTest.php
```
