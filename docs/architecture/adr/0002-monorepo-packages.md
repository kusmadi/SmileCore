# ADR-0002 — Monorepo `packages/*` yang siap di-split

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D3, D8
- **Menggantikan:** —

## Konteks

Ekosistem SmileCore terdiri dari inti (`framework`) dan lapisan opsional (`cli`, `bake`, `auth`, `ui-generator`, `landing-studio`, `testing`, `theme-aurora`, `app`). Pada fase awal, package-package ini berevolusi bersama: perubahan pada `framework` sering menuntut penyesuaian `cli` dan `bake` dalam commit yang sama.

Memisahkan semuanya ke repository sendiri sejak hari pertama akan menciptakan overhead rilis (tag, sinkronisasi versi, PR lintas repo) pada saat API masih berubah setiap hari.

## Keputusan

1. Satu repository berisi `packages/<nama>/`, masing-masing dengan `composer.json` mandiri, `src/` sendiri, dan namespace PSR-4 sendiri.
2. Root `composer.json` adalah **dev workspace**: `path` repository untuk semua package, autoload-dev untuk `tests/`, script CI — bukan package yang dipublikasikan.
3. Aturan dependensi wajib satu arah: `framework` tidak boleh mem-`require` package ekosistem lain. `cli` bergantung pada `framework`; `bake` pada `framework` + `cli`; `ui-generator` pada `bake`; `landing-studio` pada `framework`. Theme dan starter hanya di-`require` oleh aplikasi.
4. Setiap package harus memenuhi syarat "siap split": tidak ada `require` ke package lain lewat path relatif di luar `composer.json`; tidak ada `use` lintas package kecuali lewat namespace publiknya; aset (stub, migration, view) berada di dalam foldernya sendiri.
5. Metadata split (`tools/split-package.php`, fase lanjut) membaca `.gitattributes` + `composer.json` per package, sehingga split hanya butuh `git subtree split` tanpa refactor.
6. Versi dirilis serentak pada awalnya (`0.x` semua package), dan boleh berbeda setelah 1.0 bila benar-benar perlu.

## Konsekuensi

**Positif**

- Satu PR dapat mengubah framework + CLI + stub secara atomik, dengan satu CI run.
- Autoload `path` repository membuat perubahan langsung terpakai tanpa `composer update` manual.
- Batas package dipaksakan lebih awal, sehingga split nanti murah.

**Negatif / biaya**

- Developer harus disiplin: satu `use` lintas package yang salah tidak langsung terlihat. Mitigasi: job CI `boundary-check` yang memeriksa dependensi antar package terhadap matriks yang diizinkan.
- Riwayat git bercampur; saat split, riwayat per package diambil dengan `git subtree`.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Multi-repo sekarang | Overhead rilis & sinkronisasi tinggi saat API belum stabil |
| Satu package besar (`smilecore/smilecore`) | Memaksa semua pengguna menginstal CLI/Svelte/landing walau tidak dipakai; melanggar prinsip "inti sekecil mungkin" |
| Satu folder `src/` tanpa batas package | Tidak ada jalur split; batas arsitektur hanya konvensi |

## Rujukan

- `docs/architecture/blueprint.md` §2.3, §3.1, §4
- D3, D8 di `docs/architecture/decisions.md`
