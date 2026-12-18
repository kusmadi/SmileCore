# SmileCore

Framework PHP milik SmileCodes Teknologi Indonesia: inti kecil dan shared hosting first.

Fokus produknya adalah **super web framework** (posisinya seperti Laravel, tetapi lebih
advanced): HTTP, routing, database/ORM, auth, keamanan, CLI, generator, dan UI toolkit. SmileCore **bukan aplikasi web, CMS, app builder,
atau layanan SaaS**; aplikasi bisnis tetap ditulis developer di kode aplikasi. Batas ini
dicatat di [ADR-0015](docs/architecture/adr/0015-framework-not-application.md) (D22).

Urutan kerja aktif:

1. Selesaikan dan verifikasi framework (kernel, HTTP, database/ORM, auth, keamanan, CLI,
   generator, UI toolkit, dokumentasi API).
2. Bekukan API publik dan semver lewat gate di
   [ADR-0016](docs/architecture/adr/0016-framework-first.md) (D23).
3. Baru setelah gate lulus, siapkan contoh web yang dibangun **di atas** SmileCore.

Contoh dan kurikulum yang sudah ada dibekukan untuk pengembangan baru; fungsinya saat ini
adalah dokumentasi dan fixture test, bukan prioritas produk.

- **PHP:** ≥ 8.4.1 (matriks CI: 8.4 dan 8.5 × MySQL 8.0/MariaDB 10.6; 8.6 job
  eksperimental `continue-on-error` untuk *forward compatibility*). Baseline 8.4.1
  tercatat di [ADR-0018](docs/architecture/adr/0018-php-baseline-8.4.md), menggantikan
  ADR-0017/ADR-0001. Lokal: XAMPP `php84` 8.4.23
  (`/Applications/XAMPP/xamppfiles/php84/bin/php`, binary statis x86_64 tanpa
  dependency Homebrew) adalah default `make`/`./tools/php84`; XAMPP `php85` tetap
  tersedia untuk target `*85`. **Semua perintah lokal, termasuk
  `composer`, harus lewat salah satu binary itu**; Composer dengan PHP 8.2/8.3 menolak
  constraint `>=8.4.1`. Shortcut tanpa ekspor PATH: `make test`/`make check` (PHP 8.4)
  atau `./tools/php84 …` (lihat [`docs/testing.md`](docs/testing.md)).
- **Database:** MariaDB 10.6+ / MySQL 8.0+ (matriks CI: MariaDB 10.6 dan MySQL 8.0)
- **Lisensi inti:** MIT · tema/premium komersial terpisah

Baseline 10.6 dipakai fitur queue: driver database memesan job dengan `SELECT ... FOR
UPDATE SKIP LOCKED`, dan `SKIP LOCKED` baru ada di MariaDB 10.6+ / MySQL 8.0+. XAMPP
bawaan macOS membawa MariaDB 10.4.28, yang berada di bawah baseline: `push()`, `size()`,
`failed()`, dan retry tetap jalan, tetapi `queue:work`/`reserve()` mendapat pesan jelas
berisi versi minimum dari driver (bukan error SQL 1064 `skip locked`) dan test queue
database di-skip dengan alasan versi. Pakai MariaDB 10.6+ (atau MySQL 8.0+) untuk queue
database; di XAMPP, `queue:work` tidak bisa memesan job.

Dokumen arsitektur yang disetujui ada di [`docs/architecture/blueprint.md`](docs/architecture/blueprint.md); catatan keputusan di [`docs/architecture/decisions.md`](docs/architecture/decisions.md) dan [`docs/architecture/adr/`](docs/architecture/adr/).

## Struktur

```text
packages/framework    SmileCore\        kernel, container, config, env, HTTP, database, cache, storage, audit
packages/cli          SmileCore\Cli\    binary `smile`
packages/smile        SmileCore\Smile\   generator: model/migration/crud/api/relation/introspeksi
packages/auth         SmileCore\Auth\   login, session, reset, RBAC, installer
packages/ui-generator SmileCore\UiGenerator\
packages/landing-studio SmileCore\LandingStudio\
packages/theme-aurora SmileCore\Theme\Aurora\
packages/appskeleton  template `smile new`
docs/architecture     blueprint + ADR
```

Semua paket inti sudah berisi implementasi. `packages/appskeleton` adalah template aplikasi (tanpa `src/`), bukan paket framework.

## Status implementasi

| Phase | Status |
|---|---|
| 0 — Blueprint | Selesai (disetujui 28 Nov 2026) |
| 1 — Kernel, config, env, container, CLI dasar, error handling | Selesai |
| 2 — HTTP engine, routing, middleware, session, CSRF, view | Selesai |
| 3 — Database, query builder, ORM, migration, seeder, factory | Selesai |
| 4 — Bake generator: model, controller, request, middleware, CRUD, API, relasi, introspeksi | Selesai |
| 5 — Auth & RBAC: login, logout, session, reset password, registrasi opsional, RBAC, UI auth | Selesai |
| 6 — Security & performance: CSP/CORS, rate limit, upload aman, audit, cache, request ID, benchmark | Selesai |
| 7 — Aurora UI: design token, application shell, sidebar, navbar, komponen, tabel, form, chart, notifikasi, dark/light | Selesai |
| 8 — UI generator: admin panel, dashboard, CRUD UI, permission-aware navigation | Selesai |
| 9 — API & integrasi: REST berversi, OpenAPI, token API, event, queue database, notifikasi, client Svelte | Selesai |
| 10 — Landing Studio: template, section, editor, multi-halaman, SEO, publish, versi | Selesai |
| 11 — Educational Mode: dokumentasi developer & siswa, tutorial, latihan, contoh proyek | Selesai |
| 12 — Release candidate `1.0.0-rc`: security audit, performance report, compatibility test, deployment/testing docs | Sebagian — dokumentasi dan gate teknis siap (PHPUnit `471 tests`, PHPStan, CS-Fixer, OpenAPI, E2E, `docs:check`); uji shared hosting sudah dijalankan (lihat tabel di bawah). Syarat rilis yang tersisa: uji `create-project` di mesin bersih dan persetujuan publikasi. CI GitHub Actions sudah hijau di commit `b0882d9`. Job PHP 8.6 bersifat eksperimental. Sel matriks MariaDB 10.6 diuji 13 Desember 2026 dan sel MySQL 8.0 diuji 14 Desember 2026 (PHP 8.4 dan 8.5) |

## Gate teknis (13 Desember 2026)

| Pemeriksaan | Hasil |
|---|---|
| PHP 8.4.23 (XAMPP `php84`, baseline; 13 Desember 2026, kode terbaru): PHPUnit, PHPStan, CS-Fixer, OpenAPI, `docs:check` | semua lulus: `470 tests, 4861 assertions, 4 skipped`; PHPStan `[OK] No errors` (269 file); CS-Fixer `0 dari 318 file`; `docs:check` memeriksa 191 tautan dan 0 anchor di 62 file; `tools/check-openapi.sh` sinkron |
| PHP 8.5.13 (XAMPP `php85`; 12 Desember 2026) — PHPStan dan CS-Fixer | lulus: PHPStan `[OK] No errors` (268 file); CS-Fixer `0 dari 316 file`. Run PHPUnit 8.5 saat itu `460 tests, 4817 assertions, 4 skipped`, dibuat sebelum tes perangkat terakhir ditambahkan |
| PHPUnit di MariaDB 10.4.28 (XAMPP, di bawah baseline 10.6; 5 Desember 2026) | `341 tests, 3767 assertions`, 0 error/failure, 4 skipped (test queue database) |
| PHPUnit di MariaDB 10.6.28 dengan PHP 8.4.23 (13 Desember 2026) | `470 tests, 4874 assertions, 1 skipped`, exit 0, 3 m 52 s. Server MariaDB 10.6.28 hasil build sumber di macOS x86_64 (port 3307, database `smilecore_test`); klien `mysql`/`mysqldump` 10.6 dipakai di `PATH`. Satu skip: `QueueNotificationDatabaseTest::testUnsupportedServerGetsClearMessageInsteadOfSqlError` (server sudah mendukung `SKIP LOCKED`). Rincian: [laporan matriks MariaDB 10.6](docs/architecture/audits/2026-12-13-mariadb-10.6-matrix.md) |
| PHPUnit di MariaDB 10.6.28 dengan PHP 8.5.13 (13 Desember 2026) | `470 tests, 4874 assertions, 1 skipped`, exit 0, 4 m 39 s. Server dan klien 10.6.28 sama dengan baris di atas; satu skip juga sama (`QueueNotificationDatabaseTest::testUnsupportedServerGetsClearMessageInsteadOfSqlError`). Sel matriks **PHP 8.5 × MariaDB 10.6** kini tertutup. Rincian: [laporan matriks MariaDB 10.6](docs/architecture/audits/2026-12-13-mariadb-10.6-matrix.md) |
| PHPUnit di MySQL 8.0.46 dengan PHP 8.4.23 (14 Desember 2026) | `470 tests, 4874 assertions, 1 skipped`, exit 0, 5 m 53 s. Server MySQL 8.0.46 dari arsip resmi Oracle (port 3308, database `smilecore_test`); klien `mysql`/`mysqldump` 8.0.46 di `PATH`. Satu skip sama seperti run 10.6 (`QueueNotificationDatabaseTest::testUnsupportedServerGetsClearMessageInsteadOfSqlError`). Rincian: [laporan matriks MySQL 8.0](docs/architecture/audits/2026-12-14-mysql-8.0-matrix.md) |
| PHPUnit di MySQL 8.0.46 dengan PHP 8.5.13 (14 Desember 2026) | `470 tests, 4874 assertions, 1 skipped`, exit 0, 3 m 34 s, memori 38 MB. Server dan klien 8.0.46 sama dengan baris di atas. Sel matriks **PHP 8.5 × MySQL 8.0** kini tertutup. Rincian: [laporan matriks MySQL 8.0](docs/architecture/audits/2026-12-14-mysql-8.0-matrix.md) |
| PHPUnit di MySQL 8.0.46 (5 Desember 2026, sebelum perbaikan klien) | queue suite `6 tests, 27 assertions`, 0 error, 1 skipped (test pesan versi); suite penuh 3 failure di `DbBackupCommandTest` karena klien `mysqldump` MariaDB 10.4 di `PATH`. Row ini hanya riwayat; run 14 Desember memakai klien 8.0.46 dan lulus |
| E2E Playwright (12 Desember 2026) | `3 passed` (1,1 menit, Chromium) |
| Shared hosting nyata — Hostinger/hPanel, `https://smilecore.caklogik.my.id` (12 Desember 2026) | PHP 8.4.28 (CLI dan web, SAPI `litespeed`), MariaDB `12.3.4-MariaDB-log`, `smile doctor` **10 OK, 0 WARN, 0 FAIL**; `migrate --force` jalan, `/`, `/students`, `/api/v1/students` → 200, 404 tampil; HTTPS Let's Encrypt valid, HTTP → 301, HSTS `max-age=31536000; includeSubDomains`, cookie sesi `Secure; HttpOnly; SameSite=Lax`; request log mencatat status dan `X-Request-ID` yang sama |

Run 4 Desember 2026 sempat mencatat `339 tests, 3739 assertions, 4 error, 2 failure`
(`SKIP LOCKED` di MariaDB 10.4.28, introspeksi JSON MariaDB, isolasi test migrasi);
ketiganya sudah diperbaiki dan tidak lagi muncul. MariaDB 10.6.28 kini bisa dijalankan di
mesin pengembangan ini dari build sumber (tidak ada binari macOS x86_64 resmi); suite penuh
lulus 13 Desember 2026 dengan PHP 8.4 dan PHP 8.5, dan menutup sel matriks 10.6 untuk kedua
versi PHP itu. Jalur `SKIP LOCKED` juga terbukti di
MySQL 8.0.46. Suite penuh di server itu lulus 14 Desember 2026 dengan PHP 8.4 dan PHP 8.5,
sehingga sel matriks MySQL 8.0 tertutup. Sel "PHP 8.3" di laporan kompatibilitas 2 Desember
2026 tidak berlaku lagi: semua `composer.json` menuntut `>=8.4.1` (ADR-0017/0018), dan
PHPUnit di PHP 8.3.32 berhenti di `platform_check.php` sebelum test mulai.

**Status versi:** versi saat ini `1.0.0-rc` (kandidat). `1.0.0` final **belum ditetapkan**
dan hanya boleh keluar setelah gate framework
[ADR-0016](docs/architecture/adr/0016-framework-first.md) (D23) lulus; PHASE 12 maksimal
`1.0.0-rc` (D18). Bukti shared hosting, uji Apache + `.htaccess`, dan matriks MariaDB
10.6.28 serta MySQL 8.0.46 (PHP 8.4 dan 8.5) menutup syarat lingkungan. CI GitHub Actions
sudah hijau di commit `b0882d9`; job PHP 8.6 bersifat eksperimental. Syarat rilis yang
tersisa: tag di-push ke remote, `composer create-project` diuji di mesin bersih, dan
persetujuan pemilik untuk publikasi. Seluruh package `smilecore/*` (termasuk `theme-aurora`), OpenAPI hasil
`bake`/`api:docs`, dan `docs/openapi.json` memakai nomor yang sama. Panduan upgrade ada di
[`UPGRADING.md`](UPGRADING.md).

Yang **belum tersedia** dan sengaja tidak ditampilkan di CLI: driver queue Redis dan
server preview tema visual (`theme:preview` hanya menampilkan ringkasan). OAuth/social
login, auth UI Svelte (`auth:install --ui`), cache Redis, disk S3-compatible, `route:cache`,
Theme Manager/`theme:*`, dan `storage:link` sudah tersedia; adapter Redis/S3/OAuth diuji
lewat transport tiruan, belum terhadap layanan eksternal nyata.

## Landing Studio

Website statis dari section, dengan editor lokal, SEO, publikasi, dan riwayat versi.
Hasil build adalah HTML/CSS biasa, tanpa Node.js atau database di server tujuan.

```bash
php smile make:landing "Nama Situs" --template=saas --base-url=https://contoh.test
php smile landing:preview --edit        # editor section di 127.0.0.1
php smile landing:build                 # landing/build
php smile landing:publish --output=public/site --message="Rilis awal"
php smile landing:versions
php smile landing:rollback <id>
```

Panduan lengkap: [`docs/landing-studio.md`](docs/landing-studio.md).

## Database

Hanya MySQL/MariaDB (D11). Atur `DB_*` di `.env`, buat database, lalu jalankan migration.

```bash
php smile migrate                 # jalankan migration yang belum dijalankan
php smile migrate:status          # status setiap file (ran/pending)
php smile migrate:rollback        # batalkan migration terakhir (--force di luar APP_ENV=local)
php smile db:seed                 # Database\Seeders\DatabaseSeeder
php smile db:show                 # daftar tabel + jumlah baris
php smile db:backup               # storage/backups/<database>-<waktu>.sql (0600)
php smile make:migration create_posts
php smile make:seeder Post
php smile make:factory Post
```

`db:backup` memakai `mysqldump` dan mengirim password lewat `MYSQL_PWD`; restore memakai
client MySQL: `mysql --user=USER --password DATABASE < file.sql`. Alur dump → restore
diuji otomatis (lihat `docs/cli.md`).

## Generator

Generator membuat satu file per perintah dan **tidak pernah menimpa** file yang sudah ada
(exit code 7). Nama kelas dinormalisasi: suffix `Controller`, `Request`, `Middleware`
ditambahkan hanya bila belum ada.

```bash
php smile make:model Student                  # app/Models/Student.php (tabel `students`)
php smile make:controller Student              # app/Controllers/StudentController.php
php smile make:request StoreStudent            # app/Requests/StoreStudentRequest.php
php smile make:middleware EnsureAdmin          # app/Middleware/EnsureAdminMiddleware.php
php smile make:service StudentService          # app/Services/StudentService.php
```

Controller, middleware, dan service yang dihasilkan langsung jalan (PSR-7/PSR-15). Kelas
request memperluas `FormRequest` dengan `rules()`/`messages()`; panggil
`$request->validate($data)` di controller untuk mendapat data tervalidasi atau
`ValidationException` (422 JSON / error halaman). `Validator::make($data, $rules)` juga bisa
dipakai langsung: aturan `required`, `nullable`, `string`, `email`, `url`, `ip`, `integer`,
`numeric`, `boolean`, `array`, `date`, `json`, `in:`, `not_in:`, `min:`, `max:`, `size:`,
`between:`, `same:`, `confirmed`, `regex:`, `unique:tabel,kolom[,id]`, `exists:tabel,kolom`.

## Bake: CRUD, API, relasi, introspeksi

Field cukup didefinisikan sekali di `database/schema/<table>.php`, lalu generator menghasilkan
model, migration, service (validasi), controller, view, API resource, OpenAPI stub, dan route
block bertanda `// @bake:<table>`. File developer tidak pernah ditimpa: konflik berakhir dengan
exit code 7, `--force` menyimpan versi lama sebagai `.bak`, dan `--dry-run` tidak menulis apa pun.

```bash
php smile bake crud Student --api        # CRUD web + JSON API + OpenAPI
php smile bake crud Student --dry-run    # lihat rencana tanpa menulis
php smile bake model Student             # model + factory + schema + migration
php smile bake migration Student         # migration saja
php smile bake scaffold products         # introspeksi tabel yang sudah ada (information_schema)
php smile bake model Product --from-db --table=products
php smile bake relation Student belongsTo ClassRoom
php smile bake                            # mode interaktif
```

Hasil generate memakai route block sehingga menjalankan ulang perintah tidak menggandakan
route; entry `routes/api.php` ditambahkan ke `config/http.php` dan `api/*` dikecualikan dari
CSRF di `config/security.php` (API stateless, diamankan lewat autentikasi API saat tersedia).
Pagination memakai `SmileCore\Database\Pagination\Paginator`
(`Connection::table()->paginate()`, `Model::query()->paginate()`).

Contoh aplikasi lengkap: [`examples/DataSiswa`](examples/DataSiswa) — hasil
`smile new` + `smile bake crud Student --api`, dengan migration, seeder lima siswa, CRUD web,
JSON API, dan README berisi endpoint serta langkah menjalankan.

## Auth & RBAC

```bash
php smile auth:install                      # login, logout, reset, RBAC (server-rendered)
php smile auth:install --preset=full        # + registrasi opsional
php smile auth:install --ui                 # + halaman auth Svelte di resources/js/auth/
php smile migrate
php smile make:role Admin --system          # role sistem = semua permission
php smile make:permission students.create
php smile role:grant Admin students.create   # permission -> role
php smile role:assign Admin admin@sekolah.test # role -> pengguna (--revoke mencabut; --force lewati pengaman lockout)
php smile user:roles admin@sekolah.test --json # verifikasi role pengguna
```

Installer menulis migration, `config/auth.php`, `routes/auth.php`, `app/Models/User.php`,
dan view `resources/views/auth/*`, lalu mendaftarkan `AuthServiceProvider` serta route auth.
File yang sudah ada tidak pernah ditimpa (dilewati dan dilaporkan). Model aplikasi
memperluas `SmileCore\Auth\User` sehingga `hasRole()`, `hasPermission()`, `roles()`, dan
`permissions()` tersedia.

- Session cookie `HttpOnly`/`SameSite=Lax`, ID diregenerasi saat login dan logout; password
  yang berubah otomatis membatalkan semua session lama (hash password dibandingkan per request).
- Password: `password_hash()` (argon2id bila tersedia), minimal 10 karakter + daftar password
  umum lokal. Login dibatasi 5 gagal per email+IP / 15 menit → HTTP 429.
- Reset password: token 32 byte acak, disimpan sebagai SHA-256, sekali pakai, kedaluwarsa
  60 menit. Tautan reset dan verifikasi email dikirim lewat mailer notifikasi
  (`config/notification.php`); di shared hosting cukup set `MAIL_TRANSPORT=mail` dan
  `MAIL_FROM`, sedangkan `log` (default) hanya menulis ke `storage/logs/mail.log`.
- RBAC: `Gate` + permission `resource.action`, role multi-role, role `is_system` sebagai
  super-admin, middleware route `can:students.create` (403/401 JSON untuk `/api/*`).
- UI: halaman login, lupa password, reset password, registrasi (opsional) dengan CSRF.
- Verifikasi email opsional (`verification.enabled`): token HMAC bertanda tangan, tanpa tabel
  token; login ditolak sampai `email_verified_at` terisi.
- "Ingat saya": cookie `selector:validator`, database hanya menyimpan hash; token dicabut saat
  password berubah, logout, atau reset 2FA. Untuk akun ber-2FA, cookie hanya memulai tantangan.
- Perangkat: setiap login dicatat di `auth_sessions` (hash session id, IP, user agent).
  `/account/sessions` menampilkan perangkat yang masuk dan bisa mengeluarkan satu perangkat
  atau semua perangkat lain tanpa mengganggu sesi ini.
- Profil, ubah password, dan riwayat login: `/account/profile`, `/account/password`,
  `/account/login-history` (tabel `login_histories`, retensi `auth.login_history.retention_days`).
- 2FA TOTP (RFC 6238) dengan 10 kode pemulihan sekali pakai. Pengguna role `is_system` wajib
  mendaftar 2FA saat `auth.two_factor.enabled` dan `require_system_roles` aktif; password benar
  tanpa 2FA terkonfirmasi hanya membuka `/two-factor/enroll` tanpa sesi login. Reset support:
  `php smile two-factor:reset <email>`. Detail di [`docs/auth.md`](docs/auth.md).

OAuth/social login (Google, GitHub) tersedia opsional lewat `config/auth.php` bagian
`oauth`; akun ber-2FA tetap harus login dengan password + kode. Halaman auth Svelte
(`--ui`) membutuhkan Node untuk build. Detail di [`docs/auth.md`](docs/auth.md).
Token API Bearer untuk frontend terpisah tersedia lewat `php smile api:token`
(lihat `docs/api.md` bagian 7).

## Security & performance

Panduan lengkap (header, CSP, CORS, upload, audit, cache, batasan) ada di
[`docs/security.md`](docs/security.md). Ringkasnya:

- Middleware global: `TrustProxies → RequestId → SecurityHeaders → RequestSizeLimit →
  HandleCors → StartSession → VerifyCsrfToken`. `TrustProxies` hanya menerima
  `X-Forwarded-Proto`/`X-Forwarded-For` dari proxy di `http.trusted_proxies`; rate limit dan
  error log memakai alamat visitor dari `ClientIp::from($request)`. Setiap respons punya
  `X-Request-ID`, CSP dengan nonce per respons (`csp_nonce()` untuk inline script), dan HSTS
  hanya lewat HTTPS.
- Rate limit per route: `->middleware('throttle:60,1')` (60 permintaan/menit/IP+path) → `429`
  dengan `Retry-After`; `RateLimiter` juga dapat dipakai langsung dari controller.
- Upload: `SmileCore\Storage\Upload` menentukan tipe dari isi file (`finfo`), memilih ekstensi
  dari MIME, memberi nama acak, membatasi ukuran dan piksel gambar, dan menulis ke disk private.
- Audit: `SmileCore\Audit\AuditLogger` mencatat actor/action/resource/result/IP/metadata
  dengan redaksi password dan token; driver file (default, 0600) atau tabel `audit_logs`.
- Cache: driver `file`/`array`/`database`, API `get`/`put`/`remember`/`forget`/`flush`.
- Error: produksi tanpa trace; kode permintaan ditampilkan dan log memuat `request_id`
  beserta `ip` visitor. Access log per request bersifat opt-in lewat
  `Http\Middleware\RequestLog` (`storage/logs/request.log`).

```bash
php smile cache:clear                 # kosongkan cache
php smile config:cache                # bootstrap/cache/config.php (jalankan ulang setelah .env berubah)
php smile config:clear
php smile benchmark --iterations=200  # bootstrap, routing, HTTP, cache, query
```

ORM: `SmileCore\Database\Orm\Model` (`find`, `create`, `update`, `delete`, `toArray`, `hasMany`, `belongsTo`, `hasOne`, `with()`), query builder `Connection::table()` dengan nilai selalu di-binding, dan `update()`/`delete()` tanpa `where` ditolak.

Test database memakai MySQL/MariaDB nyata (`smilecore_test`). Tanpa server, test database di-skip dengan alasan yang jelas.

```bash
SMILE_TEST_DB_PASSWORD=secret vendor/bin/phpunit
# variabel: SMILE_TEST_DB_HOST, _PORT, _DATABASE, _USERNAME, _PASSWORD
```

Uji interaksi browser (Playwright) menjalankan admin hasil generator di aplikasi sementara
pada `127.0.0.1` dengan database khusus `smilecore_e2e` yang dibuat ulang setiap run:

```bash
cd tests/e2e && npm install && npx playwright install chromium && npm test
```

Detail dan variabel `E2E_*` ada di [`tests/e2e/README.md`](tests/e2e/README.md); CI
menjalankannya di `.github/workflows/ci.yml`.

## REST API & OpenAPI

API berversi dari `config/api.php`: setiap versi mendapat prefix `/api/<versi>` dan file
route sendiri (`routes/api.php`). Envelope JSON seragam — sukses `{"data": ...}` (+`meta`),
gagal `{"error": {"code", "message", "details", "request_id"}}` — untuk 4xx/5xx termasuk
404, 413, 422, 429, dan 500. `ListQuery` menangani paginasi, filter, sort, dan pencarian
dengan allowlist kolom; kolom di luar allowlist ditolak 400, bukan diabaikan.

```bash
php smile api:docs --output=docs/openapi.json
php smile api:docs --api-version=v1 --check --output=docs/openapi.json  # CI
```

OpenAPI 3.1 dibuat dari route nyata (path, method, parameter, operationId, respons), dengan
`api.openapi.operations`/`schemas`/`security_schemes` untuk melengkapi kontrak. `throttle`
aktif default. CSRF tetap aktif untuk request ber-cookie; frontend terpisah memakai Bearer
token dari `php smile api:token <email> --abilities=students.read --days=90` (lihat dengan
`php smile api:token:list <email> [--json]`, cabut dengan `php smile api:token:revoke <email> <id>`)
dan middleware route `auth.api` / `auth.api:ability`. Kuota per token lewat `throttle.api`
(default 120 request/menit, `auth.tokens.rate_limit`), dapat dipasang per route atau lewat
`api.middleware` setelah `auth.api`. Panduan dan contoh controller:
[`docs/api.md`](docs/api.md).

## Event, queue, dan notifikasi

- **Event** sinkron: `Event::dispatch(new StudentRegistered($id))`, listener di
  `config/event.php` (callable, `Kelas@method`, `[Kelas, 'method']`, wildcard `*`), subscriber,
  dan batas rekursi 32 level.
- **Queue** berdriver `sync` (default), `array` (test), dan `database` (MySQL, `SKIP LOCKED`).
  `php smile make:job SendWelcomeEmail` → `Queue::push(...)`; `queue:work` berhenti sendiri
  sehingga aman di cron, dengan `queue:failed` dan `queue:retry`.
- **Scheduler**: `config/schedule.php` berisi task `name`/`cron`/`command`; `php smile
  schedule:run` (cron setiap menit) menjalankan task yang jatuh tempo, dengan `--dry-run`,
  `--force`, dan `--task`.
- **Notifikasi** multi-channel: `mail` (log/`mail()`/array), `database` (tabel
  `notifications`, ter-scope per penerima), `webhook` (JSON + HMAC-SHA256, guard SSRF),
  `fcm` (HTTP v1 + service account), `whatsapp` (Cloud API Meta), dan channel kustom di
  `config/notification.php`.

Panduan lengkap: [`docs/integration.md`](docs/integration.md). Klien API Svelte
(`createApiClient`) diekspor dari `@smilecore/aurora`.

## Aurora UI

Design system first-party (PHASE 7): token `--sc-*`, application shell (sidebar, navbar,
breadcrumb, command palette, notification center, theme switcher), dan 39 komponen Svelte 5 —
tabel data (cari/urut/pilih/kolom/ekspor CSV), form, chart SVG, toast, dialog, serta mode
terang/gelap dengan `prefers-color-scheme`.

```bash
cd packages/theme-aurora
npm install && npm run dev     # demo di 127.0.0.1:5174
npm run build                  # dist + manifest checksum/anggaran
```

Dua jalur pemakaian: **prebuilt** (CSS/JS + `Aurora::publish()` untuk PHP tanpa Node) dan
**library** (`@smilecore/aurora` untuk aplikasi Svelte). Panduan lengkap ada di
[`docs/frontend.md`](docs/frontend.md) dan [`packages/theme-aurora/README.md`](packages/theme-aurora/README.md).
Ukuran terukur: CSS 7,7 kB gzip, JS 52,9 kB gzip; semua aset self-hosted (tanpa CDN). Paket
ini juga mengekspor `createApiClient` untuk memanggil `/api/v1` dengan envelope error,
timeout, dan CSRF same-origin.

## Admin UI generator

PHASE 8 menghasilkan panel admin Svelte 5 yang langsung berjalan di `/admin`: shell Aurora,
sidebar permission-aware, dashboard config-driven (statistik, tren bulanan, aktivitas, tautan
cepat), profil, pengaturan, notification center, dan halaman CRUD per resource.

```bash
php smile auth:install
php smile make:admin --title="Admin Sekolah"
php smile bake crud Student --ui
cd resources/js/admin && npm install && npm run build
```

API admin berada di `/admin/api/*` (sesi + CSRF + `can:<resource>.<action>`), terpisah dari
`/api/*` yang stateless. Setiap resource menulis berkasnya sendiri (`pages/<Model>*.svelte`,
`routes.ts`, menu, route API), lalu digabungkan Vite, sehingga menambah resource baru tidak
menimpa yang lama. Form menangani `foreignId` ber-`references` sebagai dropdown relasi, field
`json` dengan editor + validasi, field `file` lewat upload aman, dan `richText` dengan editor
Markdown. `--dry-run`, konflik exit `7`, dan `.bak` sama dengan `bake`.
Panduan, batasan, dan hasil verifikasi ada di [`docs/ui-generator.md`](docs/ui-generator.md)
dan ADR-0011. Panel masih SPA tanpa SSR, tetapi login, navigasi hash, CRUD, validasi 422,
dan penghapusan kini diuji otomatis lewat Playwright (`tests/e2e/`).

## Pengembangan

```bash
# Makefile mengekspor PATH PHP 8.4 (XAMPP php84) — tanpa ekspor manual:
make install            # composer install
make test               # PHPUnit
make analyse            # PHPStan level 8
make format-check       # PHP-CS-Fixer dry-run
make check              # ketiganya

# Satu perintah tanpa make (Composer otomatis memakai PHP 8.4):
./tools/php84 "$(command -v composer)" test
```

Membuat proyek baru dari skeleton (di dalam monorepo, package belum dipublikasikan ke Packagist):

```bash
php packages/cli/bin/smile new demo --path=/tmp
cd /tmp/demo
php smile doctor
php smile route:list
php smile serve
```

## Dokumentasi dua jalur

Developer docs dan student docs dibangun dari satu sumber Markdown di `docs/` (D15, D19):

- Indeks: [`docs/README.md`](docs/README.md)
- Developer: [`docs/landing-studio.md`](docs/landing-studio.md), [`docs/api.md`](docs/api.md),
  [`docs/frontend.md`](docs/frontend.md), [`docs/ui-generator.md`](docs/ui-generator.md),
  [`docs/integration.md`](docs/integration.md), [`docs/security.md`](docs/security.md),
  [`docs/testing.md`](docs/testing.md), dan [`docs/deployment.md`](docs/deployment.md)
  (shared hosting). Panduan upgrade rilis ada di [`UPGRADING.md`](UPGRADING.md).
- Siswa: [`docs/learning/README.md`](docs/learning/README.md) — 12 modul, 3 tutorial,
  latihan, dan rubrik. Pengembangan baru dibekukan sampai gate ADR-0016 lulus.
- Contoh: [`examples/DataSiswa`](examples/DataSiswa/README.md) dan aplikasi Buku Tamu di
  skeleton.

Situs dokumentasi VitePress tersedia untuk developer/CI (ADR-0014, PHASE 12) dan tetap membaca
sumber Markdown yang sama. Dependency hanya ada di `docs/package.json`:

```bash
npm --prefix docs ci
npm --prefix docs run docs:dev     # pratinjau lokal
npm --prefix docs run docs:check   # tautan + anchor, lalu build
```

Hasil build `docs/.vitepress/dist/` adalah file statis; server produksi tidak memerlukan Node.
Deploy ke hosting belum dilakukan.
