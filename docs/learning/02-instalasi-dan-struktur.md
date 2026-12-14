# 02 — Instalasi dan struktur folder

**Yang dipelajari:** membuat proyek pertama, mengatur database, menjalankan server, dan
mengenali folder penting.

**Prasyarat:** PHP 8.3+, Composer, MySQL/MariaDB.

## 1. Membuat proyek

Dari root repositori SmileCore:

```bash
php packages/cli/bin/smile new aplikasiku
```

Perintah ini membuat folder `aplikasiku`, menulis `.env` dengan `APP_KEY` acak, dan
menjalankan `composer install`. Bila ingin membuat tanpa memasang dependency dulu:

```bash
php packages/cli/bin/smile new aplikasiku --no-install
cd aplikasiku
composer install
```

Setelah masuk ke folder proyek, semua perintah memakai shim proyek:

```bash
cd aplikasiku
php smile doctor
```

`doctor` memeriksa versi PHP, ekstensi wajib, `APP_KEY`, `.env`, folder yang harus bisa
ditulis, dan koneksi database.

## 2. Mengatur database

Buka `.env`, sesuaikan:

```dotenv
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=aplikasiku
DB_USERNAME=root
DB_PASSWORD=
```

Buat database-nya lebih dulu (lewat phpMyAdmin atau baris perintah):

```sql
CREATE DATABASE aplikasiku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu jalankan migration dan seeder contoh:

```bash
php smile migrate
php smile db:seed
```

`migrate` membuat tabel yang dibutuhkan (termasuk `guestbook_entries`). `db:seed` mengisi
dua entri buku tamu contoh.

## 3. Menjalankan aplikasi

```bash
php smile serve
```

Buka `http://127.0.0.1:8000`. Server dev mengirim `Cache-Control: no-store` untuk semua
respons, jadi reload biasa selalu memuat CSS/JS terbaru tanpa hard reload. Kamu akan melihat halaman beranda dan tautan **Buku Tamu**.

Perintah lain yang berguna:

```bash
php smile route:list      # daftar route + middleware
php smile migrate:status  # migration mana yang sudah jalan
php smile db:show         # ringkasan tabel (opsional)
```

## 4. Struktur folder

```text
aplikasiku/
├── app/
│   ├── Controllers/      # penangan permintaan
│   ├── Models/           # wakil tabel database
│   ├── Services/         # aturan bisnis
│   ├── Providers/        # pendaftaran service aplikasi
│   └── Exceptions/
├── bootstrap/app.php     # menyiapkan Application
├── config/               # pengaturan per topik (http, database, auth, ...)
├── database/
│   ├── migrations/       # resep tabel
│   ├── seeders/          # data awal
│   └── factories/        # data palsu untuk test
├── public/               # SATU-SATUNYA folder yang diakses browser
│   ├── index.php
│   └── .htaccess
├── resources/views/      # template PHP
├── routes/               # web.php, api.php, auth.php
├── storage/              # log, cache, upload privat
├── .env                  # rahasia & konfigurasi lokal (jangan di-commit)
├── composer.json
└── smile                 # shim CLI
```

### Folder yang tidak boleh dibuka dari browser

`app/`, `config/`, `database/`, `storage/`, `.env`, dan `vendor/` berisi kode dan rahasia.
Document root server **harus** `public/`. Pada shared hosting, unggah isi `public/` ke
`public_html` dan letakkan folder lain di luar `public_html`.

## 5. Konfigurasi, bukan hardcode

Nilai seperti nama aplikasi, koneksi database, dan masa berlaku session dibaca dari
`config/*.php`, yang mengambil nilai dari `.env`. Contoh `config/app.php`:

```php
return [
    'name' => env('APP_NAME', 'SmileCore'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
];
```

Jangan menulis password langsung di file PHP. Simpan di `.env`.

Bila mengubah `.env` pada server yang memakai `config:cache`, jalankan:

```bash
php smile config:clear
php smile config:cache
```

## 6. Masalah umum

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| “APP_KEY belum diatur” | `.env` tidak ada/kosong | salin dari `.env.example`, isi APP_KEY 64 hex |
| Koneksi database gagal | DB belum dibuat / kredensial salah | cek `DB_*`, jalankan `php smile doctor` |
| Halaman 404 semua | document root bukan `public/` | arahkan server ke `public` |
| Perubahan tidak terlihat | `config:cache` aktif | `php smile config:clear` |

## Cek pemahaman

1. Mengapa document root harus `public/`, bukan folder proyek?
2. Apa fungsi migration?
3. Di mana password database disimpan, dan mengapa bukan di kode?

## Latihan

1. Buat proyek bernama `latihan-web`.
2. Buat database `latihan_web`, jalankan `migrate` dan `db:seed`.
3. Jalankan `serve`, buka Buku Tamu, lalu kirim satu pesan.
4. Hapus pesan itu lewat tombol Hapus. Jelaskan apa yang terjadi pada database.

**Lanjut:** [03 — Routing & controller](03-routing-dan-controller.md)
