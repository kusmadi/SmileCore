# ADR-0015 — Batas produk: advanced web framework, bukan aplikasi web

**Status:** Diterima
**Tanggal:** 2026-12-01
**Keputusan terkait:** D22
**Menggantikan:** —

## Konteks

SmileCore dibangun sebagai monorepo package Composer: kernel, HTTP, database/ORM, auth,
CLI, generator, UI toolkit, dan dokumentasi. Di repo juga ada skeleton aplikasi, contoh
DataSiswa, tutorial, dan test end-to-end yang menjalankan aplikasi sementara.

Karena fitur seperti `make:admin`, `landing-studio`, dan `bake crud` menghasilkan tampilan
aplikasi, bahasa “membuat aplikasi lengkap” mudah berubah menjadi klaim bahwa SmileCore
adalah aplikasi, app builder, atau produk siap pakai. Audit 1 Desember 2026 menemukan:

- `SmileCore.md` menyebut “bukan sekadar framework” dan “ekosistem yang membantu developer
  membuat aplikasi lengkap”;
- README belum punya pernyataan eksplisit tentang batas produk;
- `packages/appskeleton` menyebut dirinya “aplikasi SmileCore” tanpa penjelasan bahwa itu
  template aplikasi;
- `examples/README.md` menyebut contoh sebagai “aplikasi SmileCore nyata”;
- modul belajar 01 menyebut framework “untuk aplikasi web” tanpa batas bahwa aplikasi bisnis
  ditulis di kode aplikasi, bukan di package inti.

Tidak ditemukan controller/model bisnis di package inti (`framework`, `cli`, `bake`, `auth`,
`ui-generator`, `landing-studio`); kode domain hanya ada di `examples/DataSiswa`,
`packages/appskeleton`, stub generator, dan fixture test. Jadi masalahnya adalah batas produk
dan bahasa dokumentasi, bukan implementasi aplikasi yang bocor ke inti.

## Keputusan

1. **SmileCore adalah advanced web framework, bukan aplikasi web.** Fokus produknya adalah
   fondasi dan tooling generik: HTTP, routing, middleware, database/ORM, migration, auth/RBAC,
   keamanan, cache, storage, audit, CLI, code generator, UI toolkit, dan dokumentasi.
2. **Package inti tidak boleh berisi domain bisnis.** Tidak ada tabel, model, controller,
   route, atau halaman bawaan untuk sekolah, siswa, penjualan, inventaris, atau pelanggan.
   Fitur semacam itu hanya boleh dihasilkan ke namespace aplikasi (`App\...`) oleh generator.
3. **Skeleton dan contoh adalah artefak belajar/uji, bukan produk yang dikirim.** Buku Tamu,
   DataSiswa, dan aplikasi sementara E2E boleh ada untuk tutorial/test, tetapi harus disebut
   “contoh”/“skeleton”, tidak boleh dipromosikan sebagai aplikasi SmileCore siap pakai.
4. **Generator menghasilkan kode aplikasi, bukan menjalankan aplikasi.** `bake`, `make:admin`,
   `make:landing`, dan `landing-studio` membuat file/aset yang dapat dibaca dan diubah
   developer. Tidak ada hosted admin, CMS, no-code builder, atau layanan SaaS di dalam produk.
5. **Dokumentasi menyebut batas ini secara eksplisit.** README, blueprint, materi belajar,
   dan pesan paket memakai istilah “framework”, “tooling”, “contoh”, dan “skeleton” secara
   konsisten; klaim “membuat aplikasi lengkap” harus diikuti penjelasan bahwa aplikasi tetap
   milik developer.
6. **Aplikasi nyata tetap milik developer/pengguna.** SmileCore tidak bertanggung jawab atas
   model bisnis, alur kerja organisasi, atau data domain yang ditulis di aplikasi.

Laporan audit dan bukti ada di
[`../audits/2026-12-01-framework-scope.md`](../audits/2026-12-01-framework-scope.md).

## Konsekuensi

Positif:

- Batas kontribusi jelas: package baru harus generik dan dapat dipakai aplikasi apa pun.
- Pengguna tidak salah mengira SmileCore sebagai CMS/app builder atau aplikasi siap pakai.
- Skeleton dan contoh tetap ada untuk belajar/test tanpa mengubah identitas produk.
- Generator tetap menjadi fitur framework karena hasilnya adalah kode aplikasi biasa.

Negatif / biaya:

- Setiap fitur baru harus diuji: apakah masuk package generik atau harus menjadi contoh.
- Dokumentasi harus terus menjaga istilah; “aplikasi” tidak boleh dipakai tanpa konteks.
- Skeleton dan contoh menambah ukuran repo serta harus diuji agar tidak dianggap produk.
- Menghapus contoh akan menghilangkan bahan tutorial; karena itu contoh dipelihara sebagai
  artefak, bukan dijadikan inti.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Menjadi app builder/no-code | Mengubah produk menjadi aplikasi; bertentangan dengan fokus framework |
| Mengirim aplikasi admin siap pakai | Domain dan data menjadi tanggung jawab framework, bukan aplikasi |
| Menghapus semua contoh dan skeleton | Menghilangkan bahan belajar dan fixture E2E yang sudah diuji |
| Membiarkan bahasa “membuat aplikasi lengkap” | Membuat salah paham produk dan mengundang fitur domain ke inti |
| Menambah package per aplikasi | Menggandakan domain di inti dan melanggar aturan dependensi satu arah |

## Rujukan

- `docs/architecture/blueprint.md` §0, §2.3, §11
- `docs/architecture/decisions.md` D22
- `docs/architecture/audits/2026-12-01-framework-scope.md`
