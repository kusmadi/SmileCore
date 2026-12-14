# Deployment

Panduan men-deploy aplikasi SmileCore ke **shared hosting** (target utama) dan **VPS**.
Produksi tidak membutuhkan Node: aset dibangun di mesin developer/CI dan hasilnya ikut
diunggah.

## 1. Yang harus disiapkan

| Kebutuhan | Keterangan |
|---|---|
| PHP | ≥ 8.4.1 (ADR-0018; CI menguji 8.4 dan 8.5, PHP 8.6 eksperimental) |
| Ekstensi wajib | `pdo`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `fileinfo`, `session`, `hash`, `filter`, `ctype`, `tokenizer` |
| Ekstensi opsional | `intl`, `gd`, `zip`, `curl`, `pcntl` (fitur terkait nonaktif tanpa ini) |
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
php smile config:cache          # opsional; lihat §5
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

location ~ \.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS $https if_not_empty;   # agar sesi memakai cookie Secure
    fastcgi_pass unix:/run/php/php8.5-fpm.sock; # sesuaikan versi/socket PHP-FPM
}

location ~ /\.(env|git) { deny all; }
```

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
0 4 * * * cd /var/www/aplikasi && php smile proxy:cloudflare --write && php smile config:cache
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

Hanya queue yang dijalankan lewat cron; tidak ada scheduler `schedule:run`:

```cron
* * * * * cd /home/USER/smilecore && php smile queue:work --max-jobs=100 >> storage/logs/queue.log 2>&1
```

`queue:work` berhenti saat antrean kosong atau batas `--max-jobs` tercapai; tidak ada opsi
`--stop-when-empty`. `--once` hanya memproses satu job per run, jadi pakai `--max-jobs`
untuk cron. Jangan menjalankan worker daemon di shared hosting.

### 3.6 Uji setelah deploy

Setelah upload dan `.env` siap, jalankan prosedur verifikasi 20 menit dari Terminal cPanel:
[Uji shared hosting (cPanel)](shared-hosting-test.md). Prosedur itu memeriksa `doctor`,
`migrate`, request log opt-in, dan HTTPS, lalu mencatat hasilnya.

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

## 4. VPS (Nginx + PHP-FPM)

1. Pasang PHP-FPM (8.5), MySQL/MariaDB, Nginx, dan Composer.
2. Letakkan proyek di `/var/www/smilecore`; document root `/var/www/smilecore/public`.
3. Jalankan `composer install --no-dev -o`, `php smile migrate --force`,
   `php smile config:cache`, lalu `php smile doctor`.
4. Permission: pemilik `www-data` (atau user PHP-FPM) untuk `storage/` dan
   `bootstrap/cache/`; kode read-only untuk user web.
5. Aktifkan OPcache di PHP-FPM. OPcache + `config:cache` adalah mekanisme cache produksi;
   tidak ada `route:cache`.
6. Worker queue lewat systemd (bukan cron) bila memakai `queue:work` terus-menerus:

   ```ini
   # /etc/systemd/system/smilecore-queue.service
   [Unit]
   Description=SmileCore queue worker
   After=network.target mysql.service

   [Service]
   User=www-data
   WorkingDirectory=/var/www/smilecore
   ExecStart=/usr/bin/php /var/www/smilecore/smile queue:work --max-jobs=1000
   Restart=always
   RestartSec=5

   [Install]
   WantedBy=multi-user.target
   ```

   ```bash
   systemctl daemon-reload
   systemctl enable --now smilecore-queue
   ```

   Untuk model cron, pakai perintah yang sama seperti shared hosting.
7. TLS dengan Certbot/Let's Encrypt; HSTS hanya dikirim pada request HTTPS dan diatur di
   `config/security.php` (`security.hsts`).
8. Logrotate untuk `storage/logs/*.log`; rotasi juga berlaku untuk audit log dan backup.

## 5. Setelah deploy (checklist)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` terisi, `.env` `0600`.
- [ ] Document root hanya `public/`; `.env`/`storage`/`vendor` tidak dapat diakses URL.
- [ ] `php smile doctor` tanpa FAIL; `migrate --force` sukses.
- [ ] `config:cache` dijalankan setelah konfigurasi final.
- [ ] Cron `queue:work --max-jobs=100` atau systemd worker aktif.
- [ ] HTTPS aktif; cookie sesi `Secure`; HSTS sesuai kebijakan.
- [ ] Backup harian berjalan dan satu restore sudah diuji.
- [ ] Log dan audit log berotasi; permission file sensitif `0600`.
- [ ] Reset password memakai mailer produksi, bukan transport file bawaan.
- [ ] Smoke test: login, CRUD utama, endpoint API, dan halaman publik.

## 6. Troubleshooting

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

## 7. Batasan yang diketahui

- Tidak ada deployment zero-downtime bawaan; unggah rilis lalu jalankan migration.
- Tidak ada `schedule:run` atau `route:cache`; gunakan cron + `queue:work` dan
  OPcache + `config:cache`.
- Shared hosting sudah diuji pada 12 Desember 2026 di `https://smilecore.caklogik.my.id`
  (PHP 8.4.28 LiteSpeed, MariaDB 12.3.4): `doctor` 10 OK, `migrate --force`, HTTPS/HSTS,
  cookie `Secure`, dan request log lulus. Hasil ada di
  [Uji shared hosting](shared-hosting-test.md). VPS nyata (Nginx + PHP-FPM) belum diuji.
- `storage:link` belum tersedia; aset Aurora disalin oleh `Aurora::publish()`/generator,
  dan upload ditulis langsung ke `public/storage` sesuai `config/storage.php`.
