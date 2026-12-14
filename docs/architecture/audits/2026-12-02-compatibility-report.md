# Compatibility test — Fase 12 (2 Desember 2026)

**Kesimpulan:** kompatibilitas **baru terbukti sebagian**. Satu kombinasi (PHP 8.4.24 +
MySQL 9.7.1) menjalankan suite penuh tanpa kegagalan. Kombinasi yang dideklarasikan untuk
rilis (PHP 8.3–8.5 × MySQL 8.0 / MariaDB 10.6) sudah punya workflow CI, tetapi belum
dijalankan pada sesi ini, jadi belum boleh dinyatakan lulus untuk gate Fase 12.

## 1. Dukungan yang dideklarasikan

| Komponen | Dukungan resmi | Sumber |
|---|---|---|
| PHP | ≥ 8.3; matriks CI 8.3, 8.4, 8.5 (kanonis 8.5); 8.6 target *forward compatibility* | `README.md`, `docs/architecture/blueprint.md` |
| Database | MySQL 8.0+ / MariaDB 10.6+ (hanya MySQL/MariaDB, D11) | `README.md`, ADR/D11 |
| Web server | PHP-FPM/CGI di shared hosting; Nginx + PHP-FPM di VPS | blueprint §15 |
| Frontend | Svelte 5 + Vite (dev/CI saja; server tanpa Node) | ADR-0008/0014 |

## 2. Matriks CI yang didefinisikan

`.github/workflows/ci.yml`, job `php`:

| Dimensi | Nilai |
|---|---|
| PHP | `8.3`, `8.4`, `8.5` |
| Database | `mysql:8.0`, `mariadb:10.6` |
| Kombinasi | 6 (fail-fast dimatikan agar semua sel terlihat) |
| Langkah | `composer install`, buat `smilecore_test`, `vendor/bin/phpunit` penuh |
| Job lain | `quality` (PHP 8.3: PHPStan, PHP-CS-Fixer, OpenAPI) dan `e2e` (PHP 8.3 + MySQL 8.0: Playwright) |

## 3. Hasil yang benar-benar dieksekusi

| Sel | Status | Bukti |
|---|---|---|
| PHP 8.4.24 + MySQL 9.7.1 (mesin pengembangan) | **Lulus** | `OK (338 test, 3244 assertion)`, 1 m 35 s |
| PHP 8.4.24, ekstensi wajib | **Lulus** | `composer check-platform-reqs`: `php 8.4.24 success`, `pdo_mysql`, `mbstring`, `fileinfo`, `intl`, `curl`, `dom`, `tokenizer` tersedia |
| `composer audit` | **Lulus** | Tidak ada advisory |
| PHP 8.4.24 + MySQL 9.7.1, `smile benchmark` | **Lulus** | Lihat [performance report](2026-12-02-performance-report.md) |

MySQL 9.7.1 berada di atas minimum yang didukung (8.0) dan dipakai untuk pengembangan;
ini bukan pengganti uji MySQL 8.0.

## 4. Sel yang belum dijalankan

| Sel | Status | Alasan |
|---|---|---|
| PHP 8.3 + MySQL 8.0 | **Belum** | Hanya PHP 8.4 terpasang di mesin ini; workflow CI belum dijalankan pada sesi ini |
| PHP 8.4 + MySQL 8.0 | **Belum** | MySQL lokal 9.7.1, bukan 8.0 |
| PHP 8.5 + MySQL 8.0 | **Belum** | PHP 8.5 tidak terpasang |
| PHP 8.3/8.4/8.5 + MariaDB 10.6 | **Belum** | Tidak ada MariaDB/Docker di mesin ini |
| Shared hosting nyata (PHP-FPM/CGI, `.htaccess`, permission) | **Belum** | Butuh akun hosting; bagian dari gate Fase 12 |
| VPS nyata (Nginx, systemd/supervisor, cron) | **Belum** | Butuh server; bagian dari gate Fase 12 |
| PHP 8.6 | **Belum** | Target *forward compatibility*, belum masuk CI |

## 5. Risiko yang perlu diperhatikan saat CI dijalankan

1. **MariaDB 10.6**: perbedaan DDL/JSON dan perilaku `information_schema` dapat
   menggagalkan migration/generator test. MariaDB memperlakukan `JSON` sebagai alias
   `LONGTEXT`; test yang mengandalkan tipe JSON ketat bisa berbeda hasil.
2. **PHP 8.5**: deprecation baru dan perubahan perilaku internal dapat muncul sebagai
   warning; `phpunit.xml` memakai `failOnWarning=true`, jadi warning akan menggagalkan CI.
3. **MySQL 8.0**: fitur yang hanya ada di 9.x (mis. perilaku `mysqladmin`/GTID) tidak
   boleh dipakai. `db:backup` sudah membedakan MySQL dan MariaDB untuk
   `--set-gtid-purged`.
4. **Ekstensi**: CI memasang `mbstring, pdo_mysql, fileinfo, intl, curl, dom, xml,
   tokenizer`; lingkungan produksi harus menyediakan set yang sama (lihat `smile doctor`).

## 6. Kesimpulan dan langkah berikutnya

- Kompatibilitas yang terbukti saat ini: **PHP 8.4 + MySQL 9.7.1** (suite penuh), plus
  audit dependency bersih.
- Gate Fase 12 menuntut uji shared hosting dan VPS nyata serta matriks PHP/database;
  keduanya **belum** terpenuhi.
- Langkah: jalankan workflow CI (6 sel), catat hasil per sel di tabel §3/§4, lalu ulangi
  suite dan `smile benchmark` di satu akun shared hosting dan satu VPS. Setelah itu
  perbarui laporan ini dan audit readiness.
