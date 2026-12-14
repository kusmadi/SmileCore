# ADR-0010 — Baseline implementasi Aurora UI: token tunggal, chart & ikon tanpa dependency runtime

- **Status:** Diterima
- **Tanggal:** 2026-11-30
- **Keputusan terkait:** D4, D14, D16
- **Menggantikan:** —

## Konteks

ADR-0007 menetapkan Aurora sebagai package Composer berisi `dist/`, `tokens/`, dan `src/`;
ADR-0008 menetapkan Svelte 5 + TypeScript + Vite + Tailwind sebagai frontend first-party.
PHASE 7 harus mengisi kerangka itu tanpa melanggar kebijakan §6 (dependency runtime baru
wajib ADR) dan tanpa mengorbankan target shared hosting serta CSP `default-src 'self'`.

Pertanyaan yang harus dijawab saat implementasi:

1. Dari mana nilai desain berasal, dan bagaimana mencegah drift antara CSS pra-build dan
   komponen?
2. Library chart dan ikon apa yang dipakai?
3. Apakah CSS pra-build membawa preflight/reset?
4. Bagaimana permission-aware navigation diwujudkan tanpa mengikat framework ke data aplikasi?

## Keputusan

1. **Satu sumber token.** `tokens/aurora.tokens.json` menghasilkan `dist/tokens.css`,
   `dist/aurora.tokens.json`, dan salinan `src/styles/tokens.css` yang di-`@import` oleh
   `src/styles/aurora.css`. Tidak ada nilai warna yang ditulis langsung di komponen; PHPUnit
   menolak warna hardcoded dan variabel token yang tidak terdefinisi. Mode gelap hanya
   mengganti nilai token, bukan menambah aturan komponen.
2. **Chart SVG sendiri**, bukan library chart: `LineChart`, `BarChart`, `DonutChart`
   menghitung skala dan path di komponen, memakai warna token, dan menyediakan `role="img"`
   + ringkasan aksesibel. Ini menghindari dependency runtime baru, masalah lisensi, dan
   penambahan ukuran bundle untuk tiga jenis chart yang dibutuhkan dashboard.
3. **Ikon = subset Lucide (ISC) yang di-inline** di `Icon.svelte` (path data, bukan paket
   `lucide-svelte`). Konsekuensinya ikon baru harus ditambahkan eksplisit; keuntungannya
   nol permintaan jaringan, nol dependency, dan tree-shaking tidak diperlukan.
4. **CSS pra-build tanpa preflight.** `dist/aurora.css` hanya berisi token dan kelas `sc-*`
   sehingga dapat ditempel ke halaman PHP mana pun tanpa mengubah gaya elemen lain.
   Tailwind tetap menjadi bagian stack untuk tata letak aplikasi/demo; aplikasi yang memakai
   jalur library meng-`import` Tailwind sendiri. Ini menutup risiko preflight menimpa style
   halaman server-rendered.
5. **Navigasi adalah data aplikasi.** `NavGroup[]`/`NavItem` dengan `permission` + callback
   `can()`; framework tidak menyimpan menu atau model permission. Filter permission tidak
   memutasi konfigurasi asli (`filterNav()` mengembalikan salinan).
6. **Verifikasi artefak, bukan klaim.** `scripts/verify-dist.mjs` menulis
   `dist/manifest.json` (ukuran, gzip, SHA-256) dan gagal bila melewati anggaran atau memuat
   referensi jaringan eksternal. Publisher PHP (`SmileCore\Theme\Aurora\Aurora`) memverifikasi
   manifest sebelum menyalin ke `public/assets/aurora`, sehingga bundle basi/diubah ditolak.

## Konsekuensi

**Positif**

- Tidak ada dependency runtime baru di `smilecore/theme-aurora`; hanya PHP 8.5 + aset statis.
- Ukuran terukur: CSS 7,7 kB gzip, JS 51,6 kB gzip (anggaran 30 kB/80 kB), semuanya
  self-hosted.
- Kontras, konsistensi token, ekspor komponen, dan semantik aksesibilitas diuji otomatis di
  PHPUnit, sehingga regresi desain tertangkap tanpa membuka browser.
- Halaman PHP dapat memakai stylesheet Aurora tanpa Node dan tanpa risiko reset global.

**Negatif / biaya**

- Chart belum interaktif (tooltip hover, zoom) dan tidak menangani time-series besar; bila
  kebutuhan itu muncul, library chart harus dievaluasi lewat ADR baru.
- Setiap ikon baru menambah pekerjaan manual.
- `dist/` harus dibangun ulang dan di-commit setiap perubahan `src/`; CI rilis wajib
  menjalankan `npm run verify`.
- Tanpa preflight, aplikasi jalur prebuilt yang ingin utility Tailwind harus menambahkan
  build Tailwind sendiri.
- Verifikasi lintas browser (D16) belum otomatis; Playwright baru direncanakan.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Library chart (mis. Chart.js/ECharts) | Menambah dependency + berat bundle untuk tiga chart dasar; perlu ADR baru |
| Paket `lucide-svelte` penuh | Ratusan ikon tanpa tree-shaking efektif pada bundle ESM tunggal |
| `dist/aurora.css` dengan preflight Tailwind | Menimpa gaya halaman PHP server-rendered dan form developer |
| Token ditulis langsung di CSS komponen | Drift antara pra-build dan sumber; sulit diuji |
| Menu/permission disimpan di framework | Mengikat framework ke model data aplikasi, melanggar §49.3 |

## Rujukan

- `docs/architecture/blueprint.md` §41–§45, §6, §10
- `docs/frontend.md`
- ADR-0007, ADR-0008
