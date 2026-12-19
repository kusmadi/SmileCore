# Auth & RBAC

`smilecore/auth` menyediakan autentikasi sesi, login throttle, reset password, RBAC
(role/permission), middleware otorisasi, dan token API Bearer. Aplikasi web first-party
memakai session cookie, bukan JWT; token Bearer hanya untuk konsumen API.

## Instalasi

```bash
composer require smilecore/auth

php smile auth:install                       # interaktif
php smile auth:install --preset=standard
php smile auth:install --no-interaction --features=login,reset,rbac
php smile auth:install --ui                   # + UI Svelte 5 di resources/js/auth/
```

Installer menulis `config/auth.php`, migration, route, `app/Models/User.php`, dan view.
Tabel dan file yang sudah ada terdeteksi dan tidak ditimpa, jadi installer aman
dijalankan ulang.
Daftarkan provider setelah provider database dan HTTP:

```php
use SmileCore\Auth\AuthServiceProvider;

$app->register(new AuthServiceProvider($app));
```

Installer menambahkan provider itu ke `bootstrap/app.php` dan route auth ke
`config/http.php`; penambahan manual hanya diperlukan bila provider dipasang sendiri.

## Config (`config/auth.php`)

| Key | Arti | Default |
|---|---|---|
| `model` | Kelas user aplikasi (harus memperluas `SmileCore\Auth\User`) | `App\Models\User` (fallback `SmileCore\Auth\User`) |
| `registration` | Aktifkan route/form registrasi | `false` |
| `login.max_attempts` | Batas kegagalan login per (email+IP) | `5` |
| `login.decay_minutes` | Jendela hitung kegagalan | `15` |
| `login.account_max_attempts` | Batas kegagalan per akun dari semua IP; `0` mematikan | `20` |
| `password.min_length` | Panjang minimum password | `10` |
| `reset.expires_minutes` | Masa berlaku token reset | `60` |
| `verification.enabled` | Wajibkan email terverifikasi sebelum login | `false` |
| `verification.expires_minutes` | Masa berlaku tautan verifikasi | `60` |
| `remember.enabled` | Tampilkan “Ingat saya” dan aktifkan pemulihan sesi | `true` |
| `remember.lifetime_days` | Masa berlaku cookie dan token remember | `30` |
| `remember.cookie` | Nama cookie remember | `'smile_remember'` |
| `two_factor.enabled` | Aktifkan verifikasi dua langkah (TOTP) | `false` |
| `two_factor.issuer` | Nama penerbit di aplikasi autentikator | `'SmileCore'` |
| `two_factor.window` | Toleransi jam dalam langkah 30 detik | `1` |
| `two_factor.recovery_codes` | Jumlah kode pemulihan per akun | `10` |
| `two_factor.pending_minutes` | Batas waktu menyelesaikan tantangan setelah password | `5` |
| `two_factor.require_system_roles` | Wajibkan 2FA untuk pengguna role `is_system` | `true` |
| `login_history.retention_days` | Retensi riwayat percobaan login | `90` |
| `sessions.retention_days` | Retensi daftar perangkat | `30` |
| `redirects.login` | Tujuan redirect middleware `auth` | `'/login'` |
| `redirects.home` | Tujuan redirect middleware `guest` | `'/'` |
| `tokens.table` | Nama tabel token API | `'api_tokens'` |
| `tokens.touch_interval` | Interval pembaruan `last_used_at` (detik) | `60` |
| `tokens.rate_limit` | Batas request per token | `120` |
| `tokens.rate_limit_window` | Jendela rate limit (menit) | `1` |
| `oauth.enabled` | Aktifkan login OAuth/social | `false` |
| `oauth.providers` | Kredensial per penyedia (`google`, `github`: `client_id`, `client_secret`, `redirect_uri`) | `array` (env `GOOGLE_*`, `GITHUB_*`) |

Daftar key ini juga dibekukan di [API PHP publik](api-php.md) §2c.

## Tabel database

`users`, `password_reset_tokens`, `api_tokens`, `login_attempts`, `login_histories`,
`remember_tokens`, `two_factor_authentications`, `auth_sessions`, `social_accounts`,
`roles`, `permissions`, `role_permission`, `user_role`.

Nama tabel dan kolom adalah API publik: perubahannya butuh migration baru dan kenaikan
versi mayor. Migration yang sudah dirilis tidak boleh diedit.

## Model keamanan

- Session hanya menyimpan id user dan hash password saat login. Setiap request
  membandingkan hash itu, sehingga reset/ganti password otomatis membatalkan semua sesi.
- Setiap login menulis satu baris `auth_sessions` berisi hash SHA-256 dari session id, IP,
  dan user agent. Request berikutnya ditolak bila barisnya sudah dihapus, sehingga satu
  perangkat bisa dikeluarkan tanpa mengganggu perangkat lain (lihat bagian Perangkat).
- Session ID diregenerasi saat login dan saat password di-hash ulang
  (`rehashPassword()`).
- CSRF memakai token per-session dan `hash_equals()`; berlaku untuk semua non-GET kecuali
  path di `security.csrf_except` dan request `Authorization: Bearer` (lihat
  [Security & Performance](security.md)).
- Login throttle: 5 kegagalan per (email+IP) dalam 15 menit, lalu `429` dengan pesan
  generik. Pemeriksaan throttle berjalan sebelum verifikasi password, sehingga timing
  tidak membocorkan apakah akun ada. Route `POST /login` juga dibatasi `throttle:20,1`
  per IP untuk menahan email acak yang terus diganti. Password lebih dari 4096 karakter
  ditolak sebelum hashing.
- `POST /register` dibatasi `throttle:5,15` (lima permintaan per 15 menit per IP) agar
  satu sumber tidak dapat membanjiri pembuatan akun.
- Token API opaque disimpan sebagai SHA-256, dikirim lewat `Authorization: Bearer`, dan
  dibatasi `abilities`.
- Verifikasi email memakai token stateless: id user, waktu kedaluwarsa, dan hash email
ditandatangani HMAC-SHA256 dengan `APP_KEY`. Token tidak disimpan di database, dan
perubahan alamat email membatalkan tautan lama. Login ditolak (403) sampai
`email_verified_at` terisi.
- “Ingat saya” menyimpan cookie `selector:validator`; database hanya menyimpan hash
  validator, hash password saat issue, dan waktu kedaluwarsa. Ganti atau reset password
  otomatis membatalkan semua token, dan logout menghapus token perangkat itu.
  `RememberMeSession` harus berjalan setelah `StartSession` di `config/http.php`;
  `auth:install` menambahkannya otomatis. Untuk akun dengan 2FA, cookie itu hanya memulai
  tantangan kode; cookie saja tidak pernah membuat sesi terautentikasi.
- 2FA memakai TOTP (RFC 6238): secret 20 byte disimpan terenkripsi AES-256-GCM dengan kunci
turunan `APP_KEY`, jadi bocornya database tidak langsung memberi kode. Kode yang sudah
  diterima dicatat per langkah waktu dan tidak bisa dipakai ulang. Kode pemulihan disimpan
  sebagai SHA-256 dan dihapus saat dipakai. Login berlangsung dua fase: password benar hanya
  menyimpan id user di sesi (tanpa status login) sampai kode diverifikasi.
- Kegagalan kode 2FA dibatasi 5 kali per pengguna+IP dalam 15 menit. Hitungan disimpan di
  tabel `login_attempts` dengan kunci `email = '2fa:<user id>'`, jadi login ulang tidak
  mereset hitungan. Selama diblokir, jawabannya `429` dengan header `Retry-After` dan
  tantangan dihapus. Kode yang benar menghapus hitungan itu.

## Verifikasi email

Nonaktif secara default. Aktifkan setelah registrasi dipakai, dan isi `APP_KEY`:

```php
'verification' => [
    'enabled' => true,
    'expires_minutes' => 60,
],
```

Alur:

1. `POST /register` (dibatasi `throttle:5,15`) membuat user dengan `email_verified_at`
   kosong, lalu mengirim tautan `GET /email/verify/{token}` lewat `VerificationLinkSender`
   (default mengirim email lewat mailer notifikasi, lihat “Pengiriman email” di bawah).
2. Login dengan email yang belum diverifikasi dijawab 403 dan tidak membuat sesi.
3. Tautan yang valid mengisi `email_verified_at`, lalu redirect ke `/login?verified=1`.
4. `POST /email/verification-notification` mengirim ulang tautan. Jawabannya selalu sama,
   jadi endpoint tidak bisa dipakai menebak email terdaftar. Route ini dibatasi
   `throttle:5,60`.
5. Route yang butuh email terverifikasi memakai middleware `verified`.

User yang sudah ada sebelum fitur ini dinyalakan harus diberi `email_verified_at` agar
tidak terkunci.

## Verifikasi dua langkah (2FA)

Nonaktif secara default. Isi `APP_KEY` (minimal 32 karakter) sebelum menyalakannya:

```php
'two_factor' => [
    'enabled' => true,
    'issuer' => 'Nama Aplikasi',
],
```

Alur pendaftaran (butuh login):

1. `GET /two-factor` menampilkan status dan tombol aktifkan.
2. `POST /two-factor/enable` membuat secret baru dan menampilkan secret serta alamat
   `otpauth://` sebagai teks. Halaman bawaan tidak menggambar QR; pengguna menyalin
   secret ke aplikasi autentikator (mode “masukkan kunci secara manual”) atau menempelkan
   alamat `otpauth://` di aplikasi yang mendukungnya. Secret belum aktif. Bila ingin QR,
   aplikasi dapat menggambar sendiri dari alamat itu di view `auth.two-factor`.
3. `POST /two-factor/confirm` dengan kode 6 digit mengaktifkan 2FA dan menampilkan 10 kode
   pemulihan. Kode itu hanya tampil sekali; simpan di tempat aman.

Alur login:

1. Password dan verifikasi email diperiksa seperti biasa.
2. Bila 2FA aktif, tidak ada sesi yang dibuat. User id disimpan sebagai tantangan yang
   kedaluwarsa setelah `pending_minutes`, lalu pengguna diarahkan ke
   `GET /two-factor-challenge`.
3. `POST /two-factor-challenge` menerima `code` (6 digit) atau `recovery_code`. Lima
   jawaban salah menghapus tantangan, sehingga pengguna harus masuk dari awal. Route ini
   juga dibatasi `throttle:10,1`. Di luar sesi, kegagalan juga dihitung per pengguna+IP di
   tabel `login_attempts` (kunci `2fa:<user id>`, jendela 15 menit). Setelah 5 kegagalan,
   login ulang tidak membuka kesempatan baru: percobaan berikutnya dijawab `429` dengan
   header `Retry-After` dan tantangan dihapus sampai jendela berakhir. Kode yang benar
   menghapus hitungan kegagalan untuk pengguna+IP itu.
4. Kode yang sudah dipakai ditolak walau masih dalam jendela waktu yang sama.

Mematikan 2FA (`POST /two-factor/disable`) butuh password akun lagi. Membuat kode pemulihan
baru (`POST /two-factor/recovery-codes`) butuh kode TOTP yang berlaku. "Ingat saya" tetap
bekerja, tetapi pemulihan sesi dari cookie selalu melewati tantangan kode lebih dulu.

### Wajib 2FA untuk role sistem

Pengguna yang punya role dengan `is_system` = 1 wajib memakai 2FA selama
`two_factor.enabled` = true dan `two_factor.require_system_roles` = true (default). Password
yang benar tidak membuat sesi login bila 2FA belum terdaftar:

1. `POST /login` menyimpan keadaan pending tanpa sesi terautentikasi, membuat secret baru,
   lalu mengarahkan ke `GET /two-factor/enroll`.
2. `GET /two-factor/enroll` menampilkan secret dan alamat `otpauth://`.
3. `POST /two-factor/enroll` dengan kode 6 digit pertama mengaktifkan 2FA, membuat sesi
   login, dan menampilkan 10 kode pemulihan sekali tampil.

Belum ada route lain yang bisa diakses sebelum langkah 3 selesai; `GET /two-factor-challenge`
mengalihkan ke halaman pendaftaran selama keadaan pending adalah pendaftaran. Cookie
"Ingat saya" juga hanya memulai pendaftaran, tidak pernah membuat sesi. Pengguna role sistem
tidak dapat mematikan 2FA lewat `POST /two-factor/disable` (409); reset support lewat
`two-factor:reset` tetap boleh, dan login berikutnya mewajibkan pendaftaran lagi.

Bila `two_factor.enabled` = false atau `require_system_roles` = false, tidak ada kewajiban
baru dan login berjalan seperti sebelumnya. Pengguna role sistem yang sudah mendaftar tetap
melewati `GET`/`POST /two-factor-challenge`.

Instalasi lama perlu menambahkan dua route (`two-factor.enroll`, `two-factor.enroll.store`)
ke `routes/auth.php` dan view `resources/views/auth/two-factor-enroll.php`; `auth:install`
menulis view itu bila belum ada, tetapi tidak menimpa `routes/auth.php`. Contoh route ada di
`packages/auth/stubs/routes.php`.

Bila pengguna kehilangan perangkat dan kode pemulihan, support dapat mereset 2FA tanpa
menyentuh database:

```bash
php smile two-factor:reset budi@example.test
```

Command itu menghapus secret dan kode pemulihan milik satu pengguna, mencabut token
"Ingat saya" miliknya, dan tidak menyentuh pengguna lain. Setelah itu pengguna masuk dengan
password lalu mendaftarkan aplikasi autentikator lagi di `/two-factor`. Menjalankannya saat
2FA tidak aktif tetap sukses dan tidak mengubah apa pun.

Instalasi lama mendapat migration `*_add_auth_two_factor.php` dari `php smile auth:install`;
migration itu idempoten.

## Perangkat dan sesi

Setiap login menulis satu baris `auth_sessions`: hash SHA-256 dari session id, id user, IP,
user agent, dan waktu masuk. Session id asli tidak disimpan, jadi bocornya tabel tidak bisa
dipakai sebagai cookie. `Auth::user()` memeriksa baris itu pada setiap request; bila baris
hilang, sesi ditolak dan dihapus. Karena itu pencabutan berlaku pada request berikutnya,
tanpa menunggu sesi kedaluwarsa.

Biaya pemeriksaan itu satu `SELECT` memakai indeks unik `session_hash` per request yang
sudah login. Tamu tidak menambah query, dan tidak ada penulisan pada request biasa. Ini
harga untuk mencabut sesi seketika tanpa driver session di database. Pembersihan baris
lama berjalan kira-kira satu dari dua puluh login, bukan pada setiap request.

- `GET /account/sessions` menampilkan perangkat yang sedang masuk. Perangkat saat ini
ditandai dan tampil paling atas; hanya perangkat lain yang punya tombol keluar.
- `POST /account/sessions/revoke` dengan field `id` mengeluarkan satu perangkat. ID milik
  pengguna lain diabaikan. Mengirim ID perangkat saat ini sama dengan logout.
- `POST /account/sessions/revoke-others` mengeluarkan semua perangkat lain dan tetap
  mempertahankan sesi yang meminta.
- Logout menghapus baris perangkat itu. Ganti password memindahkan baris sesi aktif ke id
  baru, sehingga perangkat ini tetap masuk sementara sesi lain gugur karena hash password
  berubah.
- Baris yang lebih tua dari `auth.sessions.retention_days` (default `30`) dibersihkan
  berkala; sesi itu sendiri sudah kedaluwarsa jauh lebih dulu.

Instalasi lama mendapat migration `*_add_auth_sessions.php` dan view
`resources/views/auth/sessions.php` dari `php smile auth:install`. Route baru tidak ditimpa;
salin tiga baris dari `packages/auth/stubs/routes.php` ke `routes/auth.php` aplikasi.

## Profil, ubah password, dan riwayat login

Semua route berikut butuh sesi login (middleware `auth`) dan dilindungi CSRF:

- `GET /account/profile` / `POST /account/profile`: ubah `name` dan `email`. Email
dinormalisasi huruf kecil, harus valid dan unik (409 tidak dipakai; kesalahan ditampilkan
sebagai 422). Bila verifikasi email aktif dan email berubah, `email_verified_at` dikosongkan
dan tautan verifikasi baru dikirim ke alamat baru. Sesi saat ini tidak berakhir.
- `GET /account/password` / `POST /account/password`: field `current_password`, `password`,
`password_confirmation`. Password saat ini wajib benar; password baru mengikuti
`PasswordPolicy` (minimal 10 karakter, daftar password umum, tidak memuat email/nama).
Setelah berhasil: hash password diperbarui, session id diregenerasi, sesi perangkat lain
dicabut, dan semua token “Ingat saya” pengguna dihapus.
- `GET /account/login-history`: menampilkan maksimal 50 percobaan login terbaru milik akun
(berhasil/gagal, waktu UTC, IP, user agent). Riwayat ditulis oleh `Auth::attempt()` ke tabel
`login_histories`; baris lebih tua dari `auth.login_history.retention_days` (default 90)
dibersihkan berkala. Percobaan untuk email tak dikenal disimpan tanpa `user_id` sehingga
tidak tampil di akun mana pun.

Instalasi lama mendapat migration `*_add_auth_login_history.php` dan tiga view baru dari
`php smile auth:install`; route baru tidak ditimpa, salin blok route akun dari
`packages/auth/stubs/routes.php` ke `routes/auth.php` aplikasi.

## Pengiriman email

Tautan reset password dan verifikasi email memakai mailer notifikasi yang sama dengan
notifikasi lain (`config/notification.php`, channel `mail`). Tidak ada file tautan di
dalam proyek yang harus dijaga atau dibersihkan.

- `MAIL_TRANSPORT=log` (default) menulis email ke `storage/logs/mail.log`. Pakai ini untuk
devolopmen lokal; tidak ada email yang keluar.
- `MAIL_TRANSPORT=mail` memakai `mail()` PHP. Ini pilihan untuk shared hosting yang sudah
  punya MTA lokal. Isi `MAIL_FROM` dengan alamat domain Anda, misalnya
  `no-reply@sekolah.sch.id`.
- `MAIL_TRANSPORT=array` menyimpan pesan di memori; hanya untuk test.

Daftarkan `SmileCore\Notification\NotificationServiceProvider` (skeleton sudah
melakukannya). Bila provider itu tidak terdaftar, auth memakai `LogMailer` ke
`storage/logs/mail.log`, jadi login tidak gagal hanya karena email belum dikonfigurasi.
Untuk SMTP atau penyedia API, pasang adapter `Mailer` sendiri di aplikasi.

### Cek pengiriman nyata di shared hosting

Kirim satu email reset percobaan ke kotak masuk Anda:

```bash
php smile mail:test budi@example.test
```

Command ini memakai pengirim dan template reset password yang sama, lewat `mail()`.
Syaratnya `MAIL_TRANSPORT=mail` dan `MAIL_FROM` yang valid di `.env`; bila config cache
aktif, jalankan `php smile config:clear` dulu. Tanpa itu command berhenti dengan exit `8`
dan tidak mengirim apa pun. Tautan di email sengaja tidak valid dan tidak mengubah akun.

`mail() = true` hanya berarti server menerima pesan untuk dikirim, bukan bukti sudah masuk
kotak masuk. Bila email tidak datang, periksa folder spam lalu log MTA server
(mis. `/var/log/mail.log`). Exit `1` berarti `mail()` sendiri gagal; periksa `MAIL_FROM`
dan konfigurasi MTA.

Jalur sukses `mail:test` diuji otomatis tanpa server email
(`tests/Integration/MailTestCommandTest.php`). `sendmail_path` tidak bisa diubah dengan
`ini_set()`, jadi test menjalankan CLI asli di proses PHP anak dengan
`-d sendmail_path=<skrip palsu>`; skrip itu menulis pesan ke file, bukan mengirimnya.
Test membuktikan pesan disusun dan diserahkan ke perintah sendmail: penerima, pengirim,
subjek, dan tautan reset. Test tidak membuktikan MTA, DNS, SPF/DKIM, atau kotak masuk
bekerja, dan juga tidak menguji jalur gagal `mail()`. Pengiriman nyata tetap harus dicoba
sekali di server tujuan.

Kirim ulang email verifikasi dan reset password selalu memberi jawaban yang sama, baik
alamat terdaftar maupun tidak; hanya alamat yang ada yang benar-benar dikirimi email.
`POST /forgot-password` dibatasi `throttle:5,15` (lima permintaan per 15 menit per IP) agar
satu sumber tidak dapat membanjiri kotak masuk orang lain. `POST /reset-password` dibatasi
`throttle:10,15` agar percobaan token tidak dapat dilakukan tanpa batas. Keduanya memakai
kunci method + path + alamat IP.

## OAuth/social login

Login OAuth2 tersedia untuk penyedia `google` dan `github`. Nonaktif secara default; isi
`oauth.enabled => true` dan `client_id`/`client_secret` di `config/auth.php` (atau env
`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`).
Redirect URI yang didaftarkan di penyedia: `<app.url>/auth/oauth/<provider>/callback`.

Route: `GET /auth/oauth/{provider}/redirect` (`oauth.redirect`) dan
`GET /auth/oauth/{provider}/callback` (`oauth.callback`), keduanya `guest` + throttle.
`OAuthController` membuat dan memverifikasi `state` di sesi, menukar kode dengan token,
mengambil profil, lalu menautkan atau membuat akun di tabel `social_accounts`
(`user_id`, `provider`, `provider_uid`, `provider_user_id`, `email`, `name`).

Aturan keamanan: pembuatan akun baru hanya bila `registration` aktif; akun dengan 2FA
terkonfirmasi ditolak lewat OAuth (redirect `/login?oauth=two_factor`) dan harus login
dengan password + kode; akun nonaktif dan email belum terverifikasi juga ditolak bila
verifikasi aktif. Instalasi lama mendapat migration `*_add_oauth_social_accounts.php`
dan route OAuth saat `auth:install` dijalankan ulang.

## UI Svelte (`--ui`)

`auth:install --ui` menambahkan route `GET /auth` (`auth.ui`) dengan
`UiController` yang menyajikan `resources/views/auth/svelte.php`, lalu menulis proyek
Svelte 5 minimal di `resources/js/auth/` (`package.json`, `vite.config.ts`, `index.html`,
`src/main.ts`, `src/app.css`, `src/App.svelte`). Build membutuhkan Node:
`cd resources/js/auth && npm install && npm run build`; tanpa build, halaman menampilkan
instruksi build.

## Middleware

| Shorthand | Kelas | Fungsi |
|---|---|---|
| `auth` | `Middleware\Authenticate` | Wajib login; redirect ke `redirects.login` |
| `guest` | `Middleware\Guest` | Hanya untuk tamu |
| `can:<permission>` | `Middleware\Can` | Cek `Gate` untuk permission |
| `auth.api` | `Middleware\ApiAuthenticate` | Bearer token + abilities |
| `throttle.api` | `Middleware\ThrottleApiToken` | Rate limit per token (setelah `auth.api`) |
| — | `Middleware\RememberMeSession` | Pulihkan sesi dari cookie “Ingat saya” (global, setelah `StartSession`) |
| `verified` | `Middleware\Verified` | Wajib login dan email sudah diverifikasi; 403 bila belum |

```php
$router->get('/siswa', [StudentController::class, 'index'])
    ->middleware('auth', 'can:students.view');
```

UI permission-aware hanya menyembunyikan menu; backend tetap memeriksa setiap request.
Role bertanda `is_system` adalah super-admin yang otomatis memiliki semua permission;
`role:assign --revoke` menolak mencabut role sistem terakhir dari satu-satunya pengguna
aktif kecuali diberi `--force`.

## API PHP

- `Auth` — `user()`, `check()`, `guest()`, `attempt()`, `login()`, `logout()`,
  `rehashPassword()`.
- `Gate` — `define()`, `allows()`, `denies()`.
- `Rbac` — `roles()`, `hasRole()`, `isSystem()`, `permissions()`, `hasPermission()`.
- `PasswordBroker`, `PasswordHasher`, `PasswordPolicy`, `LoginThrottle`, `LoginHistory`, `ApiTokenStore`.
- `TwoFactor` — `isEnabledFor()`, `beginEnrollment()`, `confirmEnrollment()`, `verify()`,
  `verifyRecoveryCode()`, `regenerateRecoveryCodes()`, `disable()`, `beginPending()`,
  `pendingUser()`, `retryAfterFailedChallenge()`, `recordFailedChallenge()`,
  `clearFailedChallenges()`. Accessor secret terdekripsi (`secretFor()`, `provisioningUri()`)
  dan helper TOTP (`code()`, Base32) bertanda `@internal`: dipakai halaman bawaan dan test,
  bukan kontrak aplikasi. Jangan membaca secret di kode aplikasi.

Signature lengkap ada di [API PHP publik](api-php.md) §2b. Untuk REST API dan format
envelope, lihat [REST API & OpenAPI](api.md).

## Token API

```bash
php smile api:token budi@example.test --name="Mobile" --abilities=students.read
php smile api:token:list budi@example.test
php smile api:token:revoke budi@example.test 12
```

Token hanya ditampilkan sekali saat dibuat. Kirim sebagai
`Authorization: Bearer <token>`; ability yang tidak dimiliki menghasilkan `403`.

## Test dan referensi

```bash
SMILE_TEST_DB_PASSWORD=root vendor/bin/phpunit tests/Integration/AuthSecurityTest.php tests/Integration/AuthInstallTest.php tests/Integration/ApiAuthKernelTest.php
```

- [CLI](cli.md) — `auth:install` dan command role/permission.
- [Security & Performance](security.md) — CSRF, rate limit, header keamanan.
- [Blueprint](architecture/blueprint.md) — model keamanan dan tabel (§9).
