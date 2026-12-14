# ADR-0016 — Framework-first: contoh web dan kurikulum aplikasi ditunda

**Status:** Diterima
**Tanggal:** 2026-12-01
**Keputusan terkait:** D23
**Menggantikan:** —

## Konteks

SmileCore adalah **super web framework** — posisinya seperti Laravel, tetapi lebih advanced.
Fokusnya menyelesaikan fondasi dan tooling framework, bukan membuat aplikasi web.

Repo sudah memiliki artefak yang berorientasi aplikasi:

- `examples/DataSiswa` dan Buku Tamu di skeleton (D20, PHASE 4);
- tutorial dan latihan di `docs/learning/` (PHASE 11);
- navigasi kurikulum di situs VitePress (PHASE 12).

Navigasi VitePress di PHASE 12 **bukan kurikulum baru**: sidebar hanya menautkan 12 modul,
3 tutorial, dan latihan yang sudah ada dari PHASE 11. Namun keberadaan contoh dan tutorial
membuat fokus mudah bergeser dari “menyempurnakan framework” menjadi “menambah aplikasi
contoh”.

SmileCore belum mencapai titik “semua sempurna”: masih ada paket dengan status metadata-only,
API framework belum dibekukan untuk 1.0, dan verifikasi menyeluruh belum menjadi gerbang rilis.
Menambah contoh web sebelum itu akan memperbesar permukaan yang harus diubah saat API berubah.

## Keputusan

1. **Urutan kerja dikunci: framework dulu, contoh web kemudian.**
   - Tahap A: selesaikan dan verifikasi framework.
   - Tahap B: bekukan API publik dan semver; `1.0.0` **tidak boleh** ditetapkan
     sebelum gate ini lulus (selaras D18).
   - Tahap C: baru bangun contoh web/aplikasi di atas SmileCore.
2. **Tidak ada contoh web baru, tutorial aplikasi baru, atau kurikulum aplikasi baru**
   sampai Tahap A dan B lulus. Contoh yang sudah ada dipertahankan hanya karena dipakai
   oleh test, dokumentasi, dan fixture E2E; bukan karena menjadi prioritas produk.
3. **Kurikulum di `docs/learning/` dibekukan untuk pengembangan baru.** Isinya tetap
   tersedia sebagai dokumentasi penggunaan framework, tetapi tidak ada modul/tutorial baru
   yang dibangun sebelum gate framework lulus. Selama freeze, navigasi utama situs hanya
   menampilkan **Panduan, API, dan Arsitektur**. Kurikulum dan contoh tidak menjadi menu
   utama, tetapi halaman `/learning/` dan `/examples/` tetap dapat diakses lewat URL langsung
   dan tautan dokumentasi yang sudah ada.
4. **Tidak ada domain bisnis baru di package inti.** Semua fitur framework harus generik;
   aplikasi contoh tetap berada di `examples/` atau kode aplikasi (`App\...`).
5. **Gate “framework sempurna” sebelum contoh web**:
   - semua paket inti yang dijanjikan punya implementasi, test, dan dokumentasi —
     tidak ada paket metadata-only yang diklaim selesai;
   - API publik stabil, perubahanbreaking memakai jalur versi/ADR;
   - full PHPUnit, PHPStan, dan PHP-CS-Fixer lulus;
   - alur CLI/kernel/generator utama diuji end-to-end;
   - dokumentasi API sinkron dengan kode;
   - tidak ada placeholder yang disamarkan sebagai fitur selesai.
6. **Setelah gate lulus**, contoh web dibangun sebagai aplikasi terpisah yang
   `require` package SmileCore; contoh tidak menambah dependency ke inti dan tidak
   mengubah API framework hanya untuk kebutuhan contoh.
7. **D18 diselaraskan dengan ADR ini.** Versi proyek tetap `0.x` selama gate belum
   lulus. PHASE 12 boleh merilis kandidat `1.0.0-rc`, bukan `1.0.0`. `1.0.0` final baru
   ditetapkan setelah seluruh gate di atas lulus; nomor fase bukan pengganti gate.

## Konsekuensi

Positif:

- Fokus kembali ke framework: kernel, HTTP, database/ORM, auth, keamanan, CLI, generator,
  UI toolkit, dan dokumentasi API.
- API dapat distabilkan sebelum aplikasi contoh menjadi beban kompatibilitas.
- Contoh yang ada tetap berguna untuk test tanpa menjadi roadmap produk.
- Gate memberi definisi “selesai” yang dapat diperiksa, bukan opini.

Negatif / biaya:

- Kurikulum dan contoh tidak bertambah untuk sementara; pengguna harus memakai materi
  yang ada.
- Contoh lama dapat tertinggal dari API baru sampai Tahap C; test/fixture harus tetap
  dijaga agar tidak menjadi klaim fitur.
- Menunda contoh berarti umpan balik penggunaan aplikasi datang lebih lambat; gate harus
  diselesaikan dengan bukti, bukan ditunda tanpa batas.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Terus menambah contoh sambil menyempurnakan framework | API berubah di bawah contoh; biaya perawatan dan fokus meningkat |
| Menghapus semua contoh sekarang | Menghilangkan fixture E2E dan bahan dokumentasi yang sudah diuji |
| Menjadikan contoh sebagai produk utama | Menggeser SmileCore dari framework menjadi aplikasi |
| Menunggu “feeling” sebelum contoh | Tidak ada kriteria selesai; gate harus eksplisit dan dapat diuji |

## Rujukan

- [ADR-0015](0015-framework-not-application.md) — batas framework vs aplikasi (D22)
- `docs/architecture/blueprint.md` §0, §3, §11
- `docs/learning/README.md`, `examples/README.md`
