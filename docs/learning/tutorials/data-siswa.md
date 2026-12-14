# Tutorial — Data Siswa

Kamu akan membuat aplikasi CRUD Data Siswa dengan `bake`: daftar, pencarian, filter,
tambah, ubah, hapus, dan REST API. Hasil akhirnya sama seperti contoh
`examples/DataSiswa` di repositori (ringkasan di [halaman contoh](/examples/)).

**Waktu:** sekitar 90 menit. **Level:** menengah (setelah Buku Tamu).

## 1. Siapkan proyek

```bash
php packages/cli/bin/smile new DataSiswa
cd DataSiswa
```

Buat database `data_siswa`, atur `.env`, lalu:

```bash
php smile doctor
php smile migrate
```

## 2. Tentukan field sekali

Buat `database/schema/students.php`:

```php
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'nis' => ['type' => 'string', 'length' => 20, 'unique' => true],
        'name' => ['type' => 'string', 'length' => 120, 'index' => true],
        'gender' => ['type' => 'enum', 'values' => ['L', 'P'], 'default' => 'L'],
        'class_room' => ['type' => 'string', 'length' => 20, 'index' => true],
        'birth_date' => ['type' => 'date', 'nullable' => true],
        'phone' => ['type' => 'string', 'length' => 30, 'nullable' => true],
        'address' => ['type' => 'text', 'nullable' => true],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive', 'graduated'], 'default' => 'active'],
    ],
];
```

File ini adalah sumber tunggal. Model, migration, validasi, form, filter, dan API dibangun
dari sini.

## 3. Lihat rencana, lalu generate

```bash
php smile bake crud Student --api --dry-run
php smile bake crud Student --api
```

File yang dihasilkan:

```text
app/Models/Student.php
app/Services/StudentService.php
app/Controllers/StudentController.php
app/Http/Api/V1/StudentController.php
app/Http/Api/V1/StudentResource.php
resources/views/students/{index,show,create,edit,_form}.php
database/migrations/*_create_students_table.php
docs/openapi/students.json
routes/web.php + routes/api.php (blok @bake)
```

Seeder dan factory tidak dibuat otomatis oleh `bake crud`; tambahkan bila perlu dengan
`php smile make:seeder Student` dan `php smile make:factory Student`.

## 4. Migrate dan jalankan

```bash
php smile migrate
php smile route:list
php smile serve
```

Tambahkan dua siswa lewat `/students/create`. Bila ingin data awal otomatis, buat seeder
terlebih dahulu, isi `run()`, lalu jalankan `php smile db:seed --class=Database\Seeders\StudentSeeder`.

Buka:

- `http://127.0.0.1:8000/students` — CRUD web,
- `http://127.0.0.1:8000/api/v1/students` — JSON API.

Coba pencarian `?q=budi`, filter `?status=active`, sort `?sort=name&dir=asc`, dan pagination
`?page=2`.

## 5. Pahami lapisannya

### Schema → model

`app/Models/Student.php`:

```php
protected array $fillable = ['nis', 'name', 'gender', 'class_room', 'birth_date', 'phone', 'address', 'status'];
```

### Service → validasi + query

`app/Services/StudentService.php` memuat aturan:

```php
'nis' => 'required|string|max:20',
'name' => 'required|string|max:120',
'gender' => 'in:L,P',
```

Validasi yang gagal menjadi 422 dengan pesan per kolom.

### Controller web → view

Controller memanggil service, lalu mengembalikan HTML atau redirect. View memakai
`$this->e()` untuk semua data.

### Controller API → JSON

API memakai `ListQuery` dan `ApiResponse`, sehingga bentuk respons konsisten:

```json
{
  "data": [{ "id": 1, "nis": "2026001", "name": "Budi" }],
  "meta": { "pagination": { "current_page": 1, "total": 5 } }
}
```

## 6. Ubah schema dengan aman

Tambahkan kolom `email`:

1. Tambahkan ke `database/schema/students.php`:

```php
'email' => ['type' => 'string', 'length' => 120, 'nullable' => true],
```

2. Jalankan ulang:

```bash
php smile bake crud Student --api
```

File lama **tidak** ditimpa. Untuk menimpa, gunakan `--force`; file lama disimpan `.bak`.
Bila hanya ingin menambah migration, buat manual dengan `make:migration`.

3. Bila memakai `--force`, periksa diff/git sebelum lanjut, lalu migrate.

## 7. Tambah relasi kelas

Buat tabel dan model kelas (modul 04–05), lalu:

```bash
php smile bake relation Student belongsTo ClassRoom
```

Ubah form siswa agar memakai dropdown kelas. Validasi `class_room_id` sebagai integer dan
pastikan kelas benar-benar ada.

## 8. Amankan

- Lindungi route dengan login: `->middleware(Authenticate::class)`.
- Buat permission `students.view/create/update/delete`.
- Tambahkan `can:students.view` pada route daftar dan `can:students.create` pada POST.
- Jangan menampilkan NIS siswa di halaman publik.

## 9. Uji

- [ ] Tambah siswa dengan NIS ganda → 422, bukan 500.
- [ ] Nama kosong → pesan validasi.
- [ ] Cari nama, filter status, sort nama.
- [ ] Edit dan hapus bekerja.
- [ ] API list mengembalikan `meta.pagination`.
- [ ] API detail id tidak ada → 404 dengan envelope error.

## 10. Tantangan

1. Tambahkan pagination 25 baris di web.
2. Tambahkan ekspor CSV daftar siswa.
3. Tambahkan chart jumlah siswa per kelas (butuh query GROUP BY).
4. Tambahkan panel admin Svelte dengan `bake crud Student --ui`.

## Selesai?

Bandingkan hasilmu dengan contoh `examples/DataSiswa` di repositori (ringkasan di
[halaman contoh](/examples/)).
Jangan menyalin seluruhnya; bandingkan struktur dan pahami perbedaannya.
