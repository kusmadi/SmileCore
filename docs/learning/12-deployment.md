# 12 — Deployment

**Yang dipelajari:** mengunggah aplikasi ke shared hosting dengan aman.

**Prasyarat:** modul 02 dan 11.

## 1. Server shared hosting

Shared hosting menyediakan PHP, MySQL, dan folder `public_html`. Kamu mengatur document
root, `.htaccess`, database, dan HTTPS lewat panel hosting.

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

Bila hosting memakai Nginx, atur `root` ke `public/` dan
`try_files $uri $uri/ /index.php?$query_string`.

## 5. Daftar periksa sebelum rilis

- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `APP_KEY` terisi dan berbeda dari komputer latihan.
- [ ] `.env` tidak bisa diunduh dan tidak ada di repo.
- [ ] Database sudah dibackup dan migration diuji di salinan.
- [ ] `php smile doctor` bersih.
- [ ] Login, form, API, dan 404 diuji di server sebenarnya.
- [ ] HTTPS aktif dan cookie `Secure`.
- [ ] Log tidak memuat password/token.
- [ ] Halaman error menampilkan pesan aman, bukan stack trace.

## 6. Latihan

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
