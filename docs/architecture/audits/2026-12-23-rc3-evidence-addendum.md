# Addendum bukti `1.0.0-rc3` dan status laporan Fase 12 (23 Desember 2026)

Laporan audit 2 Desember 2026 (keamanan, kompatibilitas, performa) dibekukan dan tidak
diubah. Addendum ini mencatat bukti terbaru per 23 Desember 2026 serta bagian laporan lama
yang sudah tidak berlaku. Lihat juga
[audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md).

## 1. Keamanan

Perubahan setelah audit 2 Desember 2026:

- **2FA TOTP tersedia** (RFC 6238): secret 20 byte terenkripsi AES-256-GCM, 10 kode
  pemulihan sekali pakai, klaim atomik untuk TOTP dan kode pemulihan, batas 5 kegagalan per
  pengguna+IP, dan kewajiban 2FA untuk role `is_system` lewat
  `auth.two_factor.require_system_roles`. Temuan lama F-01 ("tidak ada 2FA TOTP") tidak
  berlaku lagi.
- **Reset password dan verifikasi email memakai mailer notifikasi**, bukan file tautan.
  Default `MAIL_TRANSPORT=log`, tersedia `mail()` dan adapter SMTP/API di aplikasi; perintah
  `php smile mail:test` tersedia. Temuan lama F-02 tidak berlaku lagi; pengiriman nyata ke
  kotak masuk di hosting belum dibuktikan.
- **Upload**: re-encode gambar dan pemindaian antivirus ClamAV opsional tersedia; temuan
  lama F-06 ("upload tanpa antivirus/re-encode") tidak berlaku lagi.
- **Audit perbaikan 22 Desember 2026** ([laporan](2026-12-22-audit-perbaikan.md)):
  - A-01–A-03: parsing waktu UTC untuk `LoginThrottle`, `TwoFactor`, dan `RememberMe`.
  - A-04: ability token API kosong/rusak tidak lagi menjadi wildcard `*`.
  - A-05: klaim atomik kode TOTP dan kode pemulihan 2FA.
  - A-06: `OAuthController` memakai variabel email terverifikasi yang benar.
  - A-07: router `smile serve` menolak dotfile di `public/` kecuali `/.well-known`;
    `/.htaccess` dan `/.env` menjawab 404.
- **DAST lokal (Nuclei, 22 Desember 2026)**: 11 temuan, semuanya `info`; temuan
  `htaccess-config` sudah diperbaiki (A-07).
- **`composer audit` pada proyek bersih `1.0.0-rc3` (23 Desember 2026)**: tidak ada advisory.

Risiko residual yang masih diterima untuk rc: throttle per IP/email+IP tidak menahan
serangan terdistribusi; tidak ada pencabutan per-session; endpoint `api/*` yang dikecualikan
dari CSRF harus stateless; rotasi log dan retensi backup bergantung cron operator; tidak ada
endpoint `report-uri`/`report-to` CSP; **ZAP baseline belum dijalankan** (Docker tidak
tersedia) dan **pentest eksternal belum ada**.

## 2. Kompatibilitas

| Item | Bukti terbaru |
|---|---|
| Baseline PHP | `>=8.4.1` (ADR-0018). PHP 8.3 bukan target; ditutup sebagai tidak berlaku. |
| CI pada tag `1.0.0-rc3` | Run `51282967317` sukses: quality (PHP 8.5), PHP 8.4/8.5 × MySQL 8.0/MariaDB 10.6, PHP 8.6 eksperimental, Browser E2E (Playwright 3 test). |
| Matriks database | Audit [MariaDB 10.6](2026-12-13-mariadb-10.6-matrix.md) dan [MySQL 8.0](2026-12-14-mysql-8.0-matrix.md) lulus untuk PHP 8.4 dan 8.5; lokal juga MariaDB 10.4.28. |
| Shared hosting | hPanel Hostinger 12 Desember 2026 (LiteSpeed, PHP 8.4.28): `doctor` 10 OK, `migrate --force`, request log, HSTS, cookie `Secure`, redirect HTTPS lulus. |
| Apache lokal | Apache 2.4.56 + `mod_php` dan PHP-FPM (14–15 Desember 2026) lulus untuk routing, header, CSRF, error produksi, log. |
| Live probe (23 Desember 2026) | `https://smilecore.caklogik.my.id/` dan `/students` → 200; header HSTS, CSP, cookie `Secure; HttpOnly; SameSite=Lax`, dan `X-Request-ID` ada. |
| Instalasi bersih rc3 (23 Desember 2026) | `create-project` dari Packagist lulus; `php smile version` → `SmileCore 1.0.0-rc3`; `route:list` 5 route; `doctor` 10 OK; `migrate` 5 migration; `migrate:status` lulus; `serve` `GET /` → 200; `composer audit` bersih. |

Masih terbuka: **VPS nyata (Nginx + PHP-FPM, service/cron) belum diuji**; shared hosting
belum diuji ulang dengan kode rc3; `TRUSTED_PROXIES`/Cloudflare, cron `log:rotate` +
permission 640, dan handler cPanel selain LiteSpeed belum diuji; pengiriman email nyata
belum dibuktikan.

## 3. Performa

- **Uji beban lokal k6 (22 Desember 2026)**: `tools/k6-example.js`, 10 VU, 15 detik,
  `PHP_CLI_SERVER_WORKERS=4`: 600 request, error rate 0,00%, 1.800 check lulus, rata-rata
  245,7 ms, p95 433,2 ms. Ini server pengembangan PHP loopback, bukan kapasitas produksi.
- **Budget aset Aurora**: `verify-dist.mjs` (23 Desember 2026): CSS 8,1 kB gzip, JS 53,1 kB
  gzip, di bawah anggaran 30 kB/80 kB.
- **Mikrobenchmark baru kode rc3 (23 Desember 2026)**: proyek bersih dari Packagist,
  PHP 8.4.23 CLI (XAMPP), MariaDB 10.4.28 lokal, 3 run `php smile benchmark
  --iterations=1000`:

| Operasi | Median rata-rata (ms) | Rentang (ms) | Ops/detik (median) |
|---|---:|---:|---:|
| bootstrap | 98,2974 | 39,5948–195,4561 | 10 |
| config-load | 9,0201 | 2,6181–10,3827 | 111 |
| route-dispatch | 0,1180 | 0,0252–0,1436 | 8.473 |
| http-kernel | 13,1569 | 9,6432–13,5439 | 76 |
| cache-put-get | 4,4688 | 3,8886–6,0274 | 224 |
| db-select-1 | 0,9479 | 0,8137–1,2230 | 1.055 |

  Memori puncak 8,00 MB pada ketiga run. Angka ini **tidak sebanding langsung** dengan
  baseline 2 Desember 2026 (PHP 8.4.24 Homebrew, MySQL 9.7.1, beban mesin berbeda) dan
  semuanya lebih tinggi; penyebabnya belum diisolasi sehingga belum bisa disebut regresi.
  Perlu pengukuran ulang pada lingkungan yang sama sebelum menyimpulkan tren.

## 4. Cara membaca laporan lama

- [Security audit 2 Desember 2026](2026-12-02-security-audit.md): temuan F-01, F-02, dan
  F-06 sudah tidak berlaku; rekomendasi 2FA dan mailer sudah dikerjakan. Sisa yang masih
  relevan: throttle per akun, DAST/pentest, `report-uri` CSP, dan rotasi log/backup oleh
  operator (dokumentasi sudah ada di `docs/deployment.md`).
- [Compatibility report 2 Desember 2026](2026-12-02-compatibility-report.md): klaim PHP 8.3
  dan "CI belum dijalankan" sudah usang; gunakan ADR-0018, audit matriks 13–14 Desember,
  dan tabel §2 di atas.
- [Performance report 2 Desember 2026](2026-12-02-performance-report.md): tetap menjadi
  baseline pertama; angka baru ada di §3 dengan catatan perbedaan lingkungan.
