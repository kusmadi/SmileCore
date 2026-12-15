# Uji shared hosting (cPanel)

Langkah uji yang bisa dijalankan dari **Terminal cPanel** atau SSH, tanpa Node dan tanpa
Composer bila `vendor/` sudah diunggah. Fokus: `doctor`, `migrate`, request log, dan HTTPS.
Perkiraan waktu 20 menit. Ini prosedur **verifikasi**, bukan instalasi ulang; langkah upload
ada di [Deployment §3](deployment.md).

Contoh memakai proyek di `/home/USER/smilecore` dan domain `https://contoh.sch.id`.
Ganti keduanya.

## 1. `doctor`

```bash
cd ~/smilecore
php smile doctor; echo "exit=$?"
```

Yang harus terlihat:

- `0 FAIL`. `WARN` hanya untuk ekstensi opsional (`intl`, `gd`, `zip`, `curl`).
- `PHP >= 8.4.1` dengan versi yang benar-benar dipakai domain (bukan versi CLI lain).
- `APP_ENV=production`, `APP_KEY` terisi, `.env` ditemukan.
- `Database (mysql)` terhubung.
- `storage/` dan `bootstrap/cache/` writable.

Bila `php` di Terminal berbeda dari PHP web, pakai path dari cPanel (mis.
`/usr/local/bin/php` atau `ea-php84`). Catat keluaran tabelnya.

## 2. `migrate`

```bash
php smile migrate:status
php smile migrate --force
php smile migrate:status
php smile route:list > /dev/null && echo "boot OK"
```

Yang harus terlihat:

- Status awal menampilkan migration yang `pending` (pada instalasi baru) atau semua `ran`.
- `migrate --force` sukses; `--force` wajib karena `APP_ENV=production`.
- Status kedua menunjukkan semua `ran`.
- `migrate --force` dijalankan sekali lagi harus menjawab `Tidak ada migration baru.` —
  ini membuktikan aman diulang.
- `route:list` sukses, artinya aplikasi bisa boot di server.

Bila gagal, periksa user database (grant `CREATE`, `ALTER`, `INDEX`) dan `DB_*` di `.env`.

## 3. Request log

Access log bersifat opt-in. Tambahkan satu baris di `config/http.php`, di dalam daftar
`middleware`, **setelah** `RequestId`:

```php
\SmileCore\Http\Middleware\RequestLog::class,
```

Lalu muat ulang konfigurasi dan hasilkan beberapa request:

```bash
php smile config:clear
php smile config:cache
curl -s -o /dev/null -w 'home=%{http_code}\n' https://contoh.sch.id/
curl -s -o /dev/null -w 'login=%{http_code}\n' https://contoh.sch.id/login
curl -s -o /dev/null -w 'missing=%{http_code}\n' https://contoh.sch.id/tidak-ada
tail -n 5 storage/logs/request.log
```

Satu baris per request, bentuknya:

```
[2026-12-12 04:10:11] request_id=9f2c... ip=203.0.113.9 GET /login status=200 ms=41.2
```

Periksa:

- [ ] Ada satu baris untuk setiap request di atas, termasuk `status=404`.
- [ ] `ip=` adalah alamat visitor, bukan `127.0.0.1` milik proxy. Bila di belakang
      Cloudflare, lihat §4.
- [ ] Tidak ada query string di baris log: `grep -c '?' storage/logs/request.log` harus `0`.
- [ ] `request_id=` sama dengan header `X-Request-ID` respons.
- [ ] File dapat ditulis user PHP dan tidak dapat diakses lewat URL
      (`curl -I https://contoh.sch.id/storage/logs/request.log` → 403/404).

Log ini memuat alamat IP, jadi perlakukan sebagai data pribadi. Batasi permission
(`chmod 640 storage/logs/request.log`) dan rotasi lewat cron, misalnya harian:

```cron
30 0 * * * cd /home/USER/smilecore && cp storage/logs/request.log storage/logs/request-$(date +\%F).log && : > storage/logs/request.log
```

Hapus baris middleware dari `config/http.php` bila log tidak diperlukan, lalu
`php smile config:clear`.

## 4. HTTPS

Pastikan AutoSSL cPanel aktif untuk domain, lalu:

```bash
curl -sI https://contoh.sch.id/ | grep -i '^strict-transport-security'
curl -sI https://contoh.sch.id/login | grep -i '^set-cookie'
curl -sI http://contoh.sch.id/ | head -n 3
```

Yang harus terlihat:

- [ ] `Strict-Transport-Security: max-age=31536000; includeSubDomains`.
- [ ] Cookie sesi memuat `Secure`, `HttpOnly`, dan `SameSite=Lax`.
- [ ] Request `http://` dialihkan ke `https://` (301/302). Bila panel tidak
      menyediakannya, tambahkan aturan di `.htaccess`:

  ```apache
  RewriteEngine On
  RewriteCond %{HTTPS} !=on
  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
  ```

- [ ] Tidak ada peringatan sertifikat di browser, dan halaman login tampil penuh.

Bila TLS berakhir di Cloudflare atau proxy hosting, PHP melihat HTTP. Set
`TRUSTED_PROXIES` di `.env`, atau untuk Cloudflare:

```bash
php smile proxy:cloudflare --write
php smile config:clear && php smile config:cache
```

Lalu ulangi cek HSTS dan cookie. Baris request log harus memuat IP visitor, bukan IP
Cloudflare.

## 5. Catat hasil

Salin tabel ini ke tiket/notes rilis. Jangan mengubah laporan audit yang sudah dibekukan
di `docs/architecture/audits/`.

| Pemeriksaan | Hasil | Catatan |
|---|---|---|
| Tanggal, panel, domain | 12 Desember 2026, hPanel Hostinger, `https://smilecore.caklogik.my.id` | Server `id-dci-web1153.main-hosting.eu`, MySQL `u157157120_smilecore` |
| PHP web (`php -v` / halaman info panel) | 8.4.28 (SAPI `litespeed`) | CLI `php` juga 8.4.28; MariaDB `12.3.4-MariaDB-log` |
| `doctor` | lulus: 10 OK, 0 WARN, 0 FAIL (exit 0) | Database terhubung, `storage/` dan `bootstrap/cache/` writable |
| `migrate:status` → `migrate --force` → ulang | lulus | Awal `pending`; 1 migration dijalankan; status `ran` batch 1; ulang → `Tidak ada migration baru.`; `route:list` boot OK |
| Request log: baris, IP, tanpa query, 404, 500 | lulus setelah perbaikan | Satu baris per request; IP visitor benar (`82.158.130.242`); `grep -c '?'` = 0; homepage 200, `/students` 200, halaman hilang `status=404`; `request_id` sama dengan header `X-Request-ID`; file via URL → 404 |
| HSTS, cookie `Secure`, redirect HTTP | lulus | `Strict-Transport-Security: max-age=31536000; includeSubDomains`; `Set-Cookie: smile_session=...; Secure; HttpOnly; SameSite=Lax`; `http://` → 301 `https://`; sertifikat Let's Encrypt `CN=smilecore.caklogik.my.id` valid |
| Apache + `.htaccess` (lokal, 14 Desember 2026) | lulus | Apache 2.4.56 + mod_php 8.5.13; rincian di §8 |
| Cloudflare/proxy (`TRUSTED_PROXIES`) | tidak diuji dengan Cloudflare | Di depan aplikasi ada CDN Hostinger (`hcdn`); IP visitor tetap benar tanpa `TRUSTED_PROXIES`. Header `Content-Security-Policy: upgrade-insecure-requests` ditambahkan `hcdn` |

Catatan hasil:

- PHP 8.4 dipilih per aplikasi lewat `.htaccess` (`AddHandler application/x-httpd-alt-php84___lsphp .php`),
  karena akun secara default memakai PHP 8.3.37. Setelah baris itu ada, `doctor` dan aplikasi
  memakai 8.4.28.
- Docroot subdomain berupa symlink ke `~/smilecore/public`. Tanpa symlink, panel membuat docroot
  baru yang hanya berisi `default.php`.
- Percobaan pertama menemukan cacat: respons `404` tercatat `status=500` dengan id baru, karena
  exception dirender di luar pipeline middleware. Perbaikannya ada di `Kernel::dispatchSafely()`:
  galat route/kontroler kini dirender di dalam pipeline, sehingga `RequestLog` mencatat status
  akhir dan `RequestId` mempertahankan id yang sama. Diuji ulang di server dengan header
  `X-Request-ID: cek404bbb` → header dan baris log sama, `status=404`.
- Cron rotasi log dan pembatasan permission `640` belum dijalankan; file saat ini `640` dari
  pembuatan manual.

## 6. Bukti lokal (12 Desember 2026)

Yang bisa dijalankan di mesin pengembangan dari repo ini:

- `php smile doctor` di `examples/DataSiswa`: **9 OK, 1 WARN, 0 FAIL** (exit 0). WARN:
  ekstensi `intl` tidak tersedia. Di akar repo tidak ada `smile`; repo ini bukan aplikasi.
- `APP_ENV=production php smile migrate:status` dan `migrate --force`: semua migration
  `ran`, lalu `Tidak ada migration baru.` (exit 0). Tidak ada perubahan data.
- `tests/Unit/Http/RequestLogTest.php` + `TrustProxiesTest` + tes HSTS/cookie `Secure`/
  CORS/CSP: **24 tes, 69 assertion, lulus**.

## 7. Batasan

Prosedur ini sudah dijalankan pada hosting nyata (hPanel Hostinger, 12 Desember 2026). Yang
sudah terbukti dari server: AutoSSL Let's Encrypt, `.htaccess` dan handler PHP 8.4, permission
pemilik file, `doctor`, `migrate --force` pada database kosong, `config:cache`, dan request log
lewat web server produksi (LiteSpeed di belakang CDN Hostinger).

Yang masih terbuka:

- Cacat log untuk respons galat sudah diperbaiki (`Kernel::dispatchSafely()`) dan diuji di server.
  Sisa jalur yang belum diuji: exception yang dilempar middleware global (mis. `StartSession`)
  masih dirender di luar pipeline, jadi `request_id` respons bisa berbeda dari baris log saat
  middleware itu sendiri gagal. Jalur normal (200, 404, 403) sudah benar.
- Rotasi log lewat cron belum dijalankan, dan permission `640` belum diuji ulang setelah rotasi.
- Cloudflare tidak dipakai di server ini, jadi jalur `TRUSTED_PROXIES`/`proxy:cloudflare` belum
  terbukti di produksi. IP visitor sudah benar di belakang `hcdn` tanpa `TRUSTED_PROXIES`.
- Matriks MariaDB 10.6+ hanya terbukti pada satu versi server: `12.3.4-MariaDB-log`. Versi lain
  belum diuji. Temuan log sudah ditutup, jadi gate ADR-0016 tidak lagi menunggu keputusan soal
  log; yang tersisa adalah uji VPS (Nginx + PHP-FPM) dan sel matriks database lain.
- Jalur Apache + `.htaccess` sudah diuji di mesin lokal (§8), bukan di akun shared hosting
  Apache. Handler PHP cPanel/EasyApache dan Let's Encrypt di Apache belum diuji.

## 8. Apache + `.htaccess` (lokal, 14 Desember 2026)

Shared hosting yang sudah diuji memakai LiteSpeed. Bagian ini menguji jalur **Apache murni**
yang membaca `.htaccess`, karena hosting Indonesia lain masih memakai Apache (cPanel
EasyApache). Tidak ada akun shared hosting Apache di sesi ini, jadi pengujian dijalankan pada
Apache lokal. Ini membuktikan `.htaccess` proyek bekerja di Apache, bukan membuktikan
konfigurasi panel hosting tertentu. Uji kedua (15 Desember 2026) memakai PHP 8.4 lewat
PHP-FPM dengan blok handler cPanel EasyApache di `.htaccess` (§8.3).

### 8.1 Lingkungan

| Item | Nilai |
|---|---|
| Web server | Apache 2.4.56 (XAMPP), MPM prefork statis, PHP sebagai modul (`mod_php`) |
| PHP | 8.5.13 lewat `modules/libphp85.so` (`Server:` header memuat `PHP/8.5.13`) |
| Instance | Instance Apache terpisah dengan config sendiri di `/tmp/apache-test/httpd.conf`, `Listen 127.0.0.1:8080` dan `127.0.0.1:8443`; instance XAMPP pengguna di port 80 tidak diubah |
| Aplikasi | Salinan `examples/DataSiswa` dengan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=http://127.0.0.1:8080`; database `smilecore_data_siswa` |
| Docroot | `.../app/public`, dengan `AllowOverride All` |
| HTTPS | Sertifikat self-signed `CN=localhost` di port 8443, bukan CA sungguhan |

Modul Apache yang dimuat: `mod_rewrite`, `mod_headers`, `mod_ssl`, `mod_authz_core`,
`mod_dir`, `mod_mime`, `mod_unixd`, `mod_log_config`.

### 8.2 Hasil

| Pemeriksaan | Hasil | Catatan |
|---|---|---|
| Routing lewat `.htaccess` | lulus | `/` 200, `/students` 200, `/students/create` 200, `/api/v1/students` 200 JSON; `/tidak-ada` 404 halaman aplikasi |
| Kontrol tanpa `.htaccess` | terbukti perlu | `.htaccess` dihapus → `/students` jadi 404 halaman Apache (`Not Found`), bukan aplikasi; dikembalikan → 200 |
| Direktif `mod_headers` di `.htaccess` | lulus | `Header set X-Htaccess-Test "ok"` muncul di respons; `AllowOverride All` benar-benar dihormati |
| Aturan redirect HTTPS (§4) | lulus | `RewriteCond %{HTTPS} !=on` menghasilkan `301 Moved Permanently` |
| File sensitif | lulus | `/storage/logs/app.log`, `/.env`, `/composer.json` → 404 |
| Header keamanan | lulus | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP dengan nonce, `X-Request-ID` |
| HTTPS: HSTS dan cookie | lulus | `Strict-Transport-Security: max-age=31536000; includeSubDomains`; `Set-Cookie: ...; Secure; HttpOnly; SameSite=Lax` |
| CSRF | lulus | `POST /students` tanpa token → 403; dengan token dari form → 422 (validasi, artinya CSRF lolos) |
| Error produksi | lulus | Respons galat tanpa trace/exception/line; `APP_ENV=production` dipakai |
| `doctor` (production) | `9 OK, 1 WARN, 0 FAIL` | WARN: ekstensi `intl` tidak ada di XAMPP |
| `migrate --force` dua kali | lulus | Status `ran` batch 1; ulang → `Tidak ada migration baru.` |
| Request log | lulus | 4 baris, `GET /students status=200`, `GET /tidak-ada status=404`, `POST /students status=403`, `request_id` sama dengan header; `grep -c '?'` = 0; `/storage/logs/request.log` via URL → 404 |

Contoh isi `storage/logs/request.log` dari Apache:

```
[2026-12-14 03:33:03] request_id=apachelog001 ip=127.0.0.1 GET /students status=200 ms=17.3
[2026-12-14 03:33:04] request_id=apachelog003 ip=127.0.0.1 GET /tidak-ada status=404 ms=3.2
[2026-12-14 03:33:30] request_id=75d17e0dcfa74584 ip=127.0.0.1 POST /students status=403 ms=2.0
```

### 8.3 Handler PHP cPanel EasyApache (PHP-FPM, 15 Desember 2026)

Uji ini memakai blok handler yang ditulis cPanel di `.htaccess`:

```apache
# php -- BEGIN cPanel-generated handler, do not edit
# Set the "ea-php84" package as the default "PHP" programming language.
<IfModule mime_module>
  AddHandler application/x-httpd-ea-php84 .php
</IfModule>
# php -- END cPanel-generated handler, do not edit
```

| Item | Nilai |
|---|---|
| Web server | Apache 2.4.56 (XAMPP), MPM prefork, PHP dijalankan lewat PHP-FPM (`mod_proxy_fcgi`), bukan `mod_php` |
| PHP | 8.4.23 (build FPM statis static-php-cli); respons memuat `X-Powered-By: PHP/8.4.23` |
| Handler | Blok `AddHandler application/x-httpd-ea-php84 .php` ada di `.htaccess` aplikasi; `.php` diteruskan ke soket FPM lewat `SetHandler "proxy:unix:...|fcgi://localhost"` di config vhost, pola config PHP-FPM cPanel EasyApache |
| Instance | Instance Apache terpisah di `/tmp/apache-ea/httpd.conf`, `127.0.0.1:8080` dan `127.0.0.1:8443`; instance XAMPP pengguna di port 80 tidak diubah |
| Aplikasi | Salinan `examples/DataSiswa` dengan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=http://127.0.0.1:8080`; database `smilecore_data_siswa`; `RequestLog` ditambahkan di config salinan untuk uji log |
| Docroot | `.../app/public`, dengan `AllowOverride All` |

| Pemeriksaan | Hasil | Catatan |
|---|---|---|
| Handler PHP 8.4 | lulus | `/students` → 200 dengan `X-Powered-By: PHP/8.4.23`; PHP dieksekusi, bukan disajikan sebagai teks; blok `AddHandler` di `.htaccess` tidak menimbulkan 500 |
| Routing lewat `.htaccess` | lulus | `/` 200, `/students` 200, `/students/create` 200, `/api/v1/students` 200 JSON; `/tidak-ada` 404 halaman aplikasi |
| File sensitif | lulus | `/.env`, `/composer.json`, `/storage/logs/app.log`, `/storage/logs/request.log` → 404 |
| Header keamanan | lulus | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP dengan nonce, `X-Request-ID` |
| HTTPS: HSTS dan cookie | lulus | `Strict-Transport-Security: max-age=31536000; includeSubDomains`; cookie sesi `Secure; HttpOnly; SameSite=Lax` |
| CSRF | lulus | `POST /students` tanpa token → 403; dengan token dari form → 422 (validasi, CSRF lolos) |
| Error produksi | lulus | Respons 403/422/404 tanpa trace, exception, atau baris `.php` |
| `doctor` (production) | `9 OK, 1 WARN, 0 FAIL` | WARN: ekstensi `intl` tidak ada di PHP CLI XAMPP 8.4 yang menjalankan `doctor`; FPM statis uji memuat `intl` |
| Request log | lulus | 5 baris (200, 404, 403, 200, 422), `request_id` sama dengan header `X-Request-ID`; `grep -c '?'` = 0; file dibuat `0644` |

Contoh isi `storage/logs/request.log` dari Apache + PHP-FPM 8.4:

```
[2026-12-15 12:17:37] request_id=eaphp84test01 ip=127.0.0.1 GET /students status=200 ms=14.5
[2026-12-15 12:17:37] request_id=1f88f89a969d3672 ip=127.0.0.1 GET /tidak-ada status=404 ms=1.7
[2026-12-15 12:17:37] request_id=b74d117a8d80c1dc ip=127.0.0.1 POST /students status=403 ms=1.3
[2026-12-15 12:17:37] request_id=c0057911464691de ip=127.0.0.1 GET /students/create status=200 ms=5.4
[2026-12-15 12:17:38] request_id=78f36f949f106a06 ip=127.0.0.1 POST /students status=422 ms=4.6
```

### 8.4 Batas

- **Bukan shared hosting.** Ini Apache lokal dengan `mod_php` atau PHP-FPM statis; hosting
  nyata memakai PHP-FPM, LSAPI, atau handler panel lain, dan panel menambahkan handler sendiri.
- **Bukan panel cPanel.** Proses PHP-FPM dijalankan mesin ini, bukan pool FPM cPanel. Modul
  XAMPP tidak mengenal nama handler `application/x-httpd-ea-php84`; di uji §8.3, `.php`
  diteruskan ke PHP-FPM lewat `SetHandler` di config vhost seperti config FPM cPanel, sehingga
  yang terbukti adalah blok `AddHandler` cPanel di `.htaccess` tidak mengganggu dan jalur PHP
  8.4 FPM berjalan normal. Handler CGI, DSO, FCGId, suPHP, dan LSAPI cPanel tidak diuji.
  Handler LiteSpeed sudah diuji di §5.
- Sertifikat self-signed, jadi validitas CA, AutoSSL, dan redirect HTTP→HTTPS di depan
  aplikasi belum terbukti di Apache.
- Aplikasi berjalan sebagai user pemilik file, bukan user `nobody`/`www-data` seperti
  hosting. Permission `storage/` dan log belum diuji dalam skenario itu.
- `storage/logs/request.log` dibuat `0644` (umask mesin ini). Di hosting, `chmod 640` tetap
  wajib seperti §3.
- Catatan kecil: meminta `/index.php` langsung menjawab 404 aplikasi, karena router memakai
  `REQUEST_URI` apa adanya. Jalur yang didukung adalah URL tanpa `index.php`.
- Uji beban, Cloudflare, dan `TRUSTED_PROXIES` tidak termasuk.
