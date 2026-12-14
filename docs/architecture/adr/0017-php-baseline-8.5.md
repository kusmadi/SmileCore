# ADR-0017 — Baseline PHP 8.5 (diuji 8.5–8.6)

- **Status:** Digantikan oleh [ADR-0018](0018-php-baseline-8.4.md)
- **Tanggal:** 2026-12-06
- **Keputusan terkait:** D1, D18, D22
- **Menggantikan:** [ADR-0001](0001-php-baseline-8.3.md)

## Konteks

ADR-0001 menetapkan `"php": ">=8.3"`, tetapi `composer.lock` sekarang berisi dependency
yang menuntut `>=8.4.1` (dibuktikan `vendor/composer/platform_check.php`). Klaim 8.3
karena itu tidak bisa dipasang: `composer install` pada PHP 8.3/8.4 gagal, dan CLI XAMPP
bawaan (PHP 8.2.4) sudah di bawah minimum.

PHP 8.5.13 tersedia di XAMPP macOS (`/Applications/XAMPP/xamppfiles/php85/bin/php`), dan
PHP 8.6 sudah dirilis 19 November 2026. Seluruh gate sudah dijalankan di PHP 8.5.13 dan
lulus, jadi baseline yang lebih modern tidak menambah risiko yang belum diukur.

## Keputusan

1. `composer.json` semua package serta skeleton aplikasi menetapkan `"php": ">=8.5"`.
2. `SmileCore\Foundation\Application::MINIMUM_PHP` = `8.5.0`; boot menolak runtime lebih
   lama, dan `php smile doctor` menampilkan `PHP >= 8.5.0`.
3. Versi kanonis pengembangan dan job CI `quality`: **PHP 8.5**.
4. Matriks uji: **8.5** (blocking) × MySQL 8.0/MariaDB 10.6, ditambah **8.6** sebagai
   job eksperimental `continue-on-error` (forward compatibility, bukan target minimum).
5. Fitur bahasa 8.4/8.5 kini boleh dipakai di `packages/*/src` (property hooks,
   asymmetric visibility, `new Foo()->bar()` tanpa tanda kurung), tetapi hanya setelah ada
   test dan dokumentasi; tidak ada kewajiban migrasi sintaks.
6. Terminal XAMPP tetap PHP 8.2.4; dokumentasi testing menetapkan pemakaian binary 8.5
   untuk gate lokal.

## Konsekuensi

Positif:

- `composer install` konsisten dengan kenyataan dependency (`>=8.4.1`), tidak ada lagi
  klaim 8.3 yang gagal saat dipasang.
- Fitur 8.4/8.5 tersedia untuk ORM/tooling tanpa menunggu rilis major berikutnya.
- CI berjalan pada versi kanonis, bukan versi minimum yang tidak bisa memasang dependency.

Negatif / biaya:

- Hosting yang masih PHP 8.3/8.4 tidak bisa memakai SmileCore; ini mempersempit
  "Shared Hosting First" dan wajib dicatat di `UPGRADING.md`.
- Pemilik proyek harus memasang PHP 8.5 (XAMPP php85 atau PHP-FPM 8.5).
- Job PHP 8.6 eksperimental menambah satu kombinasi CI; kegagalannya tidak memblokir.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Tetap `>=8.3` dan menurunkan dependency | Menahan tooling (PHPUnit/PHPStan) pada versi lama dan mempertahankan klaim yang gagal dipasang |
| `>=8.4` saja | Sudah tidak bisa menjalankan suite di 8.4 lokal dengan `MINIMUM_PHP` 8.4, tetapi 8.5 adalah kanonis dan tersedia di XAMPP; selisih dukungan keamanan 8.4 vs 8.5 kecil |
| Minimum 8.6 | 8.6 terlalu baru untuk hosting dan belum diuji di lingkungan nyata |

## Rujukan

- [ADR-0001](0001-php-baseline-8.3.md) — baseline sebelumnya (digantikan)
- [ADR-0016](0016-framework-first.md) — gate framework
- `README.md`, `UPGRADING.md`, `docs/testing.md`, `docs/deployment.md`
