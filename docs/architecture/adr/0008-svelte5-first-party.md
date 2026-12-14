# ADR-0008 — Svelte 5 sebagai frontend first-party (bukan kewajiban runtime)

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D4, D14, D16
- **Menggantikan:** —

## Konteks

SmileCodes sudah memakai Svelte 5 untuk produknya. Menambahkan adapter Vue/React di v1 akan menggandakan permukaan pemeliharaan UI (komponen, test, dokumentasi, audit a11y) sebelum fondasi PHP-nya stabil.

Namun, SmileCore tidak boleh "terkunci" ke Svelte: aplikasi harus tetap bisa memakai HTML server-rendered atau klien lain lewat API.

## Keputusan

1. Frontend first-party = **Svelte 5 (runes) + TypeScript + Vite + Tailwind**, diwujudkan sebagai `smilecore/theme-aurora` dan stub generator `--ui`.
2. Frontend **opsional**: aplikasi minimal berjalan penuh dengan view PHP native. `bake crud --ui` hanya menambah halaman Svelte; tanpa `--ui` semua tetap jalan.
3. Semua data mengalir lewat HTTP API ber-versi (`/api/v1/...`) dengan kontrak JSON yang terdokumentasi (OpenAPI di fase 9). Tidak ada komponen Svelte yang bergantung pada struktur internal PHP.
4. Adapter frontend lain (Vue, React, Alpine) **tidak** dibuat di v1; dapat menjadi package komunitas karena hanya membutuhkan API yang sama.
5. Build frontend terjadi di mesin developer/CI; artefak masuk `public/assets` dengan nama ber-hash. Server produksi tidak membutuhkan Node.
6. Target browser (D16): 2 versi terakhir Chrome/Edge/Firefox/Safari + iOS Safari 16+, diverifikasi di Playwright (fase 7).

## Konsekuensi

**Positif**

- Satu stack UI untuk dipelajari, diuji, dan didokumentasikan — konsisten dengan keahlian tim.
- Pengguna yang tidak ingin Svelte tidak dipaksa; halaman PHP native tetap kelas satu.
- API-first membuat integrasi mobile/pihak ketiga alami.

**Negatif / biaya**

- Pengguna React/Vue harus menulis adapter sendiri bila ingin komponen Aurora.
- Svelte 5 runes masih relatif baru; pola yang dipakai dibatasi pada fitur stabil dan diuji di CI frontend.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Tambah adapter Vue/React di v1 | Beban pemeliharaan & test berlipat sebelum fondasi stabil |
| Tanpa frontend terpusat (setiap proyek bawa sendiri) | Tidak ada konsistensi desain & tidak ada perbaikan terpusat |
| Web Components murni | Ekosistem a11y/tooling belum setara; styling token lebih rumit |

## Rujukan

- `docs/architecture/blueprint.md` §6.4, §10, §11
- D4, D14, D16 di `docs/architecture/decisions.md`
