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
