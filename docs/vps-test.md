# Uji VPS (Nginx + PHP-FPM)

Prosedur ini adalah bagian gate Fase 12 yang masih terbuka: membuktikan SmileCore
berjalan di VPS nyata dengan Nginx dan PHP-FPM. Langkah instalasi umum ada di
[Deployment](deployment.md); fokus di sini adalah **verifikasi** dan pencatatan bukti.

Contoh memakai Ubuntu/Debian dengan PHP 8.4-FPM dan domain `https://contoh.test`. Ganti
path, nama user, nama database, dan versi PHP sesuai server. Prosedur ini bukan pentest
dan bukan uji beban produksi.

## 1. Prasyarat

- VPS dengan akses SSH dan sudo, Nginx, PHP-FPM **≥ 8.4.1** (`php -v`), dan database
  MySQL 8.0+ atau MariaDB 10.6+.
- Ekstensi PHP wajib: `pdo_mysql`, `mbstring`, `fileinfo`, `intl`, `curl`, `dom`, `xml`,
  `tokenizer` (opsional: `gd`, `zip`).
- Proyek SmileCore `1.0.0-rc3` atau lebih baru, dengan `vendor/` dari
  `composer install --no-dev -o` (Node dan Composer tidak diperlukan saat runtime).
- Domain dan sertifikat TLS (mis. Let's Encrypt) atau proxy TLS yang jelas.

Periksa versi sebelum mulai:

```bash
php -v
php -m | tr '\n' ' '
nginx -v
php-fpm8.4 -t          # nama binary/socket sesuai distro
```

## 2. Siapkan proyek dan database

```bash
sudo mkdir -p /var/www/smilecore
sudo chown -R deploy:deploy /var/www/smilecore
# unggah/clone proyek ke /var/www/smilecore, lalu:
cd /var/www/smilecore
composer install --no-dev -o
```

Buat database dan user dengan hak minimum (bukan `root`):

```sql
CREATE DATABASE smilecore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'smilecore'@'127.0.0.1' IDENTIFIED BY 'ganti-password-kuat';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON smilecore.* TO 'smilecore'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Isi `.env` produksi (lihat [Deployment](deployment.md) §3.2): `APP_ENV=production`,
`APP_DEBUG=false`, `APP_URL=https://contoh.test`, `APP_KEY` 64 karakter hex,
`QUEUE_CONNECTION=database`, `SESSION_DRIVER=file`, dan kredensial database tadi. Beri
permission `0600` pada `.env`.

## 3. Nginx dan PHP-FPM

Contoh blok server (sesuaikan socket FPM dan `server_name`):

```nginx
server {
    listen 80;
    server_name contoh.test;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name contoh.test;
    root /var/www/smilecore/public;
    index index.php;

    client_max_body_size 10m;   # samakan dengan security.max_body_bytes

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
        fastcgi_param HTTPS $https if_not_empty;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(env|git|htaccess) { deny all; }
}
```

Pastikan document root hanya `public/`, bukan akar proyek. Bila TLS berakhir di proxy,
isi `TRUSTED_PROXIES` dengan alamat proxy (lihat [Deployment §3.1.1](deployment.md)).

Permission (jalankan sebagai user yang sama untuk PHP-FPM, mis. `www-data`):

```bash
sudo chown -R www-data:www-data /var/www/smilecore/storage /var/www/smilecore/bootstrap/cache
sudo find /var/www/smilecore/storage /var/www/smilecore/bootstrap/cache -type d -exec chmod 775 {} \;
sudo find /var/www/smilecore/storage /var/www/smilecore/bootstrap/cache -type f -exec chmod 664 {} \;
sudo chmod 600 /var/www/smilecore/.env
```

Aktifkan OPcache di pool FPM (`opcache.enable=1`, `memory_consumption` sesuai RAM) dan
set `expose_php = Off` di `php.ini` agar `X-Powered-By` tidak membocorkan versi PHP.
Restart Nginx dan PHP-FPM, lalu cek konfigurasi: `sudo nginx -t` dan `sudo systemctl reload nginx`
+ `sudo systemctl restart php8.4-fpm`.

## 4. Database, cache, dan cron

```bash
cd /var/www/smilecore
php smile doctor                  # harus 0 FAIL
php smile migrate --force
php smile migrate:status
php smile config:cache            # setelah .env/config final
php smile route:list > /dev/null && echo "boot OK"
```

Cron user deploy (tanpa worker daemon):

```cron
* * * * * cd /var/www/smilecore && php smile schedule:run >/dev/null 2>&1
15 3 * * * cd /var/www/smilecore && php smile log:rotate --days=14 --keep=7 >/dev/null 2>&1
30 3 * * * cd /var/www/smilecore && php smile db:backup --keep=14 >/dev/null 2>&1
```

Isi `config/schedule.php` dengan task `queue` (`queue:work --max-jobs=100`), `log`, dan
`backup` seperti contoh di [Deployment §3.5](deployment.md), atau jalankan `queue:work`
langsung lewat cron. Setelah mengubah `.env`, jalankan `config:clear` lalu `config:cache`.

## 5. Pemeriksaan yang harus lulus

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://contoh.test/
curl -sI https://contoh.test/ | grep -iE 'strict-transport-security|content-security-policy|x-request-id|x-powered-by'
curl -sI https://contoh.test/assets/aurora/aurora.css | grep -i '^x-content-type-options'
curl -sI https://contoh.test/students | grep -i '^set-cookie'
curl -s -o /dev/null -w '%{http_code}\n' https://contoh.test/.env
curl -s -o /dev/null -w '%{http_code}\n' https://contoh.test/tidak-ada
```

Yang harus terlihat:

- [ ] `doctor` melaporkan `0 FAIL`; `storage/` dan `bootstrap/cache/` writable.
- [ ] `migrate --force` menjalankan migration; `migrate:status` semua `ran`; ulang
      `migrate --force` menjawab "Tidak ada migration baru."
- [ ] `https://contoh.test/` → 200 dengan HSTS, CSP, dan `X-Request-ID`.
- [ ] Cookie sesi memuat `Secure`, `HttpOnly`, `SameSite=Lax`.
- [ ] Tidak ada header `X-Powered-By`; aset statis punya `X-Content-Type-Options: nosniff`.
- [ ] `http://` dialihkan ke `https://` (301/302).
- [ ] `/.env`, `/composer.json`, `/storage/logs/app.log` → 404; halaman tidak ada → 404
      aplikasi tanpa trace (`APP_DEBUG=false`).
- [ ] `storage/logs/request.log` berisi satu baris per request (setelah
      `RequestLog` diaktifkan): IP visitor benar, `status=404` untuk URL tidak ada,
      `request_id` sama dengan header respons, dan tidak ada query string.
- [ ] Cron `log:rotate` berjalan dan file log tetap `0640`/`0600`; `db:backup --keep`
      membuat file `0600` di direktori `0700`, lalu restore ke database staging berhasil.
- [ ] `php smile benchmark --iterations=1000` dijalankan 3 kali dan hasilnya dicatat.

## 6. Catat hasil

Salin tabel ini ke tiket/notes rilis. Jangan mengubah laporan audit yang sudah dibekukan;
buat laporan bertanggal baru di `docs/architecture/audits/`.

| Pemeriksaan | Hasil | Catatan |
|---|---|---|
| Tanggal, provider, OS, domain | | |
| PHP (`php -v`, SAPI FPM), ekstensi | | |
| Database (versi, host) | | |
| Nginx + PHP-FPM (versi, socket) | | |
| `doctor` | | |
| `migrate` / `migrate:status` | | |
| Header HTTPS, HSTS, cookie `Secure` | | |
| Request log, 404, error produksi | | |
| Cron `schedule:run`, `log:rotate`, `db:backup` + restore | | |
| `benchmark --iterations=1000` (3 run) | | |
| Catatan lain (proxy, firewall, OPcache) | | |

## 7. Batasan

- Prosedur ini membuktikan konfigurasi Nginx + PHP-FPM + systemd/cron, bukan semua panel
  hosting atau semua distro Linux.
- Bukan pentest eksternal; ZAP/pentest tetap perlu diputuskan terpisah.
- Bila memakai proxy TLS/CDN, uji juga jalur `TRUSTED_PROXIES` dan `proxy:cloudflare`
  agar IP visitor dan cookie `Secure` tetap benar.
- Uji beban produksi (di luar loopback) belum termasuk; gunakan `tools/k6-example.js`
  hanya terhadap staging yang Anda miliki.
