# 12 — Deployment

**Yang dipelajari:** mengunggah aplikasi ke shared hosting dan VPS dengan aman.

**Prasyarat:** modul 02 dan 11.

## 1. Dua jenis server

| | Shared hosting | VPS |
|---|---|---|
| Yang disediakan | PHP, MySQL, folder `public_html` | server kosong; kamu memasang semuanya |
| Kontrol | terbatas | penuh |
| Cocok untuk | aplikasi sekolah kecil | aplikasi besar, worker antrean |
| Yang perlu kamu atur | document root, `.htaccess`, database | web server, PHP-FPM, database, HTTPS |

SmileCore dirancang agar jalur shared hosting tetap bisa dipakai. Jangan memilih VPS hanya
karena “lebih keren”; pilih sesuai kebutuhan.

## 2. Struktur folder di shared hosting

Document root **harus** mengarah ke folder `public/`. Bila hosting tidak mengizinkannya:

```text
/home/user/
├── aplikasi/            # app, config, database, resources, routes, storage, vendor
│   └── ...
└── public_html/         # isi folder public/
    ├── index.php
    ├── .htaccess
    └── assets/
```

Ubah `public_html/index.php` agar menunjuk ke `../aplikasi/vendor/autoload.php` dan
`../aplikasi/bootstrap/app.php`. Jangan menaruh `.env`, `storage/`, atau `vendor/` di
dalam `public_html`.

Berkas yang harus bisa ditulis PHP: `storage/` (log, cache, session, upload) dan
`bootstrap/cache/`. Jangan memberi izin tulis ke seluruh folder.

## 3. Langkah deploy shared hosting

1. **Backup** database dan folder lama.
2. Unggah kode (tanpa `vendor/` bila hosting mendukung Composer; jika tidak, unggah
   `vendor/` yang dibangun di komputer dengan versi PHP yang sama).
3. Atur `.env` produksi:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainmu.test

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database
```

4. Jalankan migration:

```bash
php smile migrate
```

5. Bersihkan dan bangun cache konfigurasi:

```bash
php smile config:clear
php smile config:cache
php smile cache:clear
```

6. Periksa:

```bash
php smile doctor
php smile route:list
```

7. Buka situs lewat HTTPS, uji login, form, dan satu endpoint API.

Jangan menjalankan `db:seed` di produksi kecuali memang ingin menambah data contoh.
Jangan menjalankan `migrate:rollback` di produksi tanpa backup.

## 4. `.htaccess` dan keamanan

- Arahkan semua request ke `index.php` (sudah ada di `public/.htaccess`).
- Tolak akses ke `.env`, `composer.json`, `storage/`, dan file titik.
- Aktifkan HTTPS dan cookie `Secure`.
- Matikan directory listing.
- Batasi ukuran upload sesuai `config/security.php`.

Bila memakai Nginx (VPS), atur `root` ke `public/` dan `try_files $uri $uri/ /index.php?$query_string`.

## 5. VPS

1. Pasang PHP 8.3+ dengan ekstensi yang diminta `php smile doctor`, MySQL/MariaDB, dan
   web server.
2. Buat pengguna sistem khusus aplikasi (jangan jalan sebagai `root`).
3. Pasang kode di `/var/www/aplikasi`, document root ke `public/`.
4. Atur permission `storage/` dan `bootstrap/cache/` untuk pengguna web.
5. Pasang HTTPS (mis. Certbot) dan perbarui otomatis.
6. Jalankan migration dan cache.
7. Bila memakai antrean database, jalankan worker lewat cron/supervisor:
   `php smile queue:work`.

## 6. Migrasi dari shared hosting ke VPS

Karena kode dan konfigurasi sama, yang berubah adalah lingkungan:

1. Siapkan VPS dan database baru.
2. Unggah kode dan `.env` baru (jangan salin `.env` lama mentah-mentah; sesuaikan).
3. Impor backup database.
4. Jalankan `php smile migrate`.
5. Uji di domain sementara sebelum memindahkan domain.
6. Pindahkan domain, pantau log, lalu matikan hosting lama setelah stabil.

## 7. Daftar periksa sebelum rilis

- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `APP_KEY` terisi dan berbeda dari komputer latihan.
- [ ] `.env` tidak bisa diunduh dan tidak ada di repo.
- [ ] Database sudah dibackup dan migration diuji di salinan.
- [ ] `php smile doctor` bersih.
- [ ] Login, form, API, dan 404 diuji di server sebenarnya.
- [ ] HTTPS aktif dan cookie `Secure`.
- [ ] Log tidak memuat password/token.
- [ ] Halaman error menampilkan pesan aman, bukan stack trace.

## 8. Latihan

1. Jalankan `php smile doctor` di proyekmu dan catat peringatannya.
2. Buat `.env.production.example` (tanpa rahasia) untuk temanmu.
3. Uji aplikasi dengan `APP_DEBUG=false` di komputer sendiri; amati halaman error.
4. Tulis urutan deploy 8 langkah untuk proyekmu, lalu tukar dengan teman untuk diperiksa.

## Cek pemahaman

1. Mengapa document root harus `public/`?
2. Mengapa `APP_DEBUG` harus `false` di produksi?
3. Mengapa `migrate:rollback` berbahaya di produksi?

**Selesai.** Lanjut ke [tutorial Buku Tamu](tutorials/buku-tamu.md) atau
[latihan](exercises.md).
