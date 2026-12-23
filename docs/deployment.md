# Deployment

Panduan men-deploy aplikasi SmileCore ke **shared hosting**.
Produksi tidak membutuhkan Node: aset dibangun di mesin developer/CI dan hasilnya ikut
diunggah.

## 1. Yang harus disiapkan

| Kebutuhan | Keterangan |
|---|---|
| PHP | ≥ 8.4.1 (ADR-0018; CI menguji 8.4 dan 8.5, PHP 8.6 eksperimental) |
| Ekstensi wajib | `pdo`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `fileinfo`, `session`, `hash`, `filter`, `ctype`, `tokenizer` |
| Ekstensi opsional | `intl`, `zip`, `curl`, `pcntl` (fitur terkait nonaktif tanpa ini); `gd` wajib untuk upload gambar karena re-encode gambar aktif secara default di skeleton |
| Database | MySQL 8.0+ / MariaDB 10.6+, satu database + user khusus aplikasi |
| Composer | Hanya untuk build/deploy; tidak harus ada di server bila `vendor/` diunggah |
| Node | Tidak diperlukan di server |
| HTTPS | Sertifikat valid; cookie `Secure` otomatis aktif pada request HTTPS, termasuk HTTPS yang diteruskan proxy lewat `TRUSTED_PROXIES` |
| `memory_limit` | ≥ 128M: hash password memakai Argon2id dengan 64 MiB per verifikasi (default PHP), jadi `64M` gagal saat login |

Cek kesiapan server dari akar proyek:

```bash
php smile doctor          # FAIL harus diperbaiki, WARN diperiksa
php smile version --json  # versi PHP, environment, dan peringatan boot
```

### 1.1 OPcache

Aktifkan OPcache di produksi; tanpa itu setiap request mengompilasi ulang seluruh framework.

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
; Produksi: lewati pemeriksaan timestamp, lalu deploy ulang setiap kode berubah.
opcache.validate_timestamps=0
opcache.jit=off
```

Efek terukur di mesin pengembangan (PHP 8.5.13, `smile benchmark --iterations=100`):
`config-load` turun dari 0,64 ms menjadi 0,15 ms per iterasi (sekitar 4×) dan puncak memori
8,00 MB menjadi 4,00 MB. Angka `bootstrap` pada proses sekali-jalan justru terlihat lebih
lambat karena kompilasi pertama ikut dihitung; di PHP-FPM biaya itu dibayar sekali per
worker, bukan per request.

## 2. Build sebelum upload

Jalankan di mesin developer/CI, bukan di server:

```bash
composer install --no-dev --optimize-autoloader
php smile config:cache          # opsional; lihat §4
```

- Aset frontend (Aurora/admin/landing) dibangun di sini lalu diunggah ke
  `public/assets`, `public/storage`, atau hasil `landing:build`/`landing:publish`.
- Jangan mengunggah `node_modules/`, `tests/`, `docs/node_modules/`, atau file `.env`
  pengembangan.
- Bila server tidak punya Composer, unggah `vendor/` hasil `composer install --no-dev -o`
  dari mesin dengan versi PHP yang sama atau lebih rendah.

## 3. Shared hosting (cPanel/DirectAdmin)

### 3.1 Upload dan document root

1. Unggah proyek ke luar `public_html`, misalnya `/home/USER/smilecore`.
2. Arahkan domain ke folder `public/`:
   - bila panel mengizinkan memilih document root, pilih `smilecore/public`;
   - bila tidak, buat symlink `public_html -> /home/USER/smilecore/public`, atau
     salin isi `public/` ke `public_html` dan sesuaikan path bootstrap (tidak disarankan).
3. Pastikan `.htaccess` ikut terunggah; isinya mengarahkan semua request non-file ke
   `index.php` dan menambahkan `X-Content-Type-Options: nosniff`.
4. Jangan menaruh `.env`, `storage/`, `bootstrap/`, `vendor/`, atau `database/` di dalam
   document root.

Konfigurasi Nginx bila hosting memakai Nginx:

```nginx
root /home/USER/smilecore/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~* \.(?:css|js|mjs|svg|png|jpe?g|gif|webp|ico|woff2?|ttf|map)$ {
    try_files $uri =404;
    add_header X-Content-Type-Options nosniff always;
}

location ~ \.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS $https if_not_empty;   # agar sesi memakai cookie Secure
    fastcgi_pass unix:/run/php/php8.5-fpm.sock; # sesuaikan versi/socket PHP-FPM
}

location ~ /\.(env|git) { deny all; }
```

Blok aset statis diperlukan karena berkas yang dilayani langsung Nginx tidak melewati
middleware aplikasi; tanpa blok itu respons CSS/JS tidak memuat `X-Content-Type-Options`.
Pada Apache, `.htaccess` proyek sudah menambahkan header tersebut.

Socket PHP-FPM berbeda antar distro/versi (mis. `php8.4-fpm.sock`); periksa
`php-fpm -t` atau konfigurasi pool sebelum memakai contoh di atas.

### 3.1.1 TLS berakhir di proxy atau Cloudflare

Bila Nginx, load balancer, atau Cloudflare yang memegang TLS, PHP melihat request HTTP.
Daftarkan alamat proxy itu agar cookie sesi tetap `Secure` dan HSTS tetap dikirim:

```dotenv
TRUSTED_PROXIES=10.0.0.1,172.16.0.0/12,2606:4700::/32
```

Nilai berupa IP atau CIDR, IPv4/IPv6, dipisah koma; kosong berarti header
`X-Forwarded-Proto` dan `X-Forwarded-For` diabaikan. Hanya masukkan alamat proxy Anda sendiri.
Daftar yang sama dipakai untuk skema HTTPS dan alamat visitor, jadi tidak ada config kedua.
Di belakang Cloudflare, rate limit dan kolom IP percobaan login memakai alamat visitor dari
`X-Forwarded-For`, bukan alamat proxy.

Jangan menyalin rentang IP Cloudflare dengan tangan; rentangnya berubah. Unduh daftar resmi
ke `config/cloudflare-proxies.txt` (digabung dengan `TRUSTED_PROXIES`):

```bash
php smile proxy:cloudflare --write
php smile config:clear   # bila config cache aktif
```

Command berhenti tanpa mengubah file bila unduhan gagal atau ada baris yang bukan CIDR
valid. Jalankan berkala lewat cron, mis. tiap hari pukul 04.00:

```cron
0 4 * * * cd /home/USER/smilecore && php smile proxy:cloudflare --write && php smile config:cache
```

Tanpa config cache, cukup `--write`; file dibaca saat request. Setelah mengubah `.env`,
jalankan `php smile config:clear` bila config cache aktif, lalu periksa respons:
`curl -I https://domain-anda/` harus memuat `Strict-Transport-Security`, dan cookie sesi
harus memuat `Secure`. Penjelasan lengkap ada di [Security §1.1](security.md).

### 3.2 File `.env`

Buat `.env` produksi di akar proyek (bukan di `public/`):

```dotenv
APP_NAME="Nama Aplikasi"
APP_ENV=production
APP_DEBUG=false
APP_KEY=GANTI_DENGAN_32_BYTE_HEX
APP_URL=https://contoh.test
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database

SESSION_DRIVER=file
SESSION_COOKIE=smile_session
QUEUE_CONNECTION=database
```

- `APP_KEY` minimal 32 karakter; 64 karakter hex adalah pilihan yang disarankan. Buat
dengan `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` lalu simpan; jangan commit.
- `APP_DEBUG=false` wajib di produksi agar trace tidak bocor.
- Set `expose_php = Off` di `php.ini` (atau pool PHP-FPM) agar `X-Powered-By` tidak
  membocorkan versi PHP; tetap pakai rilis patch PHP terbaru.
- Permission `.env`: `0600` bila memungkinkan.

### 3.3 Permission dan direktori

```bash
find storage bootstrap/cache -type d -exec chmod 775 {} \;
find storage bootstrap/cache -type f -exec chmod 664 {} \;
chmod 600 .env
```

Pastikan `storage/`, `storage/logs/`, `storage/framework/cache/`,
`storage/framework/sessions/`, `storage/app/` (tempat transport reset password bawaan),
dan `bootstrap/cache/` dapat ditulis user PHP. Bila upload dipakai, `public/storage/`
(root `storage.uploads` di `config/storage.php`) juga harus writable. Jangan memakai `777`;
file backup tetap `0600` (dibuat oleh `db:backup`).

### 3.4 Database dan cache

```bash
php smile migrate --force      # wajib --force karena APP_ENV=production
php smile migrate:status
php smile config:cache         # setelah .env/config final
php smile route:list           # smoke test boot
```

Setelah mengubah `.env` atau `config/`, jalankan `php smile config:clear` lalu
`php smile config:cache` kembali. `config:cache` menulis
`bootstrap/cache/config.php` dengan permission `0640`.

### 3.5 Cron

Queue dan task terjadwal dijalankan lewat cron; tidak ada worker daemon. Daftarkan task di
`config/schedule.php`, lalu jalankan scheduler setiap menit:

```cron
* * * * * cd /home/USER/smilecore && php smile schedule:run >/dev/null 2>&1
```

Contoh isi `config/schedule.php`:

```php
'tasks' => [
    ['name' => 'queue', 'cron' => '* * * * *', 'command' => 'queue:work --max-jobs=100'],
    ['name' => 'log', 'cron' => '15 3 * * *', 'command' => 'log:rotate --days=14 --keep=7'],
    ['name' => 'backup', 'cron' => '30 3 * * *', 'command' => 'db:backup --keep=14'],
],
```

Atau jalankan `queue:work` langsung lewat cron:

```cron
* * * * * cd /home/USER/smilecore && php smile queue:work --max-jobs=100 >> storage/logs/queue.log 2>&1
```

`queue:work` berhenti saat antrean kosong atau batas `--max-jobs` tercapai; tidak ada opsi
`--stop-when-empty`. `--once` hanya memproses satu job per run, jadi pakai `--max-jobs`
untuk cron. Jangan menjalankan worker daemon di shared hosting. `schedule:run` keluar `1`
bila ada task gagal sehingga cron dapat menandai masalah.

Rotasi log lewat cron harian (semua `storage/logs/*.log`, arsip maksimal 7):

```cron
15 3 * * * cd /home/USER/smilecore && php smile log:rotate --days=14 --max-bytes=10485760 --keep=7 >/dev/null 2>&1
```

Backup database harian dengan retensi otomatis (simpan 14 file terbaru):

```cron
30 3 * * * cd /home/USER/smilecore && php smile db:backup --keep=14 >/dev/null 2>&1
```

### 3.6 Uji setelah deploy

Setelah upload dan `.env` siap, jalankan prosedur verifikasi 20 menit dari Terminal cPanel:
[Uji shared hosting (cPanel)](shared-hosting-test.md). Prosedur itu memeriksa `doctor`,
`migrate`, request log opt-in, dan HTTPS, lalu mencatat hasilnya. Untuk VPS dengan Nginx
+ PHP-FPM, pakai [Uji VPS (Nginx + PHP-FPM)](vps-test.md).

### 3.7 Backup

```bash
php smile db:backup                                  # storage/backups/<database>-<waktu>.sql
php smile db:backup --output=storage/backups/harian.sql --force
```

File backup `0600`; direktori default `0700`. Unduh backup ke penyimpanan terpisah.
Dump memakai `mysqldump` tanpa `--databases`, jadi file **tidak** membuat database.
Buat database tujuan lebih dulu, lalu restore (password ditanyakan oleh client):

```bash
mysql --host=127.0.0.1 --user=USER -e 'CREATE DATABASE IF NOT EXISTS DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
mysql --host=127.0.0.1 --user=USER -p --default-character-set=utf8mb4 DATABASE < storage/backups/harian.sql
```

Alternatif non-interaktif: set `MYSQL_PWD` di environment, seperti yang dipakai
`db:backup`. Uji restore secara berkala di database staging; backup yang belum pernah
direstore belum terbukti.

## 4. Setelah deploy (checklist)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` terisi, `.env` `0600`.
- [ ] Document root hanya `public/`; `.env`/`storage`/`vendor` tidak dapat diakses URL.
- [ ] `php smile doctor` tanpa FAIL; `migrate --force` sukses.
- [ ] `config:cache` dijalankan setelah konfigurasi final.
- [ ] Cron `schedule:run` atau `queue:work --max-jobs=100` aktif.
- [ ] HTTPS aktif; cookie sesi `Secure`; HSTS sesuai kebijakan.
- [ ] Backup harian berjalan dan satu restore sudah diuji.
- [ ] Log dan audit log berotasi; permission file sensitif `0600`.
- [ ] Reset password memakai mailer produksi, bukan transport file bawaan.
- [ ] Smoke test: login, CRUD utama, endpoint API, dan halaman publik.

## 5. Troubleshooting

| Gejala | Periksa |
|---|---|
| 500 tanpa detail | `storage/logs/app.log`; `APP_DEBUG` harus tetap `false` di produksi |
| `vendor/autoload.php belum ada` | `composer install` belum dijalankan atau `vendor/` tidak terunggah |
| Config tidak berubah | Cache basi: `php smile config:clear` lalu `config:cache` |
| 404 semua halaman | Document root bukan `public/`, `.htaccess` hilang, atau `try_files` Nginx salah |
| Session hilang | `storage/` tidak writable atau cookie `Secure` dipakai tanpa HTTPS |
| Upload gagal | Direktori upload aplikasi tidak writable atau batas `upload_max_filesize` |
| Queue tidak jalan | Cron tidak aktif, `QUEUE_CONNECTION=database` belum dimigrasi, atau log queue |
| Migration ditolak | Jalankan `php smile migrate --force` untuk `APP_ENV` selain `local` |

## 6. Batasan yang diketahui

- Tidak ada deployment zero-downtime bawaan; unggah rilis lalu jalankan migration.
- Setelah deploy, jalankan `php smile config:cache` dan `php smile route:cache` (atau
  `route:clear`) untuk cache produksi. Route dengan action Closure atau middleware objek
  ditolak oleh `route:cache`; gunakan controller string. Scheduler memakai `schedule:run`
  lewat cron setiap menit.
- Rotasi log memakai `php smile log:rotate` dan retensi backup memakai
  `php smile db:backup --keep=N`, keduanya dijalankan lewat cron (§3.5).
- Shared hosting sudah diuji pada 12 Desember 2026 di `https://smilecore.caklogik.my.id`
  (PHP 8.4.28 LiteSpeed, MariaDB 12.3.4): `doctor` 10 OK, `migrate --force`, HTTPS/HSTS,
  cookie `Secure`, dan request log lulus. Hasil ada di
  [Uji shared hosting](shared-hosting-test.md).
- `php smile storage:link` membuat symlink relatif `public/storage -> ../storage/app/public`
  untuk disk `public` (upload default tetap di disk `private`). Aset Aurora disalin oleh
  `Aurora::publish()`/generator. Disk S3-compatible dapat dipakai dengan mengisi
  `S3_BUCKET`, `S3_REGION`, `S3_ACCESS_KEY`, `S3_SECRET_KEY`, dan opsional `S3_ENDPOINT`,
  `S3_URL`; cache Redis memakai `CACHE_DRIVER=redis` dan `REDIS_HOST`/`REDIS_PORT`/
  `REDIS_PASSWORD`/`REDIS_DB`. Keduanya butuh layanan eksternal nyata.
