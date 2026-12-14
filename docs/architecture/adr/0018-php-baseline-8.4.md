# ADR-0018 — Baseline PHP 8.4.1 (diuji 8.4–8.6)

- **Status:** Diterima
- **Tanggal:** 2026-12-06
- **Keputusan terkait:** D1, D18, D22
- **Menggantikan:** [ADR-0017](0017-php-baseline-8.5.md)

## Konteks

ADR-0017 menetapkan PHP 8.5 sebagai minimum karena dependency `composer.lock`
menuntut `>=8.4.1` dan 8.4 dianggap belum teruji. Setelah 8.4.28 tersedia dan
seluruh suite dijalankan ulang di 8.4, tidak ada sintaks atau perilaku 8.5 yang
dipakai framework. Menahan baseline di 8.5 mempersempit jangkauan hosting
(panel dan distro masih banyak menyediakan 8.4) tanpa manfaat teknis.

PHP 8.4.1 dipilih sebagai batas karena itu lantai sebenarnya dari dependency
terkunci; `>=8.4` akan lolos di Composer tetapi gagal pada `platform_check`.

## Keputusan

1. `composer.json` root, delapan package, dan contoh memakai `"php": ">=8.4.1"`.
2. `Application::MINIMUM_PHP` = `8.4.1`; `php smile doctor` menampilkan batas itu.
3. Matriks CI: 8.4 dan 8.5 penuh (MySQL 8.0/MariaDB 10.6), PHP 8.6 tetap job
   eksperimental `continue-on-error` untuk *forward compatibility*.
4. Fitur bahasa 8.4 (property hooks, asymmetric visibility, `new` tanpa
   tanda kurung) boleh dipakai; sintaks khusus 8.5/8.6 tetap dilarang di inti.
5. PHP-CS-Fixer tetap dijalankan pada 8.5 (dukungan runtime 8.6 belum ada) dan
   hasilnya identik untuk kode 8.4.

## Konsekuensi

- Pengguna PHP 8.4.1+ dapat memasang SmileCore; 8.3 tetap ditolak oleh dependency.
- Tiga versi diuji: 8.4 (minimum), 8.5 (kanonis dev), 8.6 (eksperimental).
- Dokumen, CI, dan wrapper lokal wajib menyebut baseline 8.4.1, bukan 8.5.

## Verifikasi

- `make check84` (PHPUnit, PHPStan, PHP-CS-Fixer) dan `make e2e84`.
- Matriks CI 8.4/8.5 berjalan pada MySQL 8.0 dan MariaDB 10.6.
- Lokal (macOS Intel): XAMPP `php84` 8.4.23, binary statis di
  `/Applications/XAMPP/xamppfiles/php84/bin/php`, adalah default `make` dan
  `./tools/php84`; gate lulus `346 tests, 3799 assertions, 4 skipped`, PHPStan
  `[OK]`, CS-Fixer `0/295`, E2E `3 passed`.
