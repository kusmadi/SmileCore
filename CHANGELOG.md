# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/) dan versi mengikuti D18: `0.x` sampai gate ADR-0016 lulus; `1.0.0` hanya setelah gate (PHASE 12 maksimal `1.0.0-rc`).

## [Unreleased]

### Fixed

- `SessionManager` tidak lagi menyimpan file session dan mengirim cookie untuk request
  anonim yang tidak memakai session sama sekali (tanpa data, token CSRF, atau flash).
  Sebelumnya setiap request tanpa cookie membuat satu file session baru di
  `storage/framework/sessions`, sehingga bot atau penyerang dapat menumpuk file dan inode
  hanya dengan GET berulang. Route yang memakai session (form dengan token CSRF, login,
  flash) tetap mendapat cookie dan file seperti biasa.

## [1.0.0-rc4] — 24 Desember 2026

Kandidat rilis keempat. Semua package `smilecore/*`, `SmileCore\Foundation\Version::CURRENT`,
tema Aurora, templat aplikasi, dan OpenAPI yang dihasilkan memakai `1.0.0-rc4`.
Versi `1.0.0-rc`, `1.0.0-rc2`, dan `1.0.0-rc3` tetap tersedia di Packagist dan tidak diubah.
Tidak ada perubahan API publik, skema database, atau migration.

### Fixed

- `ResponseEmitter` dan router `smile serve` menghapus header `X-Powered-By` sebelum
  mengirim respons, baik respons dinamis maupun aset statis. Versi PHP tidak lagi bocor
  walau `expose_php = On`. Ditemukan lewat DAST ZAP baseline; run ulang ZAP menjadi
  0 High, 1 Medium, 0 Low, 2 Info (Medium: trade-off CSP yang terdokumentasi).
- Router `smile serve` mengirim `X-Content-Type-Options: nosniff` untuk aset statis.
  Contoh Nginx di `docs/deployment.md` dan `docs/vps-test.md` menambah blok aset statis
  dengan header yang sama serta saran `expose_php = Off`.

### Added

- Prosedur uji VPS Nginx + PHP-FPM di `docs/vps-test.md` (checklist, templat hasil, batas).
- Kontrak API publik diperketat: config key lewat helper package dan path output stub
  dicatat di `docs/api-php.md` serta diperiksa test kontrak.

## [1.0.0-rc3] — 23 Desember 2026

Kandidat rilis ketiga. Semua package `smilecore/*`, `SmileCore\Foundation\Version::CURRENT`,
tema Aurora, templat aplikasi, dan OpenAPI yang dihasilkan memakai `1.0.0-rc3`.
`1.0.0-rc` dan `1.0.0-rc2` tetap tersedia di Packagist dan tidak diubah.

### Fixed

- Paket `smilecore/framework` versi `1.0.0-rc2` di Packagist masih menunjuk commit
  sebelum `Version::CURRENT` dinaikkan, sehingga aplikasi baru melaporkan
  `SmileCore 1.0.0-rc`. Packagist menolak perubahan referensi tag yang sudah
  dipublikasikan (versi dari tag bersifat immutable), jadi identitas versi yang benar
  diterbitkan ulang sebagai `1.0.0-rc3` untuk semua paket. Tidak ada perubahan
  perilaku lain dibanding `1.0.0-rc2`.

## [1.0.0-rc2] — 22 Desember 2026

Kandidat rilis kedua. Semua package `smilecore/*`, `SmileCore\Foundation\Version::CURRENT`,
tema Aurora, templat aplikasi, dan OpenAPI yang dihasilkan memakai `1.0.0-rc2`.
Versi `1.0.0-rc` tetap tersedia di Packagist dan tidak diubah.

### Fixed

- Router `smile serve` tidak lagi menyajikan dotfile di `public/` (misalnya `/.htaccess`
  dan `/.env`) sebagai file statis; segmen berawalan titik ditolak kecuali `/.well-known`
  dan request diteruskan ke front controller. Ditemukan lewat DAST lokal (Nuclei) dan
  diverifikasi dengan curl (`/.htaccess` dan `/.env` sekarang 404).
- Audit 22 Desember 2026: timestamp UTC yang ditulis dengan `gmdate()` dibaca dengan
  `strtotime()` lokal di `LoginThrottle`, `TwoFactor`, dan `RememberMe`. Di zona
  `Asia/Jakarta` (default skeleton), blokir login setelah 5 kegagalan hanya bertahan 1
  detik, bukan 15 menit, dan masa berlaku token "Ingat saya" bergeser 7 jam. Ketiganya
  kini mem-parse waktu sebagai UTC; tes regresi mengunci `retryAfter` dan masa berlaku
  token di zona non-UTC.
- Token API dengan kolom `abilities` kosong atau rusak tidak lagi dianggap wildcard `*`
  (gagal tertutup: tanpa ability berarti tidak punya izin). Kode TOTP dan kode pemulihan
  2FA diklaim secara atomik, jadi dua request bersamaan dengan kode yang sama hanya lolos
  satu kali.

### Added

- `tools/dast-local.sh` untuk DAST lokal terkunci loopback dengan OWASP ZAP/Nuclei dan
  `tools/k6-example.js` untuk uji beban endpoint baca aplikasi contoh. Panduan ada di
  `docs/testing.md` §10–§11; hasil lokal dicatat di
  `docs/architecture/audits/2026-12-22-audit-perbaikan.md`.

## [1.0.0-rc] — 20 Desember 2026

Kandidat rilis pertama. `0.1.0` tidak pernah dipublikasikan; seluruh entri di bawah ini
merupakan isi kandidat. `1.0.0` final hanya setelah gate ADR-0016 lulus. Semua package
`smilecore/*`, tema Aurora, dan OpenAPI yang dihasilkan memakai `1.0.0-rc`.

### Added

- OAuth/social login opsional untuk Google dan GitHub (`OAuthClient`, `SocialAccount`, `OAuthController`, tabel `social_accounts`, config `auth.oauth`). State disimpan di sesi sekali pakai; akun ber-2FA ditolak lewat OAuth; pembuatan akun baru hanya bila registrasi aktif. `auth:install` menambah migration/route upgrade.
- `auth:install --ui` menulis halaman auth Svelte 5 (`resources/views/auth/svelte.php`, route `auth.ui`, dan 6 file proyek di `resources/js/auth/`); build membutuhkan Node.
- Cache Redis (`RedisStore`, driver `redis` di `CacheManager` dan `config/cache.php`) dengan koneksi TCP RESP murni PHP; env `REDIS_*`.
- Disk S3-compatible (`S3Disk`, driver `s3` di `StorageManager`, contoh disk di `config/storage.php`) dengan SigV4 murni PHP; env `S3_*`.
- `storage:link` membuat symlink relatif `public/storage -> ../storage/app/public`; disk `public` kini memakai root `storage/app/public`.
- `route:cache`/`route:clear` (`Router::export()`/`import()`, cache `bootstrap/cache/routes.php` dibaca `HttpServiceProvider`); action Closure/middleware objek ditolak.
- Theme Manager (`ThemeManager`) dan command `theme:list`, `theme:current`, `theme:install`, `theme:use`, `theme:update`, `theme:remove`, `theme:customize`, `theme:preview`; aset dipublikasikan ke `public/themes/<nama>/` dan perubahan developer dipertahankan kecuali `--force`.
- Validator otomatis dan `FormRequest`: `SmileCore\Validation\Validator` mendukung aturan `required`, `nullable`, `string`, `email`, `url`, `ip`, `integer`, `numeric`, `boolean`, `array`, `date`, `json`, `in:`, `not_in:`, `min:`, `max:`, `size:`, `between:`, `same:`, `confirmed`, `regex:`, `unique:`, dan `exists:` (opsional memakai koneksi database), dengan pesan kustom. `FormRequest` menyediakan `rules()`, `messages()`, `validator()`, dan `validate()`; stub `make:request` dan command `make:service` ikut diperbarui. Kegagalan melempar `ValidationException` yang dirender sebagai JSON 422 `validation_failed` atau halaman error.
- Halaman akun auth: `GET`/`POST /account/profile` (ubah nama/email, reset verifikasi bila email berubah dan verifikasi aktif), `GET`/`POST /account/password` (cegah password salah, ikuti `PasswordPolicy`, cabut sesi lain dan token remember), dan `GET /account/login-history` (tabel `login_histories`, retensi `auth.login_history.retention_days` default `90`). `Auth::attempt()` mencatat percobaan berhasil/gagal beserta IP dan user agent. `auth:install` menambah view dan migration upgrade untuk instalasi lama.
- Scheduler: `SmileCore\Schedule\CronExpression` dan command `schedule:run` (`--force`, `--dry-run`, `--task`) membaca `config/schedule.php` (`tasks`: `name`, `cron`, `command`, opsional `timeout`/`enabled`), menjalankan command SmileCore lewat subprocess tanpa shell, dan keluar `1` bila ada task gagal (`124` bila timeout).
- Channel notifikasi `fcm` (HTTP v1 dengan `GoogleFcmSender` ber-JWT RS256 dan `FcmSender` yang dapat diganti) serta `whatsapp` (Cloud API Meta). `Notification` mendapat `toFcm()` dan `toWhatsApp()`; config, `.env.example`, dan dokumentasi deployment/integrasi diperbarui.
- Paket generator berganti nama dari `smilecore/bake` menjadi `smilecore/smile` dengan namespace `SmileCore\Smile` (sebelumnya `SmileCore\Bake`), agar selaras dengan nama framework. Perintah CLI tetap `php smile bake`, nama file `bake.lock`, dan penanda `@bake` tidak berubah.
- Foreign key dan `onDelete` di generator: field schema `foreignId` yang punya `references` kini menghasilkan `$table->foreign(...)->references(...)->on(...)` di migration, dan opsi `onDelete` (`cascade`, `restrict`, `set null`, `no action`, `set default`) menentukan aksi saat baris induk dihapus. Nilai yang tidak dikenal, atau `onDelete` tanpa `references`, ditolak sebelum file ditulis. `Schema\Blueprint` mendapat method `foreign()` yang mengembalikan `ForeignKeyDefinition`; introspeksi `bake scaffold` juga membaca kembali foreign key dan aksi delete-nya. Tabel induk harus dibuat lebih dulu karena Bake tidak mengurutkan migration.
- Middleware opsional `Http\Middleware\RequestLog`: satu baris per request di `storage/logs/request.log` berisi method, path, status, durasi, `request_id`, dan alamat visitor dari `ClientIp::from()`; query string tidak dicatat. Tambahkan ke `http.middleware` setelah `TrustProxies` dan `RequestId`. Galat route, kontroler, dan middleware route kini dirender di dalam pipeline (`Kernel::dispatchSafely()`), sehingga baris log memuat status yang benar-benar diterima klien (mis. `status=404`) dan `request_id` yang sama dengan header respons; exception dari middleware global masih dicatat `status=500`.
- Pencabutan sesi per perangkat: tabel `auth_sessions` menyimpan hash session id, IP, dan user agent per login. `Auth::user()` menolak sesi yang barisnya sudah dihapus. Halaman `GET /account/sessions` menampilkan perangkat yang masuk; `POST /account/sessions/revoke` mengeluarkan satu perangkat dan `POST /account/sessions/revoke-others` mengeluarkan semua perangkat lain. Logout menghapus baris perangkat itu; ganti password memindahkan baris ke id baru. Config `auth.sessions.retention_days` (default `30`); `Auth::login()` menerima IP dan user agent opsional. Instalasi lama mendapat migration `*_add_auth_sessions.php` dan view `sessions.php`; route disalin manual.
- 2FA wajib untuk pengguna dengan role `is_system` selama `auth.two_factor.enabled` dan `auth.two_factor.require_system_roles` (default `true`) aktif. Password yang benar tidak membuat sesi bila 2FA belum terdaftar: pengguna hanya mendapat keadaan pending dan halaman baru `GET`/`POST /two-factor/enroll` (pendaftaran, konfirmasi kode pertama, lalu sesi dibuat dan kode pemulihan ditampilkan sekali). `GET /two-factor-challenge` mengalihkan ke pendaftaran selama pending adalah pendaftaran, cookie "Ingat saya" tidak bisa melewatinya, dan `POST /two-factor/disable` ditolak (409) untuk role sistem. `TwoFactor::requiredFor()` dan `beginPendingEnrollment()` baru; `TwoFactor` menerima `Rbac` opsional. Instalasi lama perlu menambahkan dua route itu ke `routes/auth.php` dan view `resources/views/auth/two-factor-enroll.php`.
- Error log kini mencatat alamat visitor: `ExceptionRenderer` meneruskan `ClientIp::from($request)` ke `Handler::report()`, sehingga entri `storage/logs/app.log` memuat `request_id=` dan `ip=` (mis. `ip=203.0.113.9`, bukan alamat Cloudflare). Nilai yang bukan IP valid dicatat `ip=unknown` agar header request tidak dapat memecah baris log. `Handler::report()` mendapat parameter ketiga opsional `$clientIp`; pemanggil lama tetap bekerja.
- Command CLI `proxy:cloudflare` (`--write`, `--file`): mengunduh daftar rentang resmi Cloudflare (`ips-v4` dan `ips-v6`), memeriksa setiap baris adalah CIDR valid, lalu mengganti `config/cloudflare-proxies.txt` sebagai satu kesatuan. `config/http.php` menggabungkan file itu dengan `TRUSTED_PROXIES`, sehingga rentang Cloudflare tidak perlu disalin dengan tangan dan rentang yang sudah ditarik tidak tertinggal. Bila unduhan gagal atau satu baris tidak valid, file lama tidak berubah. Untuk proyek yang sudah terpasang, tambahkan pembacaan file ini ke `config/http.php` sendiri.
- Middleware `TrustProxies` + config `http.trusted_proxies` (`TRUSTED_PROXIES` di `.env`): menerima `X-Forwarded-Proto: https` dan `X-Forwarded-For` hanya dari proxy tepercaya (IP atau CIDR, IPv4/IPv6), sehingga cookie sesi tetap `Secure` dan HSTS aktif saat TLS berakhir di Nginx, load balancer, atau Cloudflare. Daftar yang sama dipakai untuk alamat visitor: `ClientIp::from($request)` membaca entri paling kanan yang bukan proxy tepercaya, dan rate limit serta `login_attempts.ip` memakai helper itu. Middleware berjalan paling luar. Proyek yang sudah terpasang perlu menambahkan kelasnya ke `config/http.php` sendiri.
- Throttle login per akun: `login.account_max_attempts` (default `20`) menghitung kegagalan dari semua alamat IP, di samping batas per (email+IP). Login yang berhasil menghapus kegagalan sebelumnya. Menahan tebak password yang berpindah IP.
- `POST /forgot-password` dibatasi `throttle:5,15` agar satu sumber tidak dapat membanjiri kotak masuk orang lain. `POST /reset-password` dibatasi `throttle:10,15`. Proyek yang sudah terpasang perlu menambahkan middleware ini ke route-nya sendiri; `auth:install` tidak menimpa route yang ada.
- Command CLI `mail:test <email>`: mengirim satu email reset percobaan lewat `mail()` dengan template dan pengirim yang sama seperti reset password asli, untuk memastikan delivery di shared hosting. Menolak jalan (exit `8`) bila transport bukan `mail`; tautan di email sengaja tidak valid.
- Command CLI `two-factor:reset <email>` untuk support: menghapus secret TOTP dan kode pemulihan satu pengguna, mencabut token "Ingat saya" miliknya (agar perangkat lama tidak menjadi login penuh setelah 2FA hilang), dan tidak menyentuh pengguna lain. Idempoten; exit `0` walau 2FA sudah tidak aktif.
- `tools/build-app-template.php` membuat templat `smilecore/app` yang siap `composer create-project`: nama/versi/lisensi nyata, tanpa blok `repositories`, tanpa placeholder `{{...}}`, plus `scripts/post-create-project.php` yang mengisi `.env` (nama aplikasi dari direktori, `APP_KEY` acak 64 karakter) dan menyiapkan `storage/`. `docs/release.md` memuat prosedur publikasi dan verifikasi lokal memakai repositori `path`.
- Tautan reset password dan verifikasi email kini dikirim lewat mailer notifikasi yang sudah ada (`notification.channels.mail`), bukan file di `storage/app/`. `MailerResetLinkSender` dan `MailerVerificationLinkSender` membuat `MailMessage` (subjek, isi teks, dan tautan aksi), sehingga shared hosting cukup memakai `MAIL_TRANSPORT=mail` + `MAIL_FROM`; `log` tetap default untuk lokal, dan tanpa `NotificationServiceProvider` auth jatuh ke `LogMailer` di `storage/logs/mail.log`. Binding `ResetLinkSender`/`VerificationLinkSender` tetap bisa diganti aplikasi; kelas `File*` dipertahankan untuk kompatibilitas.
- Verifikasi dua langkah (TOTP, RFC 6238): `TwoFactor` membuat secret 20 byte tanpa dependensi eksternal, menyimpannya terenkripsi AES-256-GCM dengan kunci turunan `APP_KEY`, menerima kode 6 digit dalam jendela jam kecil, mencatat langkah waktu sehingga kode tidak bisa dipakai ulang, dan menyimpan 10 kode pemulihan sekali-pakai sebagai SHA-256. Halaman `GET /two-factor` (aktifkan, konfirmasi dengan kode, matikan dengan password, buat kode pemulihan baru) dan langkah login `GET`/`POST /two-factor-challenge`; password benar hanya menyimpan tantangan di sesi, lima jawaban salah atau `pending_minutes` habis mengakhiri tantangan, dan cookie “Ingat saya” tidak pernah melewati 2FA. Tabel baru `two_factor_authentications`; config `auth.two_factor.enabled` (default `false`), `issuer`, `window`, `recovery_codes`, `pending_minutes`; `auth:install` menambah migration dan view baru.
- Verifikasi email: `EmailVerification` membuat token stateless bertanda tangan HMAC (`APP_KEY`) berisi id user, masa berlaku, dan hash email; `GET /email/verify/{token}` mengisi `email_verified_at`, `POST /email/verification-notification` mengirim ulang dengan jawaban yang tidak membocorkan keberadaan akun (dibatasi `throttle:5,60`), middleware `verified` menolak user yang belum terverifikasi, dan login menolak (403) sebelum verifikasi. Config `auth.verification.enabled` (default `false`) dan `expires_minutes`; transport tautan dapat diganti lewat `Mail\VerificationLinkSender`.
- Login “Ingat saya”: `RememberMe` menyimpan cookie `selector:validator` di tabel `remember_tokens` (hanya hash validator dan hash password saat issue), middleware `RememberMeSession` memulihkan sesi, dan logout menghapus token perangkat itu. Ganti/reset password otomatis membatalkan semua token. Config baru `auth.remember.enabled`, `lifetime_days`, `cookie`; `auth:install` menambahkan middleware ke `config/http.php` setelah `StartSession`.
- `tools/build-release.php` membuat arsip ZIP setiap paket `smilecore/*` tanpa `vendor/`, `node_modules/`, `tests/`, atau `demo/`, plus `SHA256SUMS`. Prosedur publikasi Packagist dan `composer create-project` ada di `docs/release.md`.
- Template server-rendered di `packages/theme-aurora/templates/`: `layout.php` (shell + nav),
  `auth.php` (form masuk + galat), `table.php` (tabel/empty state), plus `README.md` berisi
  daftar variabel. `Aurora::template($name)` mengembalikan path absolut dan menolak nama di
  luar `[a-z][a-z0-9-]*`; semua nilai di-escape, `$content` dianggap HTML aman.
- `examples/DataSiswa` kini memakai tema Aurora: `smilecore/theme-aurora` sebagai dependency,
  `public/assets/aurora/` (hasil `publish()`), layout tipis yang `require`
  `Aurora::template('layout')`, dan view CRUD memakai kelas `.sc-*` (tanpa blok CSS sendiri).
  Kartu statistik di beranda (total, aktif, lulus, kelas) tetap tampil walau database belum siap.
- `php smile serve` menjalankan dev server dengan `PHP_BINARY` (PHP yang sama dengan yang
  menjalankan perintah), bukan `php` dari `PATH` — proyek yang butuh PHP 8.5 tidak lagi
  dilayani binary lain. Proses dijalankan tanpa shell (`proc_open` + `cwd`), jadi path
  dengan spasi tidak perlu di-escape dan `cd` tidak dipakai.
- `smile serve` memakai router `packages/cli/resources/dev-router.php`: semua respons
  `Cache-Control: no-store`, dan berkas statis disajikan dengan `Content-Type` yang benar.
  Reload biasa tidak lagi menampilkan CSS/JS lama.
- Template `layout.php` menerima `$lang` (default `id`); `table.php` menyelaraskan jumlah sel
  dengan jumlah kolom.
- Perbaikan layout hasil uji browser: `body.sc-app` tanpa margin bawaan, semua kelas `sc-*`
  memakai `border-box` sehingga `.sc-page` tidak lagi melebar melewati kolomnya, sidebar
  mengikuti tinggi konten, `.sc-page > * + *` memberi jarak antar-blok, dan sel tabel
  `nowrap`. `layout.php` menambah menu drawer untuk layar < 64rem (nonce CSP).
- Sidebar desktop kini `position: fixed` selebar kolomnya, sehingga tetap di atas saat
  halaman digulir (sebelumnya `sticky` + `align-self: stretch` membuatnya setinggi
  halaman dan ikut hilang). Kolom isi tetap di kolom kedua dan turun ke satu kolom di
  bawah 64rem.
- Tabel 10 kolom kini muat tanpa scroll samping pada 1024px: label `thead` boleh
  membungkus, padding sel tabel lebar dipadatkan ke 0,375rem, kolom teks panjang minimal
  7rem, dan `min-width` turun dari 60rem ke 52rem.
- Sidebar memakai `top`/`bottom`/`left` eksplisit, bukan shorthand `inset`, supaya
  `position: fixed` tetap bekerja di peramban lama.
- Drawer navigasi kini punya tombol tutup sendiri (`.sc-sidebar__close`) di pojok kanan
  atas, di `layout.php` dan `AppShell.svelte`, jadi tidak perlu menekan backdrop.
- `Card` menerima prop `class`; formulir demo memakai `.sc-form`, jadi lebarnya sama
  dengan formulir siswa di `layout.php`.
- Kelas baru `.sc-form` membatasi kartu formulir ke `max-width: 40rem` dan rata kiri
  dengan judul halaman; formulir siswa tidak lagi melebar 881px di layar 1265px.
- `.sc-stat-grid` memakai satu container query pada `.sc-page`, jadi kartu mengikuti
  lebar isi (bukan lebar jendela): satu kolom, dua mulai 26rem, tiga untuk tiga kartu
  mulai 39,5rem, dan empat mulai 53rem. Sidebar yang mengembang atau menciut tidak perlu
  aturan sendiri. Demo Svelte dan
  dasbor aplikasi admin hasil generator juga memakai
  `.sc-stat-grid`, bukan grid `auto-fit` sendiri, supaya kartunya tidak pernah tersisa
  tiga plus satu.
- `AppShell.svelte` menutup drawer dengan tombol Escape seperti `layout.php`, mengunci
  gulir halaman selama drawer terbuka, dan tombol menu melaporkan `aria-expanded`.
- Kolom aksi (`sc-table--wide` kolom terakhir) kini `position: sticky` di kanan, jadi
  tombol Lihat/Ubah/Hapus selalu terlihat walau nama siswa panjang dan tabel harus
  digeser. Karena itu sidebar kembali muncul mulai 64rem; layar 1280px tetap punya
  sidebar dan tombol aksi yang terlihat.
- Mode gelap: `color-scheme` kini diset di `:root` — `light` secara bawaan dan `dark` saat
  `prefers-color-scheme: dark` (kecuali `[data-theme='light']`), jadi scrollbar dan kontrol
  bawaan browser ikut gelap. Sebelumnya `body.sc-app` mengunci `color-scheme: light`.
- Tabel: modifier `.sc-table--wide` (min-width 60rem, padding rapat), `.sc-table__actions`
  untuk tombol aksi satu baris, dan `.sc-table__wrap` untuk kolom teks panjang. Daftar siswa
  memakainya, jadi tanggal/telepon satu baris dan tinggi baris turun dari ~125px ke ~57px.

**PHASE 0 — Arsitektur**

- `docs/architecture/blueprint.md`: blueprint PHASE 0 lengkap yang disetujui 28 November 2026.
- `docs/architecture/decisions.md`: register keputusan D1–D20.
- `docs/architecture/adr/0001`–`0010`: PHP baseline, monorepo, router, CLI, template engine, session auth, distribusi Aurora, Svelte 5, baseline keamanan/performa, baseline frontend Aurora.
- Monorepo `packages/*` dengan `composer.json` mandiri untuk `framework`, `cli`, `bake`, `auth`, `ui-generator`, `landing-studio`, `testing`, `theme-aurora`, `appskeleton`.

**PHASE 1 — Kernel, config, env, container, CLI dasar, error handling**

- `SmileCore\Foundation\Application`: boot idempotent, validasi konfigurasi fail-closed, binding inti ke container, siklus hidup ServiceProvider.
- `SmileCore\Container\Container`: PSR-11, factory/singleton/instance, autowiring konstruktor, deteksi dependensi melingkar.
- `SmileCore\Config\Config` + `Loader`: akses dot-notation, file `config/*.php` wajib mengembalikan array.
- `SmileCore\Env\Env`: pembacaan environment immutable + `.env` via `vlucas/phpdotenv`.
- `SmileCore\Foundation\Paths`: resolver path tanpa `..`, tidak bergantung pada working directory.
- `SmileCore\Exception\Handler`: render aman di produksi, detail hanya saat debug, laporan ke file log.
- `SmileCore\Diagnostics\Doctor`: pemeriksaan PHP, ekstensi wajib/opsional, APP_KEY, APP_ENV, `.env`, direktori writable.
- Helper `env()` untuk file konfigurasi.
- CLI `smile`: `version`, `doctor [--json]`, `new <name> [--path] [--no-install]`.
- Skeleton aplikasi (`packages/appskeleton`): `bootstrap/app.php`, `public/index.php`, `config/app.php`, service provider, `.env.example`, shim `smile`, `.htaccess`.
- Test: 46 test (container, config, env, paths, application, doctor, `smile new`) — semuanya lulus; PHPStan level 8 bersih; PHP-CS-Fixer bersih.

**PHASE 2 — HTTP engine, routing, middleware, session, CSRF, view**

- `SmileCore\Http\Response`: factory PSR-7 (html, text, json, redirect, noContent, file), `Cookie`, `ResponseEmitter`, `CallableRequestHandler`.
- `SmileCore\Http\Pipeline`: pipeline PSR-15, middleware berupa instance atau class-string yang di-resolve container.
- `SmileCore\Routing\Router`: grup (`prefix`, `as`, `middleware`), nama route, constraint `where()`, dispatch FastRoute, 404/405 + header `Allow`; `UrlGenerator`, `RouteMatch`.
- `SmileCore\Http\ArgumentResolver`: injeksi request, session (atribut request), service container, dan route parameter dengan cast tipe.
- `SmileCore\Http\Kernel`: pipeline global → routing → middleware route → controller, dengan `ExceptionRenderer` (produksi tanpa trace, JSON bila diminta, log ke file).
- `SmileCore\Session`: `Session` (regenerasi id, invalidate, dirty tracking), `SessionManager` (cookie HttpOnly/SameSite/Secure-otomatis), driver `FileSessionStorage` dan `ArraySessionStorage`.
- `SmileCore\Security\Csrf` + middleware `VerifyCsrfToken` (token per session, `hash_equals`, header `X-CSRF-TOKEN`, pengecualian via config).
- Middleware `StartSession` dan `SecurityHeaders` (nosniff, frame-options, referrer-policy, permissions-policy).
- `SmileCore\View\Engine` + `View`: template PHP native, layout, section, komponen, `e()`, `attr()`, `route()`, `asset()`; nama view divalidasi dan traversal ditolak.
- `SmileCore\Http\HttpServiceProvider`: binding HTTP stack + pemuatan file route.
- CLI: `smile route:list [--json]`, `smile serve [--host --port]`.
- Skeleton: front controller HTTP nyata, `routes/web.php`, `config/http|session|security.php`, contoh CRUD Buku Tamu (controller, service, 3 view) dengan CSRF dan redirect 303.
- Test: 116 test / 268 assertion (routing, pipeline, session, CSRF, view, HTTP feature), PHPStan level 8 bersih, PHP-CS-Fixer bersih.

**PHASE 3 — Database, query builder, ORM, migration, seeder, factory**

- `SmileCore\Database\Connection\Connection`: PDO lazy, `ATTR_EMULATE_PREPARES=false`, driver selain MySQL ditolak, transaksi, query counter + query log (dasar N+1 detector).
- `ConnectionManager`: koneksi bernama dari `config/database.php`, di-cache per proses. `DatabaseServiceProvider` menyediakan `Connection`, `Schema`, `Migrator`, `SeederRunner`.
- `SmileCore\Database\Query\Grammar` + `QueryBuilder`: identifier divalidasi lalu di-backtick, semua nilai binding, `where*`/`orderBy`/`limit`/`offset`, `insertGetId`, `count`, `exists`, `pluck`, `truncate`; `update`/`delete` tanpa `where` melempar `SmileException`.
- `SmileCore\Database\Schema`: `create` (Blueprint: id, string, text, integer, bigInteger, boolean, decimal, date, dateTime, timestamp, json, enum, foreignId, timestamps, unique/index, nullable, default), `hasTable`, `tables`, `rowCount`, `drop`, `dropIfExists`.
- `SmileCore\Database\Orm\Model`: fillable-only mass assignment, casts (int/float/bool/array/json/datetime), `created_at`/`updated_at`, `find`/`findOrFail`/`create`/`update`/`delete`/`refresh`/`toArray`, `query()`, relasi `hasMany`/`hasOne`/`belongsTo`, eager loading `with()` (satu query per relasi), dan `preventLazyLoading()` sebagai penjaga N+1.
- `SmileCore\Database\Migration\Migrator`: tabel `migrations` (migration, batch, ran_at), run per batch, `pending()`, `status()`, `rollback(--step)`, file migration mengembalikan anonymous class `extends Migration`.
- `SmileCore\Database\Seeder\Seeder` + `SeederRunner` (seeder di-resolve lewat container), `SmileCore\Database\Factory\Factory` (`make`, `create`, `createMany`, nama tabel diturunkan dari nama kelas).
- CLI: `migrate`, `migrate:rollback --step`, `migrate:status`, `db:seed --class`, `db:show`, `make:migration`, `make:seeder`, `make:factory` (stub, menolak menimpa file yang ada, exit code 7).
- Skeleton: `config/database.php`, model `App\Models\GuestbookEntry`, migration `create_guestbook_entries`, seeder + factory contoh, `DB_*` di `.env.example`, autoload `Database\Seeders\`/`Database\Factories\`. Buku tamu kini memakai model tanpa perubahan `GuestbookController` maupun view (constraint route hapus disesuaikan ke id numerik).
- `smile doctor`: cek koneksi database sebagai WARN (bukan FAIL) supaya proyek baru tetap lolos sebelum database dibuat.
- Test: 149 test / 369 assertion termasuk QueryBuilder, Schema, Migrator, Model, relasi + eager loading (`queryCount() === 3` untuk 2 relasi), factory, seeder — dijalankan terhadap MySQL 9.7.1 nyata; PHPStan level 8 bersih; PHP-CS-Fixer bersih.

**PHASE 4 — Bake generator**

- `MakeClassCommand`: alur bersama generator kelas (nama → normalisasi suffix → stub → cek konflik → tulis → laporan), memakai `FileGenerator` PHASE 3 sehingga file yang sudah ada tidak pernah ditimpa (exit code 7) dan nama tidak valid ditolak (exit code 2).
- `smile make:model <Name>`: `app/Models/<Name>.php`, extends `SmileCore\Database\Orm\Model`, nama tabel diturunkan dari nama kelas (`ClassRoom` → `class_rooms`), `$fillable`/`$casts` kosong siap diisi.
- `smile make:controller <Name>`: `app/Controllers/<Name>Controller.php`, method `index()` mengembalikan `Response::html` sehingga dapat langsung dijalankan setelah route didaftarkan; suffix `Controller` tidak digandakan.
- `smile make:middleware <Name>`: `app/Middleware/<Name>Middleware.php`, implementasi PSR-15 `MiddlewareInterface` yang meneruskan request ke handler.
- `smile make:request <Name>`: `app/Requests/<Name>Request.php` berisi `rules()` dan `messages()`; eksekusi validasi otomatis belum ada (lihat “Belum tersedia”).
- Stub baru: `packages/cli/stubs/model|controller|request|middleware.stub`; keempat perintah terdaftar di `smile list` dan punya `--help` dengan contoh.
- Test: generate → `php -l` → require dan jalankan controller (200), middleware (meneruskan response), serta request `rules()`; konflik file, nama tidak valid, dan di luar proyek.
- Verifikasi manual: proyek hasil `smile new` + empat generator, route `/student` didaftarkan lalu diakses lewat `php -S` → 200 `<h1>Student</h1>`.

**PHASE 4 — Bake CRUD, API, relasi, introspeksi**

- `SmileCore\Bake\Bake`: generation plan untuk model, migration, controller, CRUD, API, dan relasi. `FieldSet` menjadi satu sumber untuk model, migration, validasi, form, filter, dan resource; definisi berasal dari `database/schema/<table>.php` atau introspeksi `information_schema`.
- `Field`/`FieldSet`: tipe kolom, nullable, unique, index, default, enum, foreign key, label, aturan validasi, markup form; `FieldSet::migrationBody()` selalu memakai `$table->id()` dan `timestamps()`.
- `Introspector`: membaca kolom nyata (termasuk enum, decimal, json, foreignId) dan menandai `fromDatabase` sehingga scaffold tidak membuat migration untuk tabel yang sudah ada.
- `GenerationPlan`: validasi konflik sebelum menulis, `bake.lock`, penulisan atomik, merge route block idempoten (`// @bake:<table> begin/end`), import, dan entry array config. `--dry-run` tidak menulis, `--force` menyimpan `.bak` (exit code 7 untuk konflik tanpa `--force`).
- Stub di `packages/bake/stubs`: model, factory, migration, service, controller web, API controller/resource, view index/show/create/edit/form, layout opsional, validation exception.
- `smile bake`: `model`, `migration`, `controller`, `crud`, `api`, `relation`, `scaffold`, mode interaktif; opsi `--from-db`, `--table`, `--api`, `--foreign-key`, `--dry-run`, `--force`.
- API: route di `routes/api.php` (GET/POST/GET id/POST id/DELETE id), entry otomatis di `config/http.php`, `api/*` dikecualikan dari CSRF di `config/security.php`, resource JSON, dan OpenAPI stub di `docs/openapi/<table>.json`. Parser body menerima form-encoded maupun JSON (termasuk saat `$_POST` kosong).
- Pagination framework: `Paginator`, `QueryBuilder::paginate()`, `Orm\Builder::paginate()`; daftar CRUD memakai pencarian, filter enum, sort, dan pagination.
- `examples/DataSiswa`: aplikasi nyata hasil `smile new` + `smile bake crud Student --api` (schema, migration, seeder lima siswa, CRUD web, JSON API, README).
- Test: `BakeCrudTest` menjalankan acceptance penuh — generate → `php -l` → migrate → CRUD web (create/read/update/delete, filter, pagination, CSRF) → API (list tersaring, create 201, validasi 422, delete 204) → scaffold introspeksi tabel existing. Total suite 161 test / 512 assertion; PHPStan level 8 bersih; PHP-CS-Fixer bersih.

**PHASE 5 — Auth & RBAC**

- `SmileCore\Auth\Auth`: login/logout berbasis session cookie, regenerasi ID saat login, dan validasi hash password per request sehingga ganti/reset password membatalkan semua session lama.
- `PasswordHasher` (`password_hash`, argon2id bila tersedia), `PasswordPolicy` (minimal 10 karakter, daftar password umum lokal, tidak memuat email/nama).
- `LoginThrottle`: 5 kegagalan per (email+IP) dalam 15 menit → HTTP 429 + `Retry-After`; pesan login selalu generik (tanpa enumerasi akun).
- `PasswordBroker`: token 32 byte, SHA-256, sekali pakai, kedaluwarsa 60 menit; transport `ResetLinkSender` (default file 0600 untuk pengembangan).
- RBAC: `Rbac` + `Gate`, multi-role, role `is_system` sebagai super-admin, permission `resource.action`, middleware route `can:<permission>` dan `Authenticate`/`Guest` (401 JSON untuk API, redirect lokal).
- UI auth server-rendered: login, lupa password, reset password, registrasi opsional (404 bila nonaktif), layout mandiri, CSRF pada semua form.
- Installer `smile auth:install` (`--preset`, `--features`, registrasi): migration `users/password_reset_tokens/login_attempts/roles/permissions/role_permission/user_role`, `config/auth.php`, `routes/auth.php`, `app/Models/User.php`, view, pendaftaran `AuthServiceProvider` + route di `config/http.php`; idempoten dan tidak menimpa file developer.
- CLI: `make:role [--system]`, `make:permission`, `role:grant [--revoke]` (idempoten).
- Pipeline middleware menerima parameter `Class:argumen` melalui `MiddlewareWithArgument`.
- Security test baru `tests/Security/AuthSecurityTest` (9 test / 70 assertion): login sukses/gagal generik, session ID berubah, logout membatalkan session, 6 percobaan → 429, CSRF wajib, RBAC 200/403 + role sistem, reset sekali pakai + session lama mati, password ter-hash, mass assignment tidak bisa menaikkan privilege, registrasi nonaktif 404, serta perintah RBAC. Suite penuh 172 test / 604 assertion; PHPStan level 8 dan PHP-CS-Fixer bersih.

**PHASE 6 — Security & Performance**

- `RequestId` middleware: `X-Request-ID` pada semua respons (termasuk error), dipakai ulang hanya bila cocok pola aman; log memuat `request_id`.
- `SecurityHeaders` diperluas: CSP dengan nonce per respons (`csp_nonce()` untuk inline script), HSTS hanya lewat HTTPS, `csp.report_only`, override header, dan direktif tambahan lewat `config/security.php`.
- `HandleCors` deny-by-default: hanya Origin yang persis terdaftar, `*` ditolak bila credentials aktif, preflight `OPTIONS` 204, `Vary: Origin`.
- `RequestSizeLimit`: tolak body > `security.max_body_bytes` dengan 413 sebelum controller (cek `Content-Length` dan ukuran stream).
- `SmileCore\Security\RateLimiter` (fixed window di atas cache) + middleware route `throttle:maksimal,menit` dengan `429`, `Retry-After`, `X-RateLimit-*`.
- `SmileCore\Cache`: interface `Store`, driver `ArrayStore`, `FileStore` (hash key, tulis atomik 0640, kedaluwarsa), `DatabaseStore`; `Cache` (`get`, `put`, `forever`, `remember`, `rememberForever`, `has`, `forget`, `flush`, `increment`) dan `CacheServiceProvider`.
- `SmileCore\Storage`: `Disk` (path per segmen, tolak `..`/absolut/backslash/null byte, 0640), `StorageManager` (disk private/public), `Upload` (MIME dari `finfo`, ekstensi dari MIME, nama acak, batas ukuran + piksel), `InvalidUploadException` → 422, `StoredFile`.
- `SmileCore\Audit`: `AuditLogger` + `FileAuditStore` (JSON-lines 0600) dan `DatabaseAuditStore` (tabel `audit_logs`), redaksi key sensitif, batas kedalaman/ukuran metadata.
- `ExceptionRenderer`/`Handler`: kode permintaan pada HTML/JSON error dan log; produksi tetap tanpa pesan/path/trace.
- Config cache: `Application` membaca `bootstrap/cache/config.php` bila ada; CLI `cache:clear`, `config:cache`, `config:clear`.
- CLI `benchmark [--iterations]`: bootstrap, config-load, route-dispatch, http-kernel, cache-put-get, `select 1`, memori puncak.
- Skeleton + `examples/DataSiswa`: `config/cache.php`, `config/storage.php`, `config/audit.php`, `config/security.php` diperluas, provider cache/storage/audit terdaftar, urutan middleware global diperbarui.
- Dokumentasi: `docs/security.md` (panduan + skema DDL) dan ADR-0009.
- Test: `SecurityPhase6Test` (CSP/nonce, HSTS, request ID, 413, CORS, 429, error aman, upload disguised PHP, traversal), unit cache/rate limiter/storage/audit, dan integrasi DB untuk `DatabaseStore` + `DatabaseAuditStore`. Suite penuh 207 test / 773 assertion; PHPStan level 8 dan PHP-CS-Fixer bersih.
- Benchmark contoh di mesin pengembangan saat PHASE 6 (PHP 8.4.24, 20 iterasi): bootstrap 52.9 ms, config-load 1.15 ms/op, route-dispatch 1.23 ms/op, http-kernel 2.95 ms/op, cache-put-get 1.96 ms/op, `select 1` 0.71 ms/op, memori puncak 6 MB. Build 8.4.24 itu berasal dari Homebrew dan sejak baseline pindah ke XAMPP `php84` 8.4.23 angka ini menjadi rekaman historis (belum diukur ulang). Bukan jaminan performa; lihat `docs/security.md` §9.

**PHASE 7 — Aurora UI**

- `packages/theme-aurora`: token tunggal `tokens/aurora.tokens.json` → `dist/tokens.css` (73 variabel dasar, 27 warna semantik × mode terang/gelap) + `dist/aurora.tokens.json`; `scripts/build-tokens.mjs --check` mendeteksi artefak basi.
- Application shell Svelte 5: `AppShell`, `Sidebar` (grup, submenu, badge, collapse, permission via `can()`), `Navbar`, `Breadcrumb`, `ThemeToggle`, `NotificationCenter`, `UserMenu`, command palette `⌘K`/`Ctrl+K`, drawer mobile, toast host.
- 39 komponen: primitif & form (Button, Input, Textarea, Select, Checkbox, Radio, Switch, FormField, FileUpload), feedback (Alert, Dialog, Drawer, Progress, Skeleton, EmptyState, Toast), navigasi (Tabs, Pagination, Dropdown, Breadcrumb), data (`DataTable` dengan cari/urut/pagination/pilih baris/aksi massal/visibilitas kolom/ekspor CSV, `StatCard`, `Timeline`), chart SVG `LineChart`/`BarChart`/`DonutChart`, ikon Lucide subset inline.
- Tema: mode terang/gelap/`system` dengan `localStorage`, accent kustom, `data-theme` + `color-scheme`, skrip anti-kedip, dan `prefers-reduced-motion`.
- `SmileCore\Theme\Aurora\Aurora`: publisher aset PHP yang memverifikasi `dist/manifest.json` (SHA-256) sebelum menyalin ke `public/assets/aurora`; menolak bundle basi, target traversal, dan base URL absolut; helper `stylesheets()`/`script()`.
- `scripts/verify-dist.mjs`: manifest checksum, anggaran gzip (CSS 30 kB / JS 80 kB), larangan referensi jaringan eksternal. Ukuran terukur: CSS 7,7 kB gzip, JS 51,6 kB gzip.
- Demo `packages/theme-aurora/index.html` + `demo/` memakai seluruh permukaan PHASE 7 (shell, stats, chart, tabel, form, dialog, toast, notifikasi, command palette, dark mode) dengan Tailwind untuk tata letak saja.
- Dokumentasi: `docs/frontend.md`, ADR-0010, README package, pembaruan README/CHANGELOG.
- Test: `tests/Unit/Theme/AuroraTest.php` (15 test) — checksum manifest, anggaran, kontras WCAG AA dua mode, token terdefinisi, sinkronisasi token CSS/JSON, ekspor semua komponen, larangan warna hardcoded, semantik aksesibilitas, dan publisher menolak bundle yang diubah.

**PHASE 8 — UI generator**

- `packages/ui-generator`: `UiGenerator::admin()`, `dashboard()`, `crud()` membangun `GenerationPlan` milik `bake`, sehingga `--dry-run`, konflik exit `7`, `.bak`, dan `bake.lock` identik dengan generator lain.
- Perintah baru `make:admin` (`--title`, `--theme=aurora|aurora-dark|aurora-light`, `--aurora-path`) dan `make:dashboard`; keduanya menolak berjalan tanpa Auth (exit `8`). `bake crud <Model> --ui` menambahkan API implisit + halaman admin.
- Panel admin Svelte 5 di satu route `/admin` dengan hash routing: `AppShell`, sidebar permission-aware, navbar, command palette, notification center, theme switcher, halaman dasbor/profil/pengaturan/404.
- Dashboard config-driven (`config/dashboard.php`): metrik COUNT + filter, tren bulanan 1–24 bulan, aktivitas terbaru limit 1–20, tautan cepat; entri difilter permission, identifier divalidasi, tabel hilang dilewati.
- CRUD UI per resource: DataTable server-side (`q`/`sort`/`dir`/`page`), form create/edit dengan galat 422 per kolom, halaman detail, dialog hapus, toast; tombol mengikuti `can('<table>.<aksi>')`.
- API admin di `/admin/api/*` dengan `Authenticate` + `can:<resource>.<action>` dan CSRF, terpisah dari pengecualian `/api/*`; klien mengirim `X-CSRF-TOKEN`.
- Berkas per resource (`pages/<Model>*.routes.ts`, `navigation/<table>.ts`, `routes/admin/<table>.php`) digabungkan `import.meta.glob`/config route, jadi generate resource berikutnya tidak menimpa yang sebelumnya; `config/dashboard.php` tidak pernah ditimpa.
- Aurora: `DataTable` menerima `rowActions`, `onsort`, dan `showFooter`; `Input` menerima `maxlength`; `Input` mendukung `datetime-local`.
- Dokumentasi: `docs/ui-generator.md`, ADR-0011, README package, pembaruan README/CHANGELOG.
- CRUD UI melengkapi celah PHASE 8: `foreignId` ber-`references` menjadi dropdown (`GET /admin/api/<route>/options/{field}` + `<Model>OptionsController`), field `json` punya editor dengan tombol Rapikan dan validasi `JSON.parse` sebelum kirim serta aturan `json` di service (teks form maupun array API), field `file` memakai `FileUpload` + `POST /admin/api/<route>/upload` (`<Model>UploadController`, `SmileCore\Storage\Upload`), dan field `richText` memakai editor Markdown bertoolbar. Kolom `json` tampil sebagai JSON di list/detail.
- Test: `tests/Integration/UiGeneratorTest.php` (6 test) — prasyarat Auth, isi berkas, route permission, dropdown relasi + editor JSON + upload (eksekusi controller ke disk sementara) + rich text, dashboard config-driven, dry-run/konflik/`--force` untuk berkas baru, lint PHP hasil generate. `BakeCrudTest` memverifikasi validasi JSON dan resource API. Build nyata hasil generate: svelte-check 0 error, Vite sukses (app.js 135,75 kB / 47,40 kB gzip, app.css 36,34 kB / 6,50 kB gzip).
- E2E browser: `tests/e2e/` (Playwright) membangun aplikasi fixture lewat CLI nyata di `127.0.0.1` dengan database `smilecore_e2e` yang selalu dibuat ulang, lalu menguji redirect tamu → login sesi, navigasi hash tanpa reload, create/edit/delete UI, validasi 422 per kolom, 401 API tanpa sesi, serta daftar/422/create/delete `/admin/api/*` dan `/api/v1`. Workflow `.github/workflows/ci.yml` menjalankan PHPUnit/PHPStan/PHP-CS-Fixer dan suite browser dengan MySQL service.
- Perbaikan ditemukan oleh E2E: API hasil bake kini mengirim `errors` sebagai daftar pesan per kolom (kontrak `/api/*`) dan klien admin menormalkan string/array; aksi baris `DataTable` tidak lagi memicu `onRowClick` sehingga tombol ubah/hapus tidak berpindah ke detail.

**PHASE 9 — API & integrasi**

- `SmileCore\Api`: `ApiResponse` (data/created/paginated/noContent/error), `ApiException` berkode, `ApiRequest::json()`, `ListQuery` (page/per_page/sort/filter/q dengan allowlist), `ApiVersion` middleware (header + `Deprecation`/`Sunset`), dan `ApiServiceProvider` yang mendaftarkan `/api/<versi>` dari `config/api.php`.
- Envelope JSON seragam untuk seluruh path `/api/*`: sukses `{"data", "meta"}`, gagal `{"error": {"code", "message", "details", "request_id"}}`; `ExceptionRenderer` memetakan 400/401/403/404/405/413/419/422/429/500, dan `ValidationException` menjadi 422 tanpa membocorkan detail internal.
- `QueryBuilder::whereAny()` + tipe where `nested` di `Grammar`, agar pencarian ber-`OR` tidak membatalkan filter `AND`.
- `SmileCore\Api\OpenApi\OpenApiGenerator`: OpenAPI 3.1 dari route nyata (path, method, parameter path bertipe dari constraint, operationId dari nama route, tag resource, respons standar, schema `Error`), override lewat `api.openapi.operations`/`schemas`. CLI `api:docs [--output] [--api-version] [--check]`.
- `SmileCore\Event`: `EventDispatcher` (urutan listener + wildcard `*`, listener callable/kelas invokable/`Kelas@method`/array, subscriber, batas rekursi 32), facade `Event`, `EventServiceProvider` dari `config/event.php`.
- `SmileCore\Queue`: `Job`/`ConfigurableJob`/`QueueableJob`, driver `sync`/`array`/`database` (`FOR UPDATE SKIP LOCKED`, attempts/retry/available_at, pemulihan reservasi basi), `failed_jobs`, `Worker` yang berhenti sendiri, facade `Queue`, `QueueServiceProvider`.
- `SmileCore\Notification`: `Notification` + `MailMessage`, channel `mail` (Mailer; `log`/`mail()`/`array`), `database` (`notifications` ter-scope per penerima, read/unread), `webhook` (JSON + HMAC-SHA256, tolak host privat, tanpa redirect), registry channel kustom, `Notifier`, `NotificationServiceProvider`.
- CLI: `make:job`, `queue:work [--queue --max-jobs --once]`, `queue:failed [--limit --json]`, `queue:retry <id>|--all`, `api:docs`, `api:token <email> [--name --abilities --days]`, `api:token:list <email> [--json]`, `api:token:revoke <email> <id>` (ter-scope pemilik). Stub `job.stub`.
- Auth API: `SmileCore\Auth\Api\ApiTokenStore` (token opaque `smile_<64 hex>`, hanya hash SHA-256, `last_used_at` ditulis maksimal sekali per 60 detik (`auth.tokens.touch_interval`), kedaluwarsa, revoke per pemilik) middleware `ApiAuthenticate`/`auth.api[:ability]` yang mengisi atribut `auth.user` + `auth.api_token`, dan `ThrottleApiToken`/`throttle.api` untuk kuota per token (default 120 request/menit, `auth.tokens.rate_limit`); request Bearer melewati CSRF. Keduanya dapat dipasang untuk semua route lewat `api.middleware` (urutan `auth.api` lalu `throttle.api`). Migration `api_tokens` di stub auth dan skeleton.
- Skeleton: `config/event.php`, `config/queue.php`, `config/notification.php`, `config/api.php`, `routes/api.php` (`/api/v1/health`), migration `jobs`/`failed_jobs`/`notifications`, provider event/queue/notification/API, `.env.example` (`QUEUE_CONNECTION`, `MAIL_*`, `WEBHOOK_SECRET`).
- UI: `@smilecore/aurora` mengekspor `createApiClient`/`ApiClientError` (envelope, timeout, signal, query builder, CSRF same-origin, Bearer token untuk frontend terpisah); `dist` dibangun ulang (CSS 7,7 kB gzip, JS 53,0 kB gzip).
- Dokumentasi: `docs/api.md`, `docs/integration.md`, ADR-0012, pembaruan README/CHANGELOG/`docs/frontend.md` dan README skeleton.
- Test: event dispatcher, queue worker (retry/gagal/delay/facade), notifikasi (mail/database/webhook/HMAC/channel tak dikenal), `ListQuery`, OpenAPI (termasuk security scheme), token API (hash, kedaluwarsa, revoke, ability, Bearer melewati CSRF, perintah `api:token`), integrasi API lewat kernel (versi, deprecation, 422/404/500, request id, envelope), dan integrasi DB untuk queue + notification store (isolasi antar-penerima). Suite penuh 272 test / 1555 assertion; PHPStan level 8 dan PHP-CS-Fixer bersih.
- Batasan yang tetap ada: belum ada OAuth, rate limit per pengguna, validator otomatis, scheduler daemon, adapter Redis/S3, SMTP/FCM/WhatsApp bawaan, SSR panel admin, atau uji interaksi browser otomatis.

**PHASE 10 — Landing Studio**

- `SmileCore\LandingStudio`: `SiteDocument` (validasi/slug/tema/halaman/section, simpan atomik), `SectionLibrary` (17 tipe section + varian + metadata field yang juga menjadi schema panel editor), `SectionRenderer` (HTML ter-escape, URL terfilter, ikon SVG), `Templates` (9 template multi-halaman + alias), `LandingProject` (tata letak `landing/` dan validasi target output), `Builder` (HTML/CSS, sitemap, robots, 404, JSON-LD, manifest), `Publisher` (publish/export/versi/rollback), `EditorServer` + `PreviewServer` (editor loopback dengan token per-run).
- Output statis murni: `index.html`/`<slug>.html`, `assets/style.css` responsif dengan placeholder tema, `404.html`, `sitemap.xml`, dan `robots.txt`; tidak memerlukan Node.js/PHP di hosting tujuan.
- Publishing aman: hanya berkas di `.landing-manifest.json` yang diganti/dihapus, folder non-kosong tanpa manifest butuh `--force`, dan setiap publikasi disimpan di `landing/releases/<id>/` untuk `landing:rollback`.
- Editor section (`landing:preview --edit`): API `GET/POST /api/site`, pratinjau `/preview/*`, autosave 900 ms, undo/redo, device preview, properti halaman/tema/section termasuk repeater; token `X-Landing-Token` dan penolakan `Sec-Fetch-Site` lintas-origin; hanya host loopback.
- CLI: `make:landing`, `make:page`, `landing:build`, `landing:preview [--edit]`, `landing:export`, `landing:publish`, `landing:versions`, `landing:rollback`.
- Dokumentasi: `docs/landing-studio.md`, `packages/landing-studio/README.md`, ADR-0013 (D9 section-based), pembaruan README/CHANGELOG/register keputusan.
- Test: `tests/Integration/LandingStudioTest.php` mencakup semua template, `make:landing`/`make:page`, build (viewport, canonical, OG, JSON-LD, sitemap, robots, escaping, media query), publish + versions + rollback, ekspor yang mempertahankan berkas asing, editor (token 403, lintas-origin 403, body 422, simpan + rebuild, traversal 404), dan aturan loopback. Suite penuh 294 test / 1970 assertion; PHPStan level 8 (termasuk `packages/landing-studio/src`) dan PHP-CS-Fixer bersih.

**PHASE 11 — Educational Mode**

- CLI `role:assign <role> <email> [--revoke] [--force]`: memberi/mencabut role pengguna dengan validasi role dan email, lookup pengguna, idempoten, exit code 2/4/6. Mencabut role sistem terakhir dari satu-satunya pengguna aktif ditolak (exit 5) kecuali `--force`, agar admin tidak terkunci tanpa sengaja. Modul 06 memakai perintah ini, bukan query `user_role` manual.
- CLI `user:roles <email> [--json]`: menampilkan role pengguna (teks atau JSON `email`/`user_id`/`roles`) agar penugasan bisa diverifikasi tanpa query database; pengguna tanpa role bukan error.

- `docs/learning/`: kurikulum siswa 12 modul (mencakup 20 topik blueprint §63), peta belajar, prasyarat, dan tautan ke dokumentasi developer.
- Tutorial yang bisa diikuti dari nol: `buku-tamu.md` (skeleton), `data-siswa.md` (Bake CRUD + API), `company-profile.md` (Landing Studio + publikasi + rollback).
- `docs/learning/exercises.md`: 21 latihan dengan bukti yang diminta, 6 mini project, rubrik penilaian, dan tantangan lanjutan.
- `docs/README.md` sebagai indeks dua jalur dokumentasi; `examples/README.md` sebagai indeks contoh yang benar-benar berjalan.
- ADR-0014 (D15/D19): materi Markdown terindeks, situs VitePress ditunda ke PHASE 12; contoh setengah jadi tidak di-commit.
- Perbaikan akurasi: README skeleton dan `examples/DataSiswa` tidak lagi menyebut Landing Studio/UI generator "belum tersedia"; halaman beranda skeleton tidak lagi menyebut penyimpanan file JSON.
- Test: `tests/Integration/LearningModeTest.php` memeriksa file wajib kurikulum, tautan relatif, struktur tutorial, dan menjalankan perintah inti tutorial Data Siswa (bake → file → lint) pada proyek sementara.
- Test: `tests/Integration/TutorialWalkthroughTest.php` menjalankan kedua tutorial sebagai pengguna pada database uji — `smile new`, `.env`, `migrate`, `db:seed`/`bake crud`, lalu request HTTP nyata: CSRF, create/search/update/delete Buku Tamu, validasi 422, CRUD siswa, dan API list/404/422.
- Perbaikan Bake: field `unique` sekarang menghasilkan aturan validasi `unique` (422) alih-alih membiarkan constraint database menjadi error 500; update mengabaikan baris itu sendiri. `examples/DataSiswa` ikut diperbarui.

**PHASE 12 — Situs dokumentasi dev-only**

- `docs/package.json` + `docs/package-lock.json`: VitePress `1.6.4` dipin di `devDependencies`, `type: module`, script `docs:dev`, `docs:build`, `docs:check`.
- `docs/.vitepress/config.mts`: `rewrites` `README.md`→`index.md`, `learning/README.md`→`learning/index.md`, `examples/README.md`→`examples/index.md`, `cleanUrls: false`, `ignoreDeadLinks: false`, nav + sidebar kurikulum/arsitektur/developer, pencarian lokal dengan label Indonesia.
- `docs/.vitepress/sidebar.ts`: urutan eksplisit 12 modul, 3 tutorial, latihan, referensi arsitektur, dan panduan developer.
- `docs/.vitepress/scripts/check-links.mjs`: memeriksa tautan file dan anchor heading (termasuk route absolut) sebelum build; exit 1 dengan file:baris.
- `docs/architecture/adr/index.md` dan `docs/examples/index.md` sebagai halaman jembatan agar build tidak menunjuk ke luar `srcDir`; tautan keluar `docs/` diarahkan ke `/examples/`.
- `.github/workflows/docs.yml`: `npm ci` + `docs:check`, unggah `docs/.vitepress/dist` sebagai artifact `docs-dist`.
- `.gitignore`: `docs/node_modules/`, `docs/.vitepress/cache/`, `docs/.vitepress/dist/`.
- Verifikasi: uji negatif tautan rusak menggagalkan `docs:check`; `/`, `/learning/`, satu modul, dan `/examples/` dapat disajikan statis tanpa Node; pencarian lokal mengembalikan halaman untuk `role:assign`, `Landing Studio`, dan `CSRF`. ADR-0014 diperbarui: VitePress dilaksanakan sebagai situs dev-only; deploy hosting belum dijalankan.
- `composer.json` dan `public/` tidak berubah; tidak ada dependency VitePress di runtime aplikasi.

**Audit batas produk — framework, bukan aplikasi**

- ADR-0015 (D22): SmileCore adalah advanced web framework, bukan aplikasi web/CMS/app builder; aplikasi bisnis dan domain tetap di kode aplikasi (`App\...`).
- Audit menemukan klaim dokumentasi yang mudah dibaca sebagai “pembuat aplikasi” di `SmileCore.md`, README, `packages/appskeleton`, `examples/README.md`, modul belajar 01, dan ringkasan blueprint; semuanya dikoreksi.
- Tidak ditemukan controller/model domain di package inti; namespace `App\` hanya ada di stub generator, skeleton, contoh, dan fixture E2E.
- Laporan bukti dan tindak lanjut: `docs/architecture/audits/2026-12-01-framework-scope.md`.

**Framework-first — contoh web ditunda**

- ADR-0016 (D23): urutan kerja dikunci — selesaikan framework, bekukan API/semver, baru bangun contoh web di atas SmileCore.
- `docs/learning/` dan `examples/` dibekukan untuk pengembangan baru; keduanya tetap dipakai sebagai dokumentasi dan fixture test.
- Tidak ada modul/tutorial aplikasi baru, contoh web baru, atau fitur domain baru di package inti sampai gate framework lulus.
- Gate: semua paket inti punya implementasi/test/dokumentasi (bukan metadata-only), API publik stabil, full PHPUnit/PHPStan/PHP-CS-Fixer lulus, alur CLI/generator teruji, dokumentasi API sinkron, tanpa placeholder.
- Navigasi situs selama freeze: navbar hanya Panduan, API, dan Arsitektur; Kurikulum dan Contoh tidak menjadi menu utama, tetapi `/learning/` dan `/examples/` tetap dapat diakses langsung.

**PHASE 12 — Release candidate (persiapan)**

- `smile db:backup [--output] [--mysqldump] [--force]`: backup logis memakai `mysqldump`
  (`--single-transaction --quick --skip-lock-tables`). Password dikirim lewat `MYSQL_PWD`,
  file ditulis `0600`, MySQL memakai `--set-gtid-purged=OFF`, MariaDB tanpa opsi itu.
  Exit `8` bila `mysqldump` tidak ditemukan, `7` bila file sudah ada tanpa `--force`, `4`
  bila dump gagal (file parsial dihapus).
- `tests/Integration/DbBackupCommandTest.php`: dump → drop tabel → restore memakai client
  `mysql` → verifikasi baris; ditambah path default, konflik `--force`, prasyarat binary,
  dan deteksi luar proyek.
- Keputusan deploy: `schedule:run` dan `route:cache` **tidak** diimplementasikan. Blueprint
  §7.1/§15.1/§15.2 tidak lagi menjanjikannya; cron menjalankan `queue:work --once`, dan
  deploy memakai OPcache + `config:cache`.

### Changed

- PHP baseline 8.4.1 ([ADR-0018](docs/architecture/adr/0018-php-baseline-8.4.md)
  menggantikan ADR-0017/ADR-0001): `composer.json` root, delapan package, dan skeleton
  memakai `>=8.4.1`; `Application::MINIMUM_PHP` = `8.4.1`; matriks CI `8.4` dan `8.5` ×
  MySQL 8.0/MariaDB 10.6; PHP 8.6 job eksperimental (`continue-on-error`). Default
  `make`/`./tools/php84` memakai XAMPP `php84` (8.4.23, binary statis x86_64 di
  `/Applications/XAMPP/xamppfiles/php84/bin/php`, karena XAMPP resmi 8.4 hanya arm64);
  XAMPP `php85` tetap didukung lewat target `*85`. Gate di PHP 8.4.23 lulus: PHPUnit
  `346 tests, 3799 assertions`, PHPStan `[OK]`, CS-Fixer `0/295`, E2E `3 passed`;
  PHP 8.5.13 tetap lulus dengan angka yang sama.

### Added

- `tests/Integration/ApiDocsCommandTest.php`: 4 test end-to-end untuk `api:docs` — tulis
  file, `--check` sinkron/stale/hilang, keluaran stdout, versi tidak dikenal, path
  traversal, luar proyek, serta alur `bake crud --api` → `api:docs --output` → route
  `/api/v1/students` muncul di OpenAPI → `--check` gagal saat route bertambah. Menutup
  gap audit ADR-0016 untuk command `api:docs` dan generator OpenAPI.
- `docs/api-php.md` §2g mengunci API publik yang deprecated (saat ini tidak ada);
  `PublicApiSignatureContractTest` membandingkan §2g dengan anotasi `@deprecated` di
  `packages/*/src`.

### Fixed

- `RateLimiter` gagal di-resolve pada aplikasi tanpa `CacheServiceProvider`: `has(Cache::class)` bernilai true karena kelasnya ada, lalu container mencoba autowire `Cache` dan gagal. Binding sekarang memakai `ArrayStore` sebagai fallback, sehingga route `throttle` tetap berjalan.
- Middleware `throttle` mengembalikan envelope 429 yang berbeda dari kontrak API: `{"error":{"status":429,"message":…}}` tanpa `request_id`. Sekarang memakai `ApiResponse::error()` sehingga `/api/*` menerima `{"error":{"code":"too_many_requests","message":…,"request_id":…}}` seperti yang didokumentasikan di `docs/api.md`, dengan header `Retry-After` dan `X-RateLimit-*` tetap ada.
- `auth:install` + `migrate` gagal pada proyek hasil `smile new`: migration auth membuat tabel `api_tokens` yang sudah dibuat migration skeleton, sehingga `migrate` berhenti dengan "Table 'api_tokens' already exists" dan migration tidak tercatat. Setiap tabel kini dibuat hanya bila belum ada, jadi migration idempoten dan bisa dijalankan ulang setelah run yang terputus; `down()` tidak lagi menghapus `api_tokens` milik migration API. Fixture E2E tidak lagi menghapus migration skeleton sebagai workaround, dan `AuthMigrationCollisionTest` mengunci skenario ini.
- Account enumeration lewat waktu respons: `Auth::attempt` kini memverifikasi password terhadap
  hash dummy berbiaya sama ketika email tidak dikenal, sehingga akun ada/tidak tidak bisa
  dibedakan dari latensi login (pesan error memang sudah identik).
- Pertumbuhan data tak terbatas: `LoginThrottle::record` memangkas baris `login_attempts` yang
  sudah keluar dari jendela throttle (1 dari 50 login), dan `SessionManager` menyapu file
  session kedaluwarsa pada driver `file` (1 dari 100 request) seperti GC session bawaan PHP.
- `docs/deployment.md` mencantumkan syarat `memory_limit` ≥ 128M untuk Argon2id, bagian
  OPcache beserta efek terukurnya, dan `docs/security.md` §9 memuat benchmark 8 Desember 2026.
- Housekeeping kini punya kadens eksplisit agar bisa diuji tanpa undian:
  `LoginThrottle::__construct(..., int $pruneEvery = 50)` (`0` mati, `1` selalu) dan
  `SessionManager::__construct(..., int $gcEvery = 100)` (`0` mati, `1` selalu). `prune()`
  menangkap `Throwable`, jadi kegagalan housekeeping (tabel hilang, replica read-only, lock
  timeout) tidak lagi bisa memutus login.
- Tes deterministik baru: `tests/Integration/Database/LoginThrottlePruneTest.php` (baris di
  luar jendela terhapus, baris segar bertahan, blokir 5 percobaan tetap berlaku, `pruneEvery=0`
  tidak menyentuh apa pun) dan `tests/Unit/Session/SessionManagerGcTest.php` (file session
  kedaluwarsa terhapus dengan `gcEvery=1`, file hidup bertahan baik tanpa maupun dengan cookie
  valid, `gcEvery=0` tidak menyapu, storage non-file tidak tersentuh).
- `Schema::createIndex(string $table, string|array $columns, ?string $name = null): bool`
  ditambahkan: satu-satunya jalur untuk menambah indeks pada tabel yang sudah ada, idempoten
  (mengembalikan `false` bila tabel/indeks sudah dalam keadaan yang diminta), dan menolak
  identifier yang tidak valid.
- `login_attempts` kini memakai indeks komposit `(email, ip, success, created_at)` untuk
  hitungan throttle dan indeks `(created_at)` untuk pemangkasan; indeks tunggal `email`
  dihapus karena sudah menjadi kolom paling kiri komposit. Pada 200.000 baris uji: hitung
  throttle 187 → 1,1 ms, baris tertua `Retry-After` 225 → 2,5 ms, pindai pemangkasan
  (ekor 6.680 baris) 113 → 16,7 ms. Instalasi lama mendapat satu migration
  `*_add_auth_indexes.php` saat `php smile auth:install` dijalankan ulang.
- PHP 8.4.23 XAMPP selesai di-rebuild tanpa HTTP/3 dan terpasang lewat
  `tools/php84-rebuild/install.sh` (backup di `backup/php-8.4.23-20261209-041516`,
  `php.ini` tidak disentuh). Verifikasi: `HTTP3 feature: tidak ada`, paksa
  `CURL_HTTP_VERSION_3` dan `CURL_HTTP_VERSION_2_0` sama-sama `err=0 http=200` tanpa abort,
  `otool -L` hanya dylib sistem. Composer ≤ 2.10.2 tidak lagi memicu SIGABRT, jadi syarat
  "Composer ≥ 2.11" tinggal anjuran fitur.
- Gate 8 Desember 2026 (setelah hardening login/session dan tes housekeeping): PHPUnit
  `354 tests, 3823 assertions`, 4 skipped, PHPStan `[OK] No errors`, PHP-CS-Fixer `0 dari 297
  file`, `docs:check` lulus.
- Introspeksi JSON MariaDB: `Introspector` membaca `longtext` + constraint `json_valid(...)`
  sebagai tipe `json`, sehingga `bake scaffold` menulis cast `'meta' => 'array'` (dijaga
  `testBakeScaffoldMapsJsonColumnToArrayCast`).
- Isolasi `SchemaMigrationTest`: `setUp`/`tearDown` menghapus tabel `migration_probe_*` dan
  baris repositori probe; batch diuji relatif (`previousBatch + 1`), bukan angka 1.
- Queue database: `DatabaseQueueDriver` memeriksa `select version()`; MariaDB < 10.6 atau
  MySQL < 8.0 mendapat `ConfigurationException` berisi versi minimum, bukan error SQL 1064
  `skip locked`. Test queue di-skip dengan alasan versi pada server lama. Baseline 10.6
  didokumentasikan di README karena XAMPP membawa MariaDB 10.4.28.
- Gate 5 Desember 2026: PHPUnit `341 tests, 3767 assertions`, 0 error/failure, 4 skipped
  (MariaDB 10.4.28); queue suite `6 tests, 27 assertions`, 1 skipped di MySQL 8.0.46;
  PHPStan `[OK] No errors`; PHP-CS-Fixer `0 dari 294 file`.
- PHP 8.5 (kanonis): seluruh gate dijalankan ulang memakai PHP 8.5.13 XAMPP — PHPUnit
  `341 tests, 3767 assertions, 4 skipped`, PHPStan `[OK] No errors`, PHP-CS-Fixer
  `0 dari 294 file`, E2E Playwright `3 passed`; tidak ada deprecation dari kode
  SmileCore (hanya INI `session.sid_*` bawaan XAMPP). Job `quality` CI memakai PHP 8.5
  dan matriks `php` mendapat entri PHP 8.6 eksperimental (`continue-on-error`).
- Toolchain lokal: binary statis PHP 8.4.23 XAMPP abort (SIGABRT,
  `ngtcp2_settings.c:96 ngtcp2_settingslen_version: Unreachable.`) saat
  `CURL_HTTP_VERSION_3` dipaksa. Composer 2.10.2 memaksa HTTP/3 pada semua URL https,
  sehingga `composer update`/`require`/`show -a`/`diagnose`/`why-not` untuk versi tak
  terpasang gagal; Composer lokal dinaikkan ke 2.11.3 (checksum resmi diverifikasi),
  yang memakai HTTP/2. Dicatat di `docs/testing.md` §1 dan §9 agar tidak ditemukan
  ulang. Perbaikan akar masalahnya disiapkan di `tools/php84-rebuild/`: kit rebuild
  binary statis 8.4.23 tanpa `nghttp3`/`ngtcp2` (`build-php84.sh` → `verify.sh` →
  `install.sh`, backup otomatis, `php.ini` tidak disentuh) sehingga HTTP/3 tidak
  lagi tersedia dan permintaan h3 tidak bisa abort.

### Belum tersedia

Sengaja tidak didaftarkan di CLI dan tidak didokumentasikan sebagai fitur:

- Query ORM lanjutan: join, `belongsToMany`, soft delete, observer/event model (di luar lingkup v1 PHASE 3)
- Scheduler/worker daemon (queue `queue:work` sudah tersedia; cron dijalankan server)
- Storage/security lanjutan: rotasi audit log otomatis
- Aurora UI lanjutan: chart interaktif, date picker/rich text/repeater, verifikasi Playwright lintas browser
- `smile test`, `upgrade:check` (PHASE 2 sisa/12)
- `smile key:generate` (APP_KEY saat ini dibuat oleh `smile new`)
- Queue Redis (cache Redis tersedia; queue memakai driver `sync` atau `database`)
- Edit profil di panel admin UI generator (halaman profil hanya menampilkan data sesi)
