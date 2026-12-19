# DataSiswa

Contoh aplikasi di atas SmileCore (D20) untuk mengelola data siswa: CRUD lengkap dengan
pencarian, filter, sort, pagination, dan JSON API — semuanya dihasilkan generator
`smile bake` dari satu definisi schema.

Aplikasi ini dibuat dengan `smile new DataSiswa`, lalu CRUD-nya digenerate dengan:

```bash
php smile bake crud Student --api
```

## Menjalankan

```bash
composer install      # bila belum dijalankan
cp .env.example .env  # lalu sesuaikan DB_*
mysql -u root -p -e "CREATE DATABASE smilecore_data_siswa"
php smile migrate      # tabel students
php smile db:seed      # lima siswa contoh
php smile doctor
php smile route:list
php smile serve        # http://127.0.0.1:8000
```

Buka `/students` untuk CRUD web dan `/api/v1/students` untuk JSON API.

## Yang dipakai dari SmileCore

- Tema Aurora (`smilecore/theme-aurora`): layout dari `Aurora::template('layout')`, aset di
  `public/assets/aurora/`, dan kelas `.sc-*` di semua view. Tidak ada CSS tambahan.
- Router, middleware PSR-15, session cookie, CSRF untuk semua non-GET.
- ORM `App\Models\Student` + query builder, migration, seeder, factory.
- Generator: model, migration, service (validasi), controller web, view, API resource,
  OpenAPI stub, dan route block hasil `bake`.
- Pagination framework (`Paginator`).

## Struktur hasil generate

```text
database/schema/students.php          sumber field (ubah di sini)
app/Models/Student.php                model + cast + fillable
app/Services/StudentService.php       validasi, filter, pagination
app/Controllers/StudentController.php CRUD web
app/Http/Api/V1/                     controller + resource API
resources/views/students/             index, show, create, edit, _form
docs/openapi/students.json            stub OpenAPI
routes/web.php                        blok // @bake:students
routes/api.php                        blok // @bake:students-api
```

Field didefinisikan sekali di `database/schema/students.php`; model, migration,
validasi, form, filter, dan API memakai definisi yang sama. Menambah kolom berarti
mengubah schema lalu menjalankan ulang `php smile bake crud Student --api`
(file yang sudah ada tidak ditimpa; gunakan `--force` bila memang ingin
menimpa dan file lama disimpan sebagai `.bak`).

## Endpoint

| Method | Path | Keterangan |
|---|---|---|
| GET | `/students` | daftar + `q`, `gender`, `status`, `sort`, `dir`, `page` |
| GET | `/students/create` | form tambah |
| POST | `/students` | simpan (redirect 303) |
| GET | `/students/{id}` | detail |
| GET | `/students/{id}/edit` | form ubah |
| POST | `/students/{id}` | perbarui |
| POST | `/students/{id}/delete` | hapus |
| GET | `/api/v1/students` | JSON list + `meta` pagination |
| POST | `/api/v1/students` | buat (201) / 422 saat validasi gagal; wajib Bearer `API_TOKEN` |
| GET | `/api/v1/students/{id}` | detail |
| POST | `/api/v1/students/{id}` | perbarui; wajib Bearer `API_TOKEN` |
| DELETE | `/api/v1/students/{id}` | hapus (204); wajib Bearer `API_TOKEN` |

Endpoint tulis API (`POST`/`DELETE`) dilindungi middleware `RequireApiToken`. Isi `API_TOKEN`
di `.env` dengan nilai acak panjang, lalu kirim header `Authorization: Bearer <token>`.
Tanpa token yang benar responsnya `401`; bila `API_TOKEN` kosong semua tulis ditolak `503`.
Endpoint baca (`GET`) tetap publik, dan halaman web `/students` tetap berjalan seperti biasa.

## Database

`.env.example` memakai user `root` tanpa password, sesuai XAMPP bawaan, jadi contoh ini
langsung jalan setelah `cp .env.example .env`. Bila MySQL/MariaDB Anda memakai password,
isi `DB_PASSWORD` di `.env` — jangan ubah `config/database.php`.

Periksa dengan `php smile doctor`: baris `Database` menjadi WARN bila kredensial salah.
Beranda tetap tampil dengan petunjuk `migrate` saat database belum siap, jadi aplikasi
tidak berhenti dengan halaman 500.

## Belum tersedia

Panel admin Svelte (`bake crud Student --ui` + `make:admin`), Landing Studio, queue, auth
(2FA, verifikasi email, OAuth, UI Svelte), `make:service`, validator otomatis, dan scheduler
(`schedule:run` lewat cron) tersedia di SmileCore tetapi belum dipasang di contoh ini agar
tetap ringan. Di SmileCore sendiri belum ada driver queue Redis, server preview tema, atau
daemon scheduler.
