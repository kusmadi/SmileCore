# Daftar Keputusan Arsitektur (D1–D23)

Status: **seluruh keputusan disetujui pemilik produk pada 28 November 2026.**

Keputusan yang punya ADR ditautkan. Keputusan lain dicatat di sini dan akan mendapat ADR saat fase terkait dimulai (agar ADR dibuat ketika konteksnya nyata, bukan sebagai formalitas).

## Keputusan yang memblokir PHASE 1 (D1–D10)

| # | Keputusan | Nilai yang disetujui | ADR |
|---|---|---|---|
| D1 | Versi PHP minimum | PHP ≥ 8.4.1; diuji 8.4–8.6; kanonis 8.4 | [ADR-0018](adr/0018-php-baseline-8.4.md) (menggantikan ADR-0017/ADR-0001) |
| D2 | Lisensi SmileCore | Inti (framework + CLI + Bake) MIT; tema/premium komersial terpisah | — (dicatat di `LICENSE`, `NOTICE`) |
| D3 | Struktur repo | Monorepo `packages/*`, siap di-split | [ADR-0002](adr/0002-monorepo-packages.md) |
| D4 | Frontend first-party | Svelte 5 saja; adapter lain lewat API | [ADR-0008](adr/0008-svelte5-first-party.md) |
| D5 | Template engine | PHP native + helper aman | [ADR-0005](adr/0005-template-engine-php-native.md) |
| D6 | Router | FastRoute sebagai matcher + lapisan `SmileCore\Routing` | [ADR-0003](adr/0003-router-fastroute.md) |
| D7 | CLI runtime | `symfony/console` (hanya di `smilecore/cli`) | [ADR-0004](adr/0004-cli-symfony-console.md) |
| D8 | Identitas teknis | Vendor `smilecore/`, namespace `SmileCore\`, binary `smile` | [ADR-0002](adr/0002-monorepo-packages.md) |
| D9 | Cakupan Landing Studio v1 | Section-based editor; tanpa drag bebas | [ADR-0013](adr/0013-landing-studio-section-editor.md) |
| D10 | Model auth web | Session cookie + API token opaque; TOTP opsional | [ADR-0006](adr/0006-session-auth.md) |

## Keputusan terjadwal (D11–D23)

| # | Keputusan | Nilai yang disetujui | ADR dibuat sebelum |
|---|---|---|---|
| D11 | Dukungan database | MariaDB 10.6+/MySQL 8.0+ saja di v1 | PHASE 3 |
| D12 | Multi-tenancy | Tidak di inti; starter kit terpisah nanti | PHASE 9 |
| D13 | i18n | Middleware + `lang/` di v1; UI switcher menyusul | PHASE 2 |
| D14 | Distribusi Aurora UI | Package Composer (aset prebuilt) + lib npm untuk dev | PHASE 7 — [ADR-0007](adr/0007-aurora-distribution.md) (sudah ditulis) |
| D15 | Situs dokumentasi | Markdown + generator statis (VitePress, dev-only); generator situs ditunda | PHASE 11 — [ADR-0014](adr/0014-educational-mode.md) |
| D16 | Browser target | 2 versi terakhir Chrome/Edge/Firefox/Safari; iOS Safari 16+ | PHASE 7 |
| D17 | Test framework | PHPUnit saja | PHASE 1 (berlaku sekarang) |
| D18 | Penomoran versi | `0.x` sampai gate ADR-0016 lulus; `1.0.0` hanya setelah gate. PHASE 12 maksimal `1.0.0-rc`, bukan `1.0.0` | [ADR-0016](adr/0016-framework-first.md) |
| D19 | Bahasa dokumentasi | Indonesia utama + Inggris ringkas untuk referensi API | PHASE 11 — [ADR-0014](adr/0014-educational-mode.md) |
| D20 | Contoh aplikasi awal | Buku Tamu + Data Siswa di `examples/` | PHASE 4 |
| D21 | Penyampaian materi siswa | Markdown terindeks di `docs/learning/`, tanpa situs terpisah di PHASE 11 | [ADR-0014](adr/0014-educational-mode.md) |
| D22 | Batas produk | SmileCore adalah super web framework (seperti Laravel, lebih advanced), bukan aplikasi web/CMS/app builder; contoh dan skeleton adalah artefak belajar/uji | [ADR-0015](adr/0015-framework-not-application.md) |
| D23 | Urutan kerja | Framework dulu; contoh web dan kurikulum aplikasi baru ditunda sampai gate framework lulus | [ADR-0016](adr/0016-framework-first.md) |

## Aturan perubahan keputusan

1. Keputusan yang sudah diterima hanya diubah lewat ADR baru berstatus "Menggantikan ADR-XXXX", bukan dengan mengedit ADR lama.
2. Setiap ADR menyebutkan konsekuensi positif/negatif dan alternatif yang ditolak — supaya keputusan dapat ditinjau ulang dengan konteks, bukan opini.
3. Penambahan dependency runtime baru ke `smilecore/framework` wajib ADR (kebijakan §6 blueprint).
