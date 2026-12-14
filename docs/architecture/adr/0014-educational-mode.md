# ADR-0014 — Educational Mode: kurikulum Markdown dan contoh yang diuji

Status: **diterima** (PHASE 11, 1 Desember 2026; situs VitePress dilaksanakan PHASE 12,
1 Desember 2026) — melaksanakan D15/D19.

## Konteks

Blueprint §62–64 meminta dua jalur dokumentasi (developer dan siswa), 20 topik materi,
tutorial, latihan, dan contoh proyek. D15 menyebut “Markdown + generator statis
(VitePress, dev-only)” untuk PHASE 11.

Kebutuhan nyata siswa:

- bisa diikuti dengan perangkat sederhana dan tanpa layanan berbayar,
- perintah yang ditulis benar-benar berjalan,
- contoh proyek yang bisa dijalankan, bukan potongan kode,
- tidak menambah runtime Node.js ke server produksi.

## Keputusan

1. **Materi siswa ditulis sebagai Markdown di `docs/learning/`** dengan indeks kurikulum,
   12 modul (mencakup 20 topik blueprint), 3 tutorial, dan latihan + rubrik.
2. **Situs dokumentasi VitePress dibangun di PHASE 12 sebagai dev-only.** VitePress (D15)
   tidak dijalankan di server produksi: dependency hanya ada di `docs/package.json`
   (`devDependencies`, versi dipin), build menghasilkan `docs/.vitepress/dist/`, dan server
   tujuan hanya menyajikan HTML/CSS/JS statis. Konfigurasi, sidebar kurikulum, pencarian
   lokal, serta verifikasi tautan mengikuti
   [`../plans/vitepress-docs-site.md`](../plans/vitepress-docs-site.md). Alasan penundaan
   di PHASE 11 tetap dicatat: toolchain Node tidak boleh menjadi syarat membaca dokumen;
   karena itu situs bersifat tambahan (dev/CI), bukan runtime aplikasi. Deploy ke hosting
   belum dilakukan pada perubahan ini; `composer.json` dan `public/` tidak berubah.
3. **Setiap tutorial memakai aplikasi nyata.** Buku Tamu memakai skeleton, Data Siswa
   memakai alur `bake` yang sudah diuji `BakeCrudTest`, Company Profile memakai alur
   Landing Studio yang diuji `LandingStudioTest`.
4. **Dokumentasi diuji otomatis**: `LearningModeTest` memeriksa keberadaan file wajib,
   tautan relatif yang tidak rusak, dan menjalankan perintah inti tutorial pada proyek
   sementara (lihat test untuk cakupan tepatnya).
5. **Contoh yang tidak lengkap tidak di-commit.** Proyek blueprint yang belum dibuat
   dicantumkan sebagai mini project/latihan, bukan folder kosong.

## Konsekuensi

Positif:

- Siswa tidak perlu memasang Node untuk membaca materi.
- Perintah tutorial terverifikasi, sehingga tidak ada “dokumentasi palsu”.
- Satu sumber Markdown tetap bisa dipakai generator situs nanti.

Negatif:

- Build dokumentasi membutuhkan Node 20+ di mesin developer/CI; server tujuan tetap tanpa
  Node, tetapi kontributor yang ingin melihat situs harus memasang dependency `docs/`.
- Deploy statis ke hosting belum dijalankan pada perubahan ini; artifact CI harus diunggah
  manual (atau diotomatiskan terpisah dengan persetujuan pemilik).
- Tautan dan anchor dijaga dua lapis (VitePress + `check-links.mjs`), sehingga heading yang
  berubah dapat menggagalkan build sampai tautan diperbarui.
- Rubrik penilaian bersifat umum; guru perlu menyesuaikan.

## Alternatif yang ditolak

- **VitePress sekarang (sebelum PHASE 12)**: biaya toolchain dan perawatan tema lebih
  besar dari manfaatnya saat konten masih berubah; ditunda, lalu dievaluasi ulang di PHASE 12
  dan diterima sebagai situs dev-only setelah 12 modul stabil.
- **Situs HTML buatan sendiri**: menambah kode generator dan risiko konten ganda.
- **Contoh setengah jadi untuk 10 proyek**: melanggar aturan “jangan menyebut placeholder
  sebagai fitur selesai”.
