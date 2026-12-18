# {{APP_NAME}}

Skeleton aplikasi minimal untuk `smile new`. Ini template aplikasi contoh/uji, bukan produk
aplikasi SmileCore; fitur bisnis ditambahkan developer di kode aplikasi.

> **Status: tidak ada fitur aplikasi baru di sini sampai gate framework lulus
> (ADR-0016/D23).** Template ini dipertahankan untuk test dan dokumentasi; contoh web baru
> disiapkan setelah framework selesai.

## Menjalankan

```bash
composer install      # bila belum dijalankan
# atur DB_* di .env, lalu buat database-nya
php smile migrate      # membuat tabel guestbook_entries
php smile db:seed      # dua entri contoh
php smile doctor       # periksa PHP, ekstensi, APP_KEY, direktori writable, database
php smile route:list   # daftar route + middleware
php smile serve        # http://127.0.0.1:8000
php smile api:docs --output=public/openapi.json   # OpenAPI dari route /api/v1
php smile queue:work   # proses antrean (cron-friendly)
```

## Yang sudah ada

- Router dengan grup, prefix, nama, middleware, dan constraint parameter.
- Middleware pipeline PSR-15: request id, header keamanan + CSP nonce, batas ukuran body, CORS
  tertutup, session cookie (HttpOnly, SameSite=Lax), CSRF untuk semua non-GET.
- Rate limit per route (`throttle:60,1`), upload aman (`SmileCore\Storage\Upload`), audit log,
  dan cache file (`php smile cache:clear`). Panduan: `docs/security.md` di repo SmileCore.
- View engine PHP native: layout, section, komponen, escape via `$this->e()`.
- Contoh CRUD **Buku Tamu**: daftar, tambah, hapus lewat form HTML biasa, tersimpan di MySQL/MariaDB lewat model `App\Models\GuestbookEntry`.
- REST API berversi di `/api/v1` (`config/api.php`, `routes/api.php`) dengan envelope JSON,
paginasi/filter/sort/pencarian (`ListQuery`), OpenAPI (`php smile api:docs`), dan token
Bearer untuk frontend terpisah (`php smile api:token`, middleware `auth.api`).
- Event (`config/event.php`), queue (`config/queue.php`: `sync`/`database`, `php smile queue:work`,
`queue:failed`, `queue:retry`, `make:job`), dan notifikasi (`config/notification.php`:
mail log/`mail()`, database, webhook bertanda tangan).
- Migration, seeder, dan factory contoh di `database/`.

## Fitur lain lewat CLI

Bake, `auth:install`, Aurora UI, panel admin (`make:admin`), Landing Studio, dan queue
tersedia lewat CLI. Auth belum dipasang di skeleton ini; jalankan `php smile auth:install`.
Provider auth menyediakan login, registrasi opsional, reset password, verifikasi email,
2FA TOTP, OAuth (Google/GitHub), dan RBAC. Cache Redis dan disk S3-compatible juga tersedia.
Yang belum ada: driver queue Redis, scheduler daemon, server preview tema, serta FCM/WhatsApp
bawaan.

## Struktur

```text
app/Controllers/       controller tipis
app/Models/            model ORM (GuestbookEntry)
app/Services/          logika bisnis (Guestbook)
app/Providers/         service provider aplikasi
config/database.php    koneksi database
config/http.php        middleware global + daftar file route
config/session.php     cookie & driver session
config/security.php    CSRF, CSP/HSTS, CORS, batas body
config/cache.php       driver cache (file/array/database/redis)
config/storage.php     disk private/public + aturan upload
config/audit.php       driver audit (file/database) + redaksi
config/api.php         versi API, middleware, metadata OpenAPI
config/event.php       listener & subscriber event
config/queue.php       driver queue (sync/array/database)
config/notification.php channel mail/database/webhook
database/migrations/   perubahan skema (guestbook, jobs, failed_jobs, notifications)
database/seeders/      data awal
database/factories/    data uji
routes/web.php         pendaftaran route web
routes/api.php         route API relatif terhadap /api/<versi>
app/Jobs/              job antrean (make:job)
resources/views/       layout, halaman, komponen
public/index.php       front controller
storage/               log dan file sementara
smile                  shim CLI
```
