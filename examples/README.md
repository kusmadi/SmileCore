# Contoh aplikasi

> **Status: ditunda untuk pengembangan baru (ADR-0016/D23).** SmileCore fokus
> menyempurnakan framework lebih dulu. Contoh web/aplikasi baru, tutorial aplikasi baru, dan
> kurikulum aplikasi baru dibuat setelah gate framework lulus. Contoh yang ada dipertahankan
> untuk test, dokumentasi, dan fixture E2E. Halaman ini tidak tampil di navbar utama selama
> freeze; akses langsung lewat `/examples/` tetap tersedia.

Contoh di folder ini adalah aplikasi contoh yang bisa dijalankan, bukan potongan kode dan
bukan produk inti SmileCore. Setiap contoh punya README berisi langkah dari nol; fungsinya
bahan belajar dan uji, bukan aplikasi yang dikirim SmileCore.

## Tersedia

| Contoh | Isi | Cara membuat |
|---|---|---|
| [`DataSiswa`](DataSiswa/README.md) | CRUD siswa + pencarian/filter/sort/pagination + REST API | `smile new DataSiswa` lalu `smile bake crud Student --api` |
| Buku Tamu (skeleton) | Form tamu + CSRF + MySQL, sudah ada di setiap proyek baru | `smile new bukutamu` |

Tutorial langkah demi langkah:

- [Buku Tamu](../docs/learning/tutorials/buku-tamu.md)
- [Data Siswa](../docs/learning/tutorials/data-siswa.md)
- [Company Profile](../docs/learning/tutorials/company-profile.md) (Landing Studio)

## Menjalankan `DataSiswa`

```bash
cd examples/DataSiswa
composer install
cp .env.example .env        # sesuaikan DB_*
mysql -u root -p -e "CREATE DATABASE smilecore_data_siswa"
php smile migrate
php smile db:seed
php smile serve             # http://127.0.0.1:8000
```

Buka `/students` dan `/api/v1/students`.

## Contoh lain sebagai latihan

Blueprint §64 mencantumkan sepuluh proyek. Yang belum disertakan sebagai folder contoh
dirancang sebagai **mini project** di [`docs/learning/exercises.md`](../docs/learning/exercises.md):
Perpustakaan, Inventaris, Kas Kelas, Absensi, Sistem Penjualan, Sistem Pendaftaran,
Dashboard Administrasi, dan Company Profile. Masing-masing memakai fitur yang sudah
tersedia (CRUD, relasi, auth, landing) dan tidak memerlukan layanan berbayar.

Kami tidak menambahkan folder contoh kosong atau aplikasi setengah jadi: contoh hanya
di-commit bila benar-benar berjalan dan bisa diikuti.
