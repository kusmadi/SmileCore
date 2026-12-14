# Audit — Batas framework vs aplikasi (1 Desember 2026)

**Kesimpulan:** package inti tetap berupa advanced web framework; tidak ditemukan
controller/model bisnis di package inti. Yang ditemukan adalah **klaim dokumentasi dan nama
template** yang bisa dibaca sebagai “SmileCore adalah aplikasi/pembuat aplikasi”. Klaim itu
sudah diperbaiki dan batasnya dicatat di [ADR-0015](../adr/0015-framework-not-application.md)
(D22).

## Metode

- Membaca visi/README/blueprint dan modul belajar.
- Mencari istilah `membuat aplikasi`, `aplikasi web`, `app builder`, `full-stack`,
  `aplikasi SmileCore`, dan nama domain contoh (`sekolah`, `siswa`, `buku tamu`).
- Memeriksa isi package inti terhadap controller/model/namespace `App\`.
- Membedakan package inti, stub generator, skeleton, contoh, dan fixture test.

## Temuan

| # | Tingkat | Lokasi | Temuan | Tindakan |
|---|---|---|---|---|
| 1 | Tinggi | `SmileCore.md` §2 | “SmileCore bukan sekadar framework PHP” dan “ekosistem yang membantu developer membuat aplikasi lengkap” | Visi ditulis ulang: advanced web framework; aplikasi tetap milik developer; ADR-0015 ditautkan |
| 2 | Sedang | `README.md` | Tidak ada pernyataan eksplisit bahwa produk bukan aplikasi/CMS | Ditambahkan paragraf fokus dan non-goal |
| 3 | Sedang | `packages/appskeleton/README.md`, `composer.json` | Menyebut “Aplikasi SmileCore” tanpa penjelasan template | Disebut “skeleton aplikasi minimal”; bukan produk, fitur bisnis di kode aplikasi |
| 4 | Rendah | `examples/README.md` | “aplikasi SmileCore nyata” dapat dibaca sebagai produk yang dikirim | Ditegaskan contoh adalah bahan belajar/uji, bukan produk inti |
| 5 | Rendah | `docs/learning/01-dasar-framework.md` | “framework PHP untuk aplikasi web” tanpa batas package vs aplikasi | Ditambahkan batas fokus framework dan aplikasi ditulis developer |
| 6 | Info | `docs/architecture/blueprint.md` §0 | Menyebut aplikasi SuperSMA sebagai pengguna package | Ditambahkan kalimat bahwa SmileCore sendiri bukan aplikasi |
| 7 | Info | `examples/DataSiswa`, `packages/appskeleton`, `tests/e2e/setup.php` | Ada aplikasi contoh/fixture yang berjalan | Dipertahankan sebagai bahan belajar/uji; bukan produk inti |
| 8 | Info | `packages/ui-generator`, `packages/landing-studio` | Menghasilkan panel/landing page | Dianggap fitur framework (generator), bukan aplikasi hosted |

## Bukti teknis

- `packages/framework`, `packages/cli`, `packages/bake`, `packages/auth`,
  `packages/ui-generator`, dan `packages/landing-studio` tidak memiliki controller/model
  domain seperti `Student`, `Guestbook`, `Order`, atau `Invoice`.
- Namespace `App\` hanya muncul di stub generator, `packages/appskeleton`, contoh, dan
  fixture test — tempat yang memang menghasilkan/menjalankan kode aplikasi.
- `examples/DataSiswa` memakai package lewat Composer dan tidak menyentuh source inti.
- `tests/e2e/setup.php` membuat aplikasi sementara untuk browser test; bukan produk.

## Batas yang berlaku setelah audit

1. Package inti hanya berisi kemampuan generik yang dapat dipakai aplikasi apa pun.
2. Domain bisnis harus berada di kode aplikasi (`App\...`), bukan di package.
3. Skeleton, contoh, tutorial, dan fixture test harus disebut sebagai artefak belajar/uji.
4. Generator boleh menghasilkan kode aplikasi, tetapi tidak menjalankan aplikasi hosted.
5. Dokumentasi tidak boleh menyebut SmileCore sebagai aplikasi, CMS, no-code builder, atau
   layanan SaaS tanpa koreksi.

## Tindak lanjut

- ADR-0015 dan D22 ditambahkan ke register keputusan.
- ADR-0016/D23: contoh web dan kurikulum aplikasi dibekukan sampai gate framework
  (API stabil, semua paket inti selesai, test/PHPStan/CS lulus) terpenuhi.
- ADR index, README, docs index, blueprint, modul belajar, dan meta package diperbarui.
- Audit berikutnya: setiap package baru diperiksa apakah generik; setiap contoh baru diberi
  label “contoh/uji”.
