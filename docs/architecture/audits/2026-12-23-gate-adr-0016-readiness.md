# Audit kesiapan gate ADR-0016 menuju `1.0.0` final (23 Desember 2026)

**Kesimpulan:** enam kriteria [ADR-0016](../adr/0016-framework-first.md) sudah terpenuhi
di kode dan CI, dengan beberapa catatan kecil. Satu bukti lingkungan masih terbuka:
**uji VPS nyata (Nginx + PHP-FPM, service/cron)**. Karena itu `1.0.0` final belum boleh
ditetapkan; versi tetap `1.0.0-rc3`. Laporan ini baru dan tidak mengubah laporan audit
tanggal 1–2 Desember 2026 yang sudah dibekukan.

**Tindak lanjut 23 Desember 2026 (setelah audit ini ditulis):**
- Kerapian dokumen selesai di commit `88e462a`: status `README.md` menyebut gate ADR-0016,
  rentang keputusan menjadi D1–D23, dan daftar "Belum tersedia" di `CHANGELOG.md` memuat
  queue Redis serta edit profil UI generator.
- Celah penjagaan API berkurang: exit code exception CLI tak tertangani dikunci test di
  commit `88e462a`, urutan signature method publik dikunci test di commit `2000d66`, dan
  key config yang dibaca lewat helper package kini tercatat di §2c `docs/api-php.md` serta
  diperiksa test di commit `ed7a9ee`. Path output tiap stub kini tercatat di kolom ketiga
  §2f dan kelengkapannya diperiksa test di commit `0289f2c`; path nyata yang ditulis
  generator diuji test integrasi generator. Tidak ada batas kontrak API yang masih terbuka
  di audit ini.
- Gate lokal 23 Desember 2026 pada commit `889938b`: PHPUnit `563 tests, 4 skipped`;
  PHPStan tanpa error; PHP-CS-Fixer `0 of 365 files`.
- Addendum bukti rc3 dan status laporan Fase 12 ada di
  [addendum 23 Desember 2026](2026-12-23-rc3-evidence-addendum.md), termasuk benchmark baru.
- DAST ZAP baseline 23 Desember 2026 sudah dijalankan:
  [addendum ZAP baseline](2026-12-23-zap-baseline-addendum.md). Temuan kode
  (`X-Content-Type-Options` pada aset statis) sudah diperbaiki di router `smile serve` dan
  contoh Nginx; sisanya lingkungan (`expose_php`/versi PHP), trade-off CSP yang
  terdokumentasi, dan hotspot/informasi. Run ulang: 1 High, 1 Medium, 1 Low, 2 Info.
  Setelah itu `ResponseEmitter` dan router `smile serve` menghapus `X-Powered-By` sebelum
  mengirim respons (diuji di `tests/Unit/Http/ResponseEmitterTest.php` dan
  `VersionServeCommandTest`); run ZAP ulang menjadi 0 High, 1 Medium, 0 Low, 2 Info. Versi
  PHP di server tetap harus memakai rilis patch terbaru.
- Rilis `1.0.0-rc4` (24 Desember 2026) menerbitkan perbaikan header pasca rc3 ke delapan
  repo split dan Packagist; bukti ada di
  [addendum rilis rc4](2026-12-24-rc4-release-addendum.md). Gate `1.0.0` final tetap
  menunggu bukti eksternal.
- Cek SuperSMA dan uji ulang performa/keamanan 24 Desember 2026: folder SuperSMA baru
  berisi master prompt tanpa kode aplikasi; `tests/Security` lulus 69 test, `composer audit`
  bersih. Satu celah ditutup: request anonim yang tidak memakai session tidak lagi
  membuat file session atau cookie (sebelumnya 200 file untuk 200 request benchmark).
  Detail dan angka ada di
  [addendum cek SuperSMA](2026-12-24-supersma-test-perf-security.md).
- Masih terbuka: uji VPS nyata, uji ulang shared hosting dengan rc4, bukti email produksi,
  dan keputusan pentest eksternal.

## Status per kriteria gate

| Kriteria ADR-0016 | Status | Bukti |
|---|---|---|
| Semua paket inti punya implementasi, test, dan dokumentasi; tidak ada paket metadata-only | **Lulus** | Tujuh paket inti berisi kode nyata: framework 154 file PHP, cli 76, auth 49, smile 11, landing-studio 11, ui-generator 2, theme-aurora 2 PHP + 72 file tema. Semua punya `README.md` (20–190 baris) dan panduan di `docs/` (`cli.md`, `bake.md`, `auth.md`, `landing-studio.md`, `theme-aurora.md`, `ui-generator.md`, `api-php.md`). `packages/appskeleton` adalah templat, bukan paket inti. `packages/testing` sudah dihapus. |
| API publik stabil; perubahan breaking memakai jalur versi/ADR | **Lulus dengan catatan** | `docs/api-php.md` (2.207 baris) membekukan daftar kelas (§2), 1.654 baris signature (§2b), config key (§2c), command CLI (§2d), skema auth (§2e), stub (§2f), dan `@deprecated` (§2g), serta kebijakan BC. Tiga test kontrak (13 method) membandingkan dokumen dengan kode. Tidak ada API `@deprecated`. Catatan: §6 menyatakan tiga area masih dijaga review, belum otomatis — path output stub, config key lewat helper package, dan exit code exception handler global. |
| Full PHPUnit, PHPStan, PHP-CS-Fixer lulus | **Lulus** | Gate lokal commit rilis `fa21fb9`: PHPUnit `557 tests, 6054 assertions, 4 skipped`; PHPStan `[OK] No errors`; PHP-CS-Fixer `0 of 364 files`. CI run `51282967317` (tag `1.0.0-rc3`) sukses: quality (PHP 8.5), PHP 8.4/8.5 × MySQL 8.0/MariaDB 10.6, PHP 8.6 eksperimental, dan Browser E2E. CI `51289732602` dan Docs `51289732562` pada `main` terbaru (`b4a3dcd`) juga sukses. Empat skip lokal hanya test queue di MariaDB 10.4; sel 10.6/8.0 di CI menjalankannya. |
| Alur CLI/kernel/generator utama diuji end-to-end | **Lulus** | Test integrasi mencakup `smile new` (5), `auth:install` (3), generator Bake (9 + 5), UI generator (6), Landing Studio (8), `api:docs` (4), tutorial (2), templat app (2), `queue:work`, `schedule:run`, `route:cache`, `db:backup`, `config:cache`, `log:rotate`, `theme:*`, `proxy:cloudflare`. Playwright (3 test) menguji login admin, navigasi hash, CRUD panel, dan API admin di CI. `php smile serve` pada proyek bersih juga diuji manual 23 Desember 2026 (`GET /` → 200). Catatan: jalur `php -S` yang memblokir tidak diuji otomatis; yang diuji otomatis adalah validasi opsi dan deteksi proyek. |
| Dokumentasi API sinkron dengan kode | **Lulus dengan catatan** | `bash tools/check-openapi.sh` lulus (`docs/openapi.json` dan hasil generator sinkron); tiga test kontrak API lulus; tabel exit code CLI, default config, skema auth, placeholder stub, dan permukaan command dibandingkan otomatis. Catatan yang sama dengan baris API publik: tiga area di `docs/api-php.md` §6 belum ditegakkan test. Klaim faktual panduan tidak diverifikasi ulang seluruhnya dalam audit ini. |
| Tidak ada placeholder yang disamarkan sebagai fitur selesai | **Lulus dengan catatan** | `CHANGELOG.md` bagian "Belum tersedia" mendaftar fitur yang sengaja tidak ada (ORM lanjutan, daemon queue, Aurora lanjutan, `smile test`, `upgrade:check`, `key:generate`); `docs/frontend.md` §9 dan `docs/security.md` §11 mencatat batas lain; `profile.stub` menyatakan edit profil belum tersedia di v1; command tidak terdaftar dijaga test kontrak CLI. Catatan: batas di `docs/security.md` (Redis queue belum ada) dan `docs/frontend.md` (edit profil v1) belum dicerminkan di daftar "Belum tersedia" `CHANGELOG.md`. |

## Bukti lingkungan dan rilis

| Pemeriksaan | Status | Bukti |
|---|---|---|
| Matriks PHP × database | **Lulus** | Audit 13–14 Desember 2026 menutup sel PHP 8.4/8.5 × MariaDB 10.6.28 dan MySQL 8.0.46; sel PHP 8.6 berjalan di CI sebagai job eksperimental dan sukses pada run `51282967317`. PHP 8.3 ditutup sebagai tidak berlaku karena baseline `>=8.4.1` (ADR-0018). |
| Shared hosting nyata | **Lulus, perlu uji ulang rc3** | hPanel Hostinger 12 Desember 2026 (LiteSpeed, PHP 8.4.28, MariaDB 12.3.4): `doctor` 10 OK, `migrate --force`, request log, HSTS, cookie `Secure`, redirect HTTPS lulus. Probe live 23 Desember 2026: `/` dan `/students` 200, header HSTS/CSP/cookie `Secure`/`X-Request-ID` ada. Aplikasi live belum diverifikasi menjalankan kode `1.0.0-rc3`. |
| Apache + `.htaccess` | **Lulus (lokal)** | Apache 2.4.56 dengan `mod_php` dan PHP-FPM (15 Desember 2026) lulus untuk routing, header, CSRF, error produksi, log. Belum di akun shared hosting Apache nyata; handler CGI/DSO/FCGI/suPHP/LSAPI panel tidak diuji. |
| **VPS nyata (Nginx + PHP-FPM, systemd/supervisor, cron)** | **Belum** | Belum ada server; audit matriks 13–14 Desember 2026 dan laporan kompatibilitas 2 Desember 2026 mencatatnya sebagai syarat gate Fase 12 yang masih terbuka. |
| Rilis paket | **Lulus** | Delapan repo split dan Packagist memuat `1.0.0-rc`, `1.0.0-rc2`, `1.0.0-rc3`; `check-packagist.sh --version=1.0.0-rc3` lulus; `create-project` bersih menjalankan `version` (`SmileCore 1.0.0-rc3`), `route:list` (5 route), `doctor` (10 OK), `migrate` (5 migration), `serve` (HTTP 200), dan `composer audit` bersih; 7 arsip rilis + `SHA256SUMS` valid. |
| CI pada tag | **Lulus dengan catatan** | CI `51282967317` dan Clean create-project `51282967667` sukses pada tag `fa21fb9`. Workflow Docs pada tag itu gagal karena tautan audit; tautan diperbaiki di `854ab4b` dan Docs/CI hijau setelahnya. Tag tidak dipindah (Packagist immutable). |

## Celah yang tersisa

### Wajib sebelum `1.0.0` final

1. **Uji VPS nyata** — pasang proyek di Nginx + PHP-FPM, jalankan `doctor`, `migrate`,
   `serve` lewat FPM, header keamanan, `config:cache`, cron `log:rotate`/`db:backup`,
   `php smile serve` bukan bagian VPS. Catat hasil di laporan bertanggal baru. Prosedur
   siap pakai ada di [Uji VPS (Nginx + PHP-FPM)](../../vps-test.md).
2. **Uji ulang shared hosting dengan kode `1.0.0-rc3`** — hostinger/live saat ini belum
   membuktikan kode rc3. Jalankan `doctor`, `migrate:status`, request log untuk respons
   galat, dan cek versi framework. Sisa dari uji 12–15 Desember yang belum ditutup:
   - jalur exception middleware global (`StartSession`) memakai `request_id` sama di
     respons dan log baru diuji otomatis, belum di server;
   - cron `log:rotate` dan permission `640` setelah rotasi belum dijalankan;
   - `TRUSTED_PROXIES`/Cloudflare belum diuji di hosting;
   - handler CGI/DSO/FCGId/suPHP/LSAPI cPanel belum diuji (baru LiteSpeed nyata dan
     Apache lokal mod_php/PHP-FPM).

### Perlu keputusan atau tindak lanjut ringan

3. **Laporan lama sudah tidak sinkron dengan kode rc3** (dokumen dibekukan; jangan edit,
   buat addendum bertanggal baru):
   - laporan keamanan 2 Desember 2026 masih mencatat "tidak ada 2FA TOTP" (F-01), reset
     password lewat file (F-02), dan upload tanpa antivirus/re-encode (F-06); ketiganya
     kini tersedia/opsional di kode;
   - laporan kompatibilitas 2 Desember 2026 masih menyebut PHP 8.3 dan "CI belum
     dijalankan"; laporan performa 2 Desember 2026 masih memakai data lama.
4. **Keamanan lanjutan**: DAST lokal Nuclei sudah dijalankan 22 Desember 2026 (temuan
   `htaccess-config` sudah diperbaiki); ZAP baseline belum (Docker tidak tersedia) dan
   pentest eksternal belum ada. Putuskan: jalankan pentest ringan sebelum `1.0.0` final
   atau terima risiko secara tertulis.
5. **Email produksi**: pengiriman email reset/verifikasi lewat SMTP atau `mail()` nyata
   belum dibuktikan di hosting; checklist deployment masih meminta binding mailer
   produksi. `mail:test` tersedia untuk operator.
6. **Tutup celah penjagaan API atau terima tertulis**: path output stub, config key lewat
   helper package, exit code exception handler global, dan urutan method belum ditegakkan
   test (dokumentasi sudah menyatakannya di `docs/api-php.md` §6).
7. **Kerapian dokumen**:
   - `README.md` bagian "Project status" menyebut `1.0.0` final menunggu "public API
     freeze and public release checklist", belum menyebut gate ADR-0016;
   - `docs/README.md` menyebut register keputusan "D1–D21" dan
     `docs/architecture/README.md` "D1–D20", padahal `docs/architecture/decisions.md`
     memuat D1–D23;
   - `CHANGELOG.md` bagian "Belum tersedia" belum memuat batas Redis queue dan edit profil
     UI generator yang sudah dicatat di `docs/security.md` dan `docs/frontend.md`.
8. **Grafik PHP 8.6**: job CI berstatus eksperimental (`continue-on-error`). Tidak
   memblokir menurut blueprint, tetapi hasil pada tag mencatat sukses; tetap dipantau.

## Metode

- Membaca ADR-0016, blueprint §17, `docs/release.md`, `CHANGELOG.md`, dan laporan audit
  1–22 Desember 2026.
- Menghitung isi paket, memeriksa README/panduan, membaca test kontrak API dan E2E,
  memeriksa workflow CI, serta memeriksa hasil gate dan run CI yang tercatat.
- Probe HTTP read-only ke `https://smilecore.caklogik.my.id/` dan `/students` untuk
  memastikan aplikasi live masih merespons dengan header keamanan.
- Tidak ada perubahan kode, fitur, atau API dalam audit ini.

## Rujukan

- [ADR-0016 — Framework-first](../adr/0016-framework-first.md)
- [Audit kesiapan 1 Desember 2026](2026-12-01-framework-readiness.md)
- [Matriks MariaDB 10.6](2026-12-13-mariadb-10.6-matrix.md) dan
  [MySQL 8.0](2026-12-14-mysql-8.0-matrix.md)
- [Audit perbaikan 22 Desember 2026](2026-12-22-audit-perbaikan.md)
- [Uji shared hosting](../../shared-hosting-test.md), [API PHP publik](../../api-php.md),
  [Rilis](../../release.md), [Deployment](../../deployment.md)
