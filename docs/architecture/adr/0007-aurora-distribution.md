# ADR-0007 — Distribusi Aurora UI: aset prebuilt di Composer + lib npm untuk dev

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D14, D4
- **Menggantikan:** —

## Konteks

Aurora UI adalah design system first-party: token `--sc-*`, komponen Svelte 5, dan aset hasil build. Pengguna SmileCore terbagi dua:

1. Pengguna shared hosting yang **tidak punya Node.js** di server dan tidak ingin build apa pun — mereka butuh CSS/JS siap pakai.
2. Developer yang ingin mengubah komponen atau menulis halaman Svelte baru — mereka butuh source dan toolchain.

Menyerahkan hanya salah satu akan memutus salah satu segmen.

## Keputusan

1. `smilecore/theme-aurora` adalah **package Composer** yang berisi:
   - `dist/` — aset hasil build (CSS + JS) yang siap dipakai PHP tanpa Node,
   - `tokens/` — design token sebagai sumber tunggal (JSON → CSS variables),
   - `src/` — komponen Svelte 5 untuk developer yang ingin memodifikasi,
   - `package.json` + `vite.config.ts` untuk build lokal.
2. Aplikasi memakai aset lewat helper view (`$this->asset('aurora')` / tag `<link>` ke `public/assets/aurora/*.css`), dan `php smile theme:install aurora` menyalin aset ke `public/assets` bila diperlukan.
3. Aset `dist/` **dibangun di CI** dan ikut ter-commit saat rilis (agar pengguna tanpa Node mendapat versi terbaru); checksum dicatat, ukuran gzip diverifikasi terhadap anggaran §10.4 sebelum tag.
4. Untuk pengembangan komponen, developer memakai `npm`/`node` **hanya di mesin lokal**, build menghasilkan `dist/` yang di-commit. Server produksi tidak pernah menjalankan Node.
5. Halaman yang dihasilkan generator meng-`import` komponen dari package (bukan menyalin kode komponen). Yang di-generate hanya kode spesifik aplikasi.
6. Versi aset dan versi package selalu sama (satu tag = satu rilis), sehingga tidak ada drift antara `src/` dan `dist/`.

## Konsekuensi

**Positif**

- Pengguna shared hosting mendapat UI tanpa toolchain Node.
- Developer tetap dapat mengubah komponen; sumbernya tersedia di package yang sama.
- CI dapat memverifikasi anggaran bundle (§10.4) sebelum rilis, bukan mengklaimnya.

**Negatif / biaya**

- `dist/` di repository menambah ukuran dan menimbulkan noise diff; dimitigasi dengan build deterministik dan hanya commit saat rilis.
- Dua jalur pemakaian (prebuilt vs lib) perlu dokumentasi jelas agar tidak tercampur dalam satu proyek.
- Risiko aset `dist/` tertinggal dari `src/`; dicegah oleh job CI yang membandingkan hash build ulang.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| npm-only | Memaksa Node di server/deploy; melanggar target shared hosting |
| Copy-paste komponen ke proyek | Tidak ada upgrade path; bug keamanan UI tidak dapat diperbaiki terpusat |
| CDN eksternal | Menambah dependensi jaringan & melanggar CSP `default-src 'self'` |
| Hanya `dist/` tanpa `src/` | Developer tidak dapat memodifikasi komponen |

## Rujukan

- `docs/architecture/blueprint.md` §10, §11, §6.4
- D14 di `docs/architecture/decisions.md`
