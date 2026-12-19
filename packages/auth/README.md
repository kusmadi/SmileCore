# smilecore/auth

Autentikasi sesi, login throttle, reset password, RBAC (role/permission), middleware
otorisasi, dan token API Bearer untuk SmileCore. Web first-party memakai session cookie,
bukan JWT (ADR-0006).

## Instalasi

```bash
composer require smilecore/auth
php smile auth:install                 # interaktif
php smile auth:install --preset=standard
php smile auth:install --no-interaction --features=login,reset,rbac
```

Installer menulis `config/auth.php`, migration, route, `app/Models/User.php`, dan view;
tabel yang
sudah ada terdeteksi dan tidak ditimpa. Daftarkan `SmileCore\Auth\AuthServiceProvider`
setelah provider database dan HTTP:

```php
$app->register(new AuthServiceProvider($app));
```

## Model keamanan

- Session menyimpan hanya id user dan hash password saat login. Setiap request
  membandingkan hash itu, sehingga reset/ganti password otomatis membatalkan semua sesi
  tanpa perlu driver session database.
- Session ID diregenerasi saat login dan saat `rehashPassword()`.
- CSRF memakai token per-session dan `hash_equals()`; berlaku untuk semua non-GET kecuali
  path di `security.csrf_except` dan request `Authorization: Bearer`.
- Login throttle: 5 kegagalan per (email+IP) dalam 15 menit, lalu 429 dengan pesan generik.
  `POST /register` dibatasi `throttle:5,15` (lima permintaan per 15 menit per IP).
- Token API opaque disimpan sebagai SHA-256, dikirim via `Authorization: Bearer`, dan
  dibatasi `abilities`.
- Verifikasi email memakai token bertanda tangan HMAC (`APP_KEY`) berisi id user, masa
  berlaku, dan hash email; tidak ada token yang disimpan di database. Login ditolak
  sampai `email_verified_at` terisi, dan kirim ulang selalu memberi jawaban sama.
- “Ingat saya” memakai cookie `selector:validator`; database hanya menyimpan hash
  validator dan hash password saat issue. Ganti password atau reset membatalkan semua
  token, dan logout menghapus token perangkat itu. Untuk akun dengan 2FA, cookie itu hanya
  memulai tantangan kode.
- 2FA memakai TOTP (RFC 6238). Secret disimpan terenkripsi AES-256-GCM dengan kunci turunan
  `APP_KEY`; kode yang sudah dipakai tidak bisa diulang; kode pemulihan disimpan sebagai
  SHA-256 dan sekali pakai. Password benar hanya menyimpan tantangan di sesi sampai kode
  diverifikasi. Kode 2FA yang gagal dibatasi 5 kali per pengguna+IP dalam 15 menit; hitungan
  disimpan di `login_attempts` (kunci `2fa:<user id>`) sehingga login ulang tidak meresetnya.
  Selama diblokir, jawabannya 429 dengan `Retry-After`; kode yang benar menghapus hitungan.
- Setiap login dicatat di `auth_sessions` (hash session id, IP, user agent). Mencabut baris
  itu lewat `/account/sessions` menolak sesi tersebut pada request berikutnya, tanpa
  mengganggu perangkat lain.
- Pengguna dengan role `is_system` wajib 2FA saat `two_factor.enabled` dan
  `two_factor.require_system_roles` true. Bila belum terdaftar, password benar hanya
  membuka `/two-factor/enroll` tanpa sesi login; 2FA mereka juga tidak bisa dimatikan dari
  halaman pengaturan.

## Tabel

`users`, `password_reset_tokens`, `api_tokens`, `login_attempts`, `remember_tokens`,
`two_factor_authentications`, `auth_sessions`, `roles`, `permissions`, `role_permission`,
`user_role`.
Nama tabel dan kolom adalah API publik;
perubahannya butuh migration dan kenaikan versi mayor.

## Config (`config/auth.php`)

| Key | Arti |
|---|---|
| `model` | Kelas user aplikasi (harus memperluas `SmileCore\Auth\User`) |
| `registration` | Aktifkan route/form registrasi |
| `login.max_attempts`, `login.decay_minutes` | Throttle login per (email+IP) |
| `login.account_max_attempts` | Throttle login per akun dari semua IP |
| `password.min_length` | Panjang minimum password |
| `reset.expires_minutes` | Masa berlaku token reset |
| `redirects.login`, `redirects.home` | Tujuan redirect middleware |
| `tokens.table`, `tokens.touch_interval`, `tokens.rate_limit`, `tokens.rate_limit_window` | Token API |
| `remember.enabled`, `remember.lifetime_days`, `remember.cookie` | “Ingat saya” (cookie + token di `remember_tokens`) |
| `verification.enabled`, `verification.expires_minutes` | Verifikasi email sebelum login (token HMAC, tautan kirim ulang) |
| `two_factor.enabled`, `two_factor.issuer`, `two_factor.window`, `two_factor.recovery_codes`, `two_factor.pending_minutes`, `two_factor.require_system_roles` | Verifikasi dua langkah TOTP, kode pemulihan, batas waktu tantangan, dan kewajiban untuk role `is_system` |
| `sessions.retention_days` | Umur baris `auth_sessions` sebelum dibersihkan (default `30`) |

## Middleware

| Shorthand | Kelas | Fungsi |
|---|---|---|
| `auth` | `Middleware\Authenticate` | Wajib login; redirect ke `redirects.login` |
| `guest` | `Middleware\Guest` | Hanya untuk tamu |
| `can:<permission>` | `Middleware\Can` | Cek `Gate` untuk permission |
| `auth.api` | `Middleware\ApiAuthenticate` | Bearer token + abilities |
| `throttle.api` | `Middleware\ThrottleApiToken` | Rate limit per token (setelah `auth.api`) |
| `verified` | `Middleware\Verified` | Wajib login + email terverifikasi (403 bila belum) |

Contoh route:

```php
$router->get('/siswa', [StudentController::class, 'index'])
    ->middleware('auth', 'can:students.view');
```

UI permission-aware hanya menyembunyikan menu; backend tetap memeriksa setiap request.

## API PHP

- `Auth` — `user()`, `check()`, `guest()`, `attempt()`, `login()`, `logout()`, `rehashPassword()`.
- `Gate` — `define()`, `allows()`, `denies()`; role `is_system` adalah super-admin.
- `Rbac` — `roles()`, `hasRole()`, `isSystem()`, `permissions()`, `hasPermission()`.
- `PasswordBroker`, `PasswordHasher`, `PasswordPolicy`, `LoginThrottle`, `ApiTokenStore`.
- `TwoFactor` — pendaftaran TOTP, verifikasi kode, kode pemulihan, dan tantangan login.

Daftar lengkap ada di [`docs/api-php.md`](../../docs/api-php.md).

## Test

```bash
SMILE_TEST_DB_PASSWORD=root vendor/bin/phpunit tests/Integration/AuthSecurityTest.php tests/Integration/AuthInstallTest.php tests/Integration/ApiAuthKernelTest.php
```

## Dokumentasi

- Model keamanan dan tabel: [`docs/architecture/blueprint.md`](../../docs/architecture/blueprint.md) §9.
- REST API dan Bearer token: [`docs/api.md`](../../docs/api.md).
