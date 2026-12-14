# Contoh aplikasi

Contoh aplikasi disimpan bersama repositori, bukan di dalam situs dokumentasi ini. Halaman ini
adalah jembatan agar tautan kurikulum tetap berfungsi saat situs dibangun.

## Yang tersedia di repositori

- `examples/DataSiswa` — CRUD siswa + REST API hasil `smile new` lalu
  `smile bake crud Student --api`, lengkap dengan schema, migration, seeder, dan README.
- Skeleton `smile new` — aplikasi Buku Tamu yang dipakai pada tutorial pertama.

## Cara menjalankan `DataSiswa`

```bash
cd examples/DataSiswa
composer install
cp .env.example .env
mysql -u root -p -e "CREATE DATABASE smilecore_data_siswa"
php smile migrate
php smile db:seed
php smile serve
```

Buka `/students` dan `/api/v1/students`. Langkah lengkap ada di
[README DataSiswa](https://github.com/ORG/REPO/tree/main/examples/DataSiswa) di repositori.
Ganti `ORG/REPO` dengan remote yang sebenarnya saat situs dipublikasikan.

Tutorial langkah demi langkah:

- [Buku Tamu](../learning/tutorials/buku-tamu.md)
- [Data Siswa](../learning/tutorials/data-siswa.md)
- [Company Profile](../learning/tutorials/company-profile.md)

Contoh yang belum dibuat sebagai folder (Perpustakaan, Inventaris, Kas Kelas, Absensi, dan
lain-lain) tersedia sebagai mini project di [latihan](../learning/exercises.md).
