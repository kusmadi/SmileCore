# Audit — Kesiapan framework terhadap gate ADR-0016 (1 Desember 2026)

**Kesimpulan:** Gate framework [ADR-0016](../adr/0016-framework-first.md) **belum lulus**.
Pemeriksaan teknis PHPUnit/PHPStan/PHP-CS-Fixer lulus; dokumentasi paket inti sudah
ditutup dan API publik sudah didokumentasikan dengan kebijakan BC. **Tindak lanjut
2 Desember 2026:**
`packages/testing` dihapus karena tidak dipakai; OpenAPI dari route skeleton sekarang
di-commit di `docs/openapi.json` dan diperiksa CI lewat `bash tools/check-openapi.sh`
(`api:docs --check`). README paket `framework`, `cli`, `bake`, dan `auth` ditambahkan,
dan API publik dibekukan di `docs/api-php.md`. Cakupan test command yang sebelumnya
kosong (`config:cache`, `config:clear`, `version`, `serve`, `make:job`, `queue:work`, dan
alur generator bersama) juga sudah ditutup. Signature method dan config key publik kini
dibekukan di §2b/§2c `docs/api-php.md` dan dijaga test kontrak. Empat halaman panduan yang
hilang (`docs/cli.md`, `docs/bake.md`, `docs/auth.md`, `docs/theme-aurora.md`) sudah
ditambahkan dan didaftarkan di sidebar serta tabel `docs/README.md`. Karena itu `1.0.0` belum
boleh ditetapkan; Phase 12 tetap maksimal `1.0.0-rc` sesuai D18.

**Tindak lanjut 5 Desember 2026:** run 4 Desember sempat mencatat `339 tests, 3739
assertions, 4 error, 2 failure` — `SKIP LOCKED` di MariaDB 10.4.28, introspeksi JSON
MariaDB, dan isolasi test migrasi. Ketiganya sudah diperbaiki: `Introspector` mengenali
`longtext` + `json_valid(...)`, `SchemaMigrationTest` membersihkan sisa probe dan menguji
batch relatif, dan `DatabaseQueueDriver` memeriksa versi server serta memberi pesan jelas
(bukan error SQL 1064). Gate terbaru: PHPUnit di MariaDB 10.4.28 `341 tests, 3767
assertions`, 0 error/failure, 4 skipped (test queue yang butuh 10.6+); queue suite di MySQL
8.0.46 `6 tests, 27 assertions`, 1 skipped, sehingga jalur `SKIP LOCKED` terbukti jalan di
server yang mendukung. Gate baseline kini dijalankan di PHP 8.4.24 (Homebrew) dan tetap di PHP 8.5.13
(XAMPP): PHPUnit `346 tests, 3799 assertions, 4 skipped`, PHPStan `[OK] No errors`,
PHP-CS-Fixer `0 dari 295 file`, dan E2E Playwright `3 passed`; tidak ada deprecation
dari kode SmileCore. Baseline PHP diturunkan ke **≥ 8.4.1** lewat
[ADR-0018](../adr/0018-php-baseline-8.4.md), menggantikan
[ADR-0017](../adr/0017-php-baseline-8.5.md)/ADR-0001: `composer.json`,
`Application::MINIMUM_PHP`, job `quality`/`e2e`, dan matriks `php` (8.4 + 8.5, 8.6
eksperimental) diselaraskan. Alasannya nyata: `composer.lock` menuntut `>=8.4.1`
(`vendor/composer/platform_check.php`), jadi klaim `>=8.3` tidak dapat dipasang. MariaDB 10.6+ persis belum bisa dijalankan di mesin ini karena tidak
ada binari macOS x86_64; gate ADR-0016 tetap **belum lulus** karena matriks kompatibilitas
shared hosting/VPS dan browser E2E belum dijalankan.

**Tindak lanjut 6 Desember 2026:** dua gap test/API yang tersisa dari daftar ditutup.
`tests/Integration/ApiDocsCommandTest.php` (4 test) menguji `api:docs` langsung: tulis file,
`--check` sinkron/stale/hilang, mode stdout, versi tidak dikenal, path traversal, luar proyek,
serta alur penuh `bake crud --api` → `api:docs --output` → route `/api/v1/students` muncul →
`--check` gagal setelah route bertambah. Anotasi `@deprecated` kini dibekukan di
`docs/api-php.md` §2g dan dijaga `PublicApiSignatureContractTest`; belum ada API yang
deprecated. Gate terbaru di PHP 8.4.24 (baseline baru, ADR-0018) dan 8.5.13: PHPUnit
`346 tests, 3799 assertions, 4 skipped`, PHPStan `[OK] No errors`, PHP-CS-Fixer
`0 of 295 files`, E2E `3 passed`, OpenAPI sinkron. Sisa yang masih terbuka hanya bukti
lingkungan: matriks MariaDB 10.6+ dan uji shared hosting/VPS.

## Metode

- Membaca ADR-0016, D18/D22/D23, README, blueprint, dan audit batas framework.
- Memeriksa isi `packages/*`, `composer.json`, `src/`, `tests/`, dan `docs/`.
- Menjalankan gate teknis: PHPUnit, PHPStan, PHP-CS-Fixer, serta verifikasi Aurora.
- Memeriksa keberadaan OpenAPI, dokumentasi paket, penanda API, dan test per alur.

## Status gate

| Kriteria ADR-0016 | Status | Bukti |
|---|---|---|
| Semua paket inti punya implementasi, test, dan dokumentasi; tidak ada paket metadata-only yang diklaim selesai | **Lulus** | `packages/testing` sudah dihapus dari daftar paket inti. README `packages/framework`, `packages/cli`, `packages/bake`, dan `packages/auth` sudah ada; deskripsi `theme-aurora` tidak lagi metadata-only. |
| API publik stabil; perubahan breaking memakai jalur versi/ADR | **Sebagian** | `docs/api-php.md` memuat daftar kelas (§2), signature method (§2b), config key (§2c), dan kebijakan BC; empat kelas implementasi ditandai `@internal`. Kontrak dijaga `PublicApiContractTest`, `PublicApiSignatureContractTest` (signature, config key, `@deprecated` §2g), dan `PublicApiSurfaceContractTest` (default config, argumen/opsi/exit code command, tabel exit code, skema auth, placeholder stub). Sisa: path output stub yang dihasilkan generator belum dibandingkan otomatis terhadap dokumen. |
| Full PHPUnit, PHPStan, PHP-CS-Fixer lulus | **Lulus** | PHPUnit `OK (341 tests, 3767 assertions, 4 skipped)` di MariaDB 10.4.28 (test queue butuh 10.6+); queue suite `6 tests, 27 assertions, 1 skipped` di MySQL 8.0.46; PHPStan `[OK] No errors`; PHP-CS-Fixer `0 of 294 files`. Run 4 Desember 2026 sempat `339 tests, 3739 assertions, 4 error + 2 failure` — sudah diperbaiki. |
| Alur CLI/kernel/generator utama diuji end-to-end | **Lulus** | `smile new`, `auth:install`, `bake crud`, `make:*`, `make:admin`, `landing:*`, `migrate`, dan `queue:work` punya test integrasi. `api:docs --check` sekarang dijalankan end-to-end di CI lewat `tools/check-openapi.sh` terhadap skeleton. |
| Dokumentasi API sinkron dengan kode | **Lulus** | `docs/openapi.json` di-commit dan CI menjalankan `api:docs --check` lewat `tools/check-openapi.sh`; `ApiDocsCommandTest` menguji command dan alur `bake crud --api` → OpenAPI end-to-end. Daftar kelas, signature, config key, `@deprecated`, nilai default config, flag CLI, tabel exit code, skema DB, dan bentuk stub dibandingkan otomatis oleh tiga test kontrak. Sisa cakupan (path output stub) dicatat di baris API publik. |
| Tidak ada placeholder yang disamarkan sebagai fitur selesai | **Lulus** | Deskripsi `packages/theme-aurora/composer.json` sudah tidak menyebut metadata-only. README Phase 9 berstatus Selesai; klaim OpenAPI didukung `docs/openapi.json` dan pemeriksaan CI. |

## Daftar konkret yang belum selesai

### 1. Paket inti

| Paket | Kondisi | Yang belum selesai |
|---|---|---|
| `packages/framework` | Implementasi 139 file PHP; test tersebar di `tests/Unit` dan `tests/Integration` | README ada; daftar API PHP per kelas ada di `docs/api-php.md`. |
| `packages/cli` | 58 file PHP; 47 command SmileCore; test integrasi untuk alur utama | README dan `docs/cli.md` ada; command `config:*`, `version`, `serve`, `make:job`, `queue:work`, dan alur generator bersama kini punya test langsung. |
| `packages/bake` | 11 file PHP; test `BakeGeneratorTest` dan `BakeCrudTest` | README ada (termasuk schema/introspeksi dan proteksi file); `docs/bake.md` ada. |
| `packages/auth` | 27 file PHP; test `AuthSecurityTest`, `AuthInstallTest`, `ApiAuthKernelTest` | README dan `docs/auth.md` ada; model keamanan juga dijelaskan di blueprint §9. |
| `packages/theme-aurora` | 49 file source; 33 komponen Svelte; `npm run verify` lulus; `AuroraTest` menguji token, ekspor komponen, aksesibilitas, dist, dan publish | Deskripsi `composer.json` sudah diselaraskan (tidak ada metadata-only). `docs/theme-aurora.md` ada; README paket tetap memuat detail build. |
| `packages/appskeleton` | Template aplikasi, 0 file `src/` | **Bukan paket inti**; test `smile new` mencakup pembuatan proyek. Jangan dihitung sebagai package framework. |
| `packages/ui-generator` | 2 file source; 6 test method di `UiGeneratorTest` | Test mencakup admin, CRUD, dashboard, dry-run, dan kontrak Bake. Stub `profile.stub` menyebut fitur profil belum tersedia di v1; itu batasan terdokumentasi, bukan fitur jadi. |
| `packages/landing-studio` | 11 file source; 8 test method di `LandingStudioTest` | Tidak ada gap implementasi yang terlihat dari audit; dokumentasi ada di README dan `docs/landing-studio.md`. |

### 2. API publik dan OpenAPI

- `docs/openapi.json` sekarang di-commit; `tools/check-openapi.sh` membangun fixture dari
  `packages/appskeleton` dan menjalankan `api:docs --check` di CI.
- `OpenApiGenerator` diuji oleh 4 test unit; command-nya diuji end-to-end oleh langkah CI,
  bukan oleh PHPUnit. `examples/DataSiswa` tetap tidak punya `config/api.php`, tetapi bukan
  lagi satu-satunya jalur verifikasi OpenAPI.
- `docs/api-php.md` sekarang memuat daftar kelas/interface publik per package (§2),
  850 signature method dari 245 kelas/interface publik (§2b), 41 config key (§2c),
  permukaan CLI/skema DB/stub, dan kebijakan BC (MAJOR/MINOR/PATCH).
- `tests/Unit/Docs/PublicApiContractTest.php` membandingkan §2/§3 dokumen dengan
  kelas aktual: nama yang hilang, kelas publik yang belum tercatat, package tanpa
  bagian, dan daftar `@internal` yang menyimpang.
- Empat kelas implementasi ditandai `@internal`: `Http\Pipeline`,
  `Http\CallableRequestHandler`, `Http\ArgumentResolver`, dan
  `Api\OpenApi\OpenApiGenerator`. Penanda `@api` belum dipakai; daftar di
  `docs/api-php.md` yang menjadi rujukan.
- `Http\Kernel::__construct` juga ditandai `@internal`: constructor itu menerima
  `ArgumentResolver` yang internal dan hanya dipanggil `HttpServiceProvider`.
- `tests/Unit/Docs/PublicApiSignatureContractTest.php` membandingkan §2b/§2c dengan kode:
  nama method, urutan/nama/tipe parameter, penanda `optional`/`static`/variadic, tipe
  balik, key config yang dibaca langsung, dan larangan memakai tipe §3 di signature publik.
- Nilai default config, flag CLI, exit code per command, tabel exit code global, skema
  tabel auth (termasuk index/unique/default/nullable), dan placeholder stub sekarang
  dibekukan test (`PublicApiSurfaceContractTest`). Path output stub dan anotasi
  `@deprecated` masih dijaga review dan ADR.

### 3. Test

Test yang sudah kuat:

- `tests/Unit/Api`: 4 test `OpenApiGenerator` + 7 test `ListQuery`.
- `tests/Integration/ApiEngineTest`: 6 test envelope/error/versi API.
- `tests/Integration/ApiAuthKernelTest`: 7 test token, ability, CSRF, dan Bearer.
- `tests/Unit/Theme/AuroraTest`: 12 test token, komponen, aksesibilitas, dist, publish.
- `tests/Unit/Docs/PublicApiSignatureContractTest`: 4 test signature 850 method/245
  kelas, config key, dan tipe internal di signature publik.
- `BakeGeneratorTest` 9 test, `BakeCrudTest` 3 test, `UiGeneratorTest` 6 test,
  `LandingStudioTest` 8 test, `NewProjectTest` 5 test, `AuthInstallTest` 2 test.
- `tests/Integration/ConfigCacheTest`: 4 test `config:cache`/`config:clear` (isi cache,
  permission 0640, direktori cache yang hilang, idempoten, luar proyek).
- `tests/Integration/VersionServeCommandTest`: 4 test `version` (teks dan JSON, proyek yang
  gagal boot) serta validasi `serve` (host/port dan deteksi proyek).
- `tests/Integration/MakeJobCommandTest`: 4 test `make:job` (suffix, konflik, nama tidak
  valid, luar proyek).
- `tests/Integration/MakeClassCommandTest`: 3 test alur generator bersama (`MakeClassCommand`).
- `tests/Integration/QueueWorkCommandTest`: 5 test `queue:work` (proses job, `--once`,
  kegagalan, antrean kosong, opsi tidak valid).
- `tests/Integration/DbBackupCommandTest`: 5 test `db:backup` — dump → drop tabel →
  restore dengan client `mysql` → verifikasi baris, path default `storage/backups`,
  konflik `--force`, prasyarat `mysqldump`, dan deteksi luar proyek.
- Kernel, HTTP, routing, database, auth, security, queue, cache, storage, view, config,
  env, container, audit, dan notification memiliki test unit/integrasi yang sesuai.

Test yang belum selesai:

| Area | Kekurangan konkret |
|---|---|
| CLI `api:docs` | **Selesai:** `tests/Integration/ApiDocsCommandTest.php` menguji tulis file, `--check` (sinkron/stale/hilang), stdout, versi tidak dikenal, path traversal, dan luar proyek. |
| OpenAPI | `docs/openapi.json` dibandingkan dengan hasil generator di CI; tidak ada test PHPUnit khusus. |
| Command CLI lain | **Selesai:** `ConfigCacheCommand`, `ConfigClearCommand`, `VersionCommand`, `ServeCommand`, `MakeClassCommand`, `MakeJobCommand`, `QueueWorkCommand`, dan `DbBackupCommand` sekarang punya test langsung. Jalur `serve` yang benar-benar menjalankan `php -S` tetap tidak diuji karena memblokir; yang diuji adalah deteksi proyek dan validasi opsi. |
| API publik | `PublicApiContractTest` menjaga daftar kelas/interface publik dan `@internal`; `PublicApiSignatureContractTest` menjaga signature, config key, dan `@deprecated` (§2g); `PublicApiSurfaceContractTest` menjaga default config, argumen/opsi/exit code command, tabel exit code, skema auth (termasuk index/unique/default/nullable), dan stub. Sisa: path output stub dan key lewat helper package. |
| Generator end-to-end | **Selesai:** `ApiDocsCommandTest::testBakeCrudApiRouteAppearsInOpenApiAndCheckPasses` menjalankan `bake crud --api` → `api:docs --output` → memeriksa `/api/v1/students` di OpenAPI → `--check` gagal setelah route bertambah. |

### 4. Dokumentasi

Dokumentasi paket dan halaman panduan yang sebelumnya hilang sekarang sudah ada:

- `packages/framework/README.md`, `packages/cli/README.md`,
  `packages/bake/README.md`, `packages/auth/README.md`
- `docs/cli.md`, `docs/bake.md`, `docs/auth.md`, `docs/theme-aurora.md`, terdaftar di
  `docs/.vitepress/sidebar.ts` dan tabel `docs/README.md`

Dokumentasi yang sebelumnya hilang sekarang sudah ada: `docs/testing.md`,
`docs/deployment.md`, dan `UPGRADING.md` untuk `1.0.0-rc`. Referensi method per kelas sudah
digantikan signature §2b di `docs/api-php.md`.

Laporan Fase 12 yang sudah ditulis:

- [Security audit 2 Desember 2026](2026-12-02-security-audit.md) — 24 test keamanan /
  214 assertion, `composer audit` bersih, sembilan temuan residual (tanpa High/Critical).
- [Performance report 2 Desember 2026](2026-12-02-performance-report.md) — baseline dari
  tiga run `smile benchmark --iterations=1000` (bootstrap 21,76–79,40 ms; HTTP kernel
  1,20–1,85 ms; `select 1` 0,27–0,43 ms; memori puncak 8 MB).
- [Compatibility report 2 Desember 2026](2026-12-02-compatibility-report.md) — baru satu
  sel terbukti (PHP 8.4.24 + MySQL 9.7.1); matriks CI 8.3–8.5 × MySQL 8.0/MariaDB 10.6,
  shared hosting, dan VPS belum dijalankan.

Dokumentasi yang sudah diselaraskan:

- `packages/theme-aurora/composer.json` tidak lagi menyebut metadata-only.
- `docs/api-php.md` menetapkan batas API PHP, daftar kelas/interface, dan kebijakan BC.
- `README.md` Phase 9 “Selesai”; klaim OpenAPI didukung `docs/openapi.json` dan CI.
- `docs/api.md` tetap membahas REST API; kontrak PHP ada di `docs/api-php.md`.
- `smile db:backup` diimplementasikan dan alur restore diuji (`DbBackupCommandTest`);
  `schedule:run` dan `route:cache` diputuskan tidak dibuat dan dikeluarkan dari blueprint
  §7.1/§15.1/§15.2, sehingga janji deploy hanya memakai cron + `queue:work --once` dan
  OPcache + `config:cache`.
- CI memakai matriks PHP 8.3/8.4/8.5 × MySQL 8.0/MariaDB 10.6 (job `php`); klaim
  kompatibilitas README dan blueprint diselaraskan. PHP 8.6 tetap target *forward
  compatibility* dan belum dijalankan CI.
- §2c–§2f `docs/api-php.md` diperluas (default config, argumen/opsi command, skema tabel
  auth, placeholder stub) dan dijaga `tests/Unit/Docs/PublicApiSurfaceContractTest.php`.
  Selisih yang ditemukan saat pembekuan sudah diperbaiki di dokumen: default `app.name`,
  `app.url`, `api.middleware`, `api.versions`, `auth.model`, dan `security.*`.
- Klaim faktual `docs/cli.md`, `docs/bake.md`, `docs/auth.md`, dan `docs/theme-aurora.md`
  diverifikasi ulang terhadap kode (2026-12-02). Yang dikoreksi: 2FA TOTP yang tidak ada,
  daftar tabel auth, opsi `auth:install`, perintah token API (email, bukan ID),
  regenerasi session ID dan pengecualian CSRF, semantik role `is_system`, isi `--help`,
  perilaku `migrate:rollback`/`landing:rollback`/`serve`, output mode Bake (`controller`,
  `crud`, `--api`, `api`, `scaffold`), dukungan `onDelete`/foreign key, path schema huruf
  kecil, serta batas URL Aurora dan status verifikasi browser.

## Urutan perbaikan yang disarankan

1. **Selesai:** `packages/testing` dihapus karena tidak dipakai; referensinya juga
   dikeluarkan dari `composer.json`, README, blueprint, dan contoh.
2. **Selesai:** README paket `framework`, `cli`, `bake`, dan `auth` ditambahkan;
   deskripsi `theme-aurora` diselaraskan. Ini perbaikan dokumentasi, bukan fitur aplikasi.
3. **Selesai (dokumen):** API publik dibekukan di `docs/api-php.md` — daftar
   kelas/interface, penanda `@internal` pada empat kelas internal, dan kebijakan BC.
   `PublicApiContractTest` sekarang menjaga daftar itu; status kriteria tetap **Sebagian**
   karena signature dan config belum diperiksa otomatis.
4. **Selesai:** OpenAPI dari route nyata di-commit di `docs/openapi.json`; CI menjalankan
   `api:docs --check` lewat `tools/check-openapi.sh`.
5. **Selesai (kontrak kelas, signature, config, dan cakupan command):** test kontrak API
   publik, signature/config key, dan test command yang sebelumnya tidak punya test
   langsung sudah ditambahkan. Test `api:docs` dan test sinkronisasi OpenAPI sudah ada.
   Exit code per command, tabel exit code di `docs/cli.md`, index/unique/default/
   nullable kolom auth, serta anotasi `@deprecated` (§2g) sudah ikut dibekukan. Sisa gap:
   path output stub dan key yang dibaca lewat helper package; dicatat sebagai cakupan,
   bukan alasan menambah fitur aplikasi.
6. **Perbarui status README** agar tidak menyatakan “Selesai” untuk klaim yang belum
   diverifikasi; jalankan ulang seluruh gate setelah perbaikan.

## Batas audit

Audit ini tidak menambah contoh web, fitur aplikasi, controller/model bisnis, atau
perubahan API. Yang dicatat adalah kekurangan gate dan bukti yang sudah diperiksa.
Pemeriksaan teknis yang disebut di atas adalah hasil perintah terakhir sebelum laporan
ini dibuat; laporan ini tidak mengubah kode sumber.
