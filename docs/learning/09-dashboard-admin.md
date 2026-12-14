# 09 — Dashboard admin

**Yang dipelajari:** membuat panel admin dengan dashboard, menu ber-permission, dan CRUD
Svelte.

**Prasyarat:** modul 06 dan 08, auth terpasang, Node.js untuk build.

## 1. Urutan pemasangan

```bash
php smile auth:install          # login + RBAC
php smile migrate
php smile make:admin --title="Admin Sekolah" --theme=aurora
php smile bake crud Student --ui
php smile bake crud ClassRoom --ui
cd resources/js/admin && npm install && npm run build
php smile serve
```

Buka `/admin`. Tanpa `auth:install`, `make:admin` menolak berjalan karena `/admin` harus
dilindungi login.

## 2. Yang dihasilkan `make:admin`

| Path | Isi |
|---|---|
| `resources/js/admin/` | aplikasi Vite + Svelte 5 (shell, halaman, API client) |
| `resources/views/admin.php` | view PHP yang menyuntikkan data awal + aset |
| `app/Controllers/AdminController.php` | mengirim user, permission, CSRF, URL login |
| `app/Http/Api/V1/DashboardController.php` | agregat `/admin/api/dashboard` |
| `config/dashboard.php` | metrik, chart, aktivitas, tautan cepat |
| `routes/admin.php` | halaman `/admin` + route API dashboard |

Panel adalah **satu route** `/admin` dengan hash routing. Tidak ada request HTML per
navigasi dan tidak perlu rewrite di shared hosting.

## 3. Mengatur dashboard

`config/dashboard.php`:

```php
return [
    'title' => 'Admin Sekolah',

    'metrics' => [
        ['key' => 'students', 'label' => 'Siswa', 'table' => 'students', 'icon' => 'users', 'permission' => 'students.view'],
        ['key' => 'class_rooms', 'label' => 'Kelas', 'table' => 'class_rooms', 'icon' => 'home', 'permission' => 'class_rooms.view'],
    ],

    'charts' => [
        ['key' => 'students', 'title' => 'Pendaftaran 6 bulan', 'table' => 'students', 'date_column' => 'created_at', 'months' => 6, 'type' => 'line'],
    ],

    'recent' => [
        'table' => 'students',
        'title_column' => 'name',
        'time_column' => 'created_at',
        'limit' => 5,
    ],

    'quick_actions' => [
        ['label' => 'Tambah siswa', 'href' => '#/students/create', 'icon' => 'plus', 'permission' => 'students.create'],
    ],
];
```

Aturan:

- Hanya `COUNT(*)`, satu query chart, dan beberapa baris terbaru; tidak ada `SELECT *`.
- Nama tabel/kolom divalidasi sebelum masuk SQL.
- Tabel yang belum ada dilewati; dashboard tetap tampil.
- Setiap kartu diperiksa permission pengguna.

## 4. Permission di UI dan server

UI menyembunyikan menu/tombol, tetapi server tetap memutuskan:

```bash
php smile make:permission students.view
php smile make:permission students.create
php smile make:permission students.update
php smile make:permission students.delete
php smile role:grant Admin students.view
```

Route admin hasil generate memakai `Authenticate` + `can:<table>.<aksi>`. Bila permission
belum dibuat, pengguna (selain role `--system`) akan mendapat 403.

## 5. Menambah resource

```bash
php smile bake crud Subject --ui
```

Yang ditambahkan:

- halaman list/form/detail Svelte,
- pola hash route dan menu,
- route API admin + endpoint opsi relasi,
- permission yang harus kamu buat sendiri.

`App.svelte` tidak diedit per resource: rute dan menu digabungkan dengan `import.meta.glob`,
sehingga resource kedua tidak menimpa yang pertama. Setelah generate, **bangun ulang**:

```bash
cd resources/js/admin && npm run build
```

## 6. Menguji panel

1. Login sebagai admin, buka `/admin`.
2. Buka daftar siswa, cari, urutkan, pindah halaman.
3. Tambah data dengan field wajib kosong; amati pesan 422 per kolom.
4. Login sebagai pengguna tanpa permission `students.delete`; tombol hapus tidak muncul.
5. Panggil endpoint hapus lewat curl dengan sesi pengguna itu; server harus menolak 403.

Langkah 5 penting: menyembunyikan tombol bukan keamanan.

## 7. Batasan

- Label dropdown relasi memakai kolom `name`; sesuaikan bila tabelmu berbeda.
- Pilihan relasi dibatasi 200 baris pertama.
- Field `file` memerlukan `StorageServiceProvider` dan konfigurasi `config/storage.php`.
- Belum ada builder drag-and-drop; panel dihasilkan dari schema dan kode yang bisa diubah.

## Latihan

1. Buat dashboard dengan metrik siswa dan kelas.
2. Tambahkan chart pendaftaran 6 bulan.
3. Tambahkan resource `Subject` dan atur permission lihat/tambah.
4. Uji akses 403 lewat curl, bukan hanya lewat tampilan.

## Cek pemahaman

1. Mengapa panel memakai `/admin/api/*`, bukan `/api/*`?
2. Mengapa dashboard hanya memakai agregat, bukan `SELECT *`?
3. Apa yang harus dijalankan ulang setelah `bake --ui`?

**Lanjut:** [10 — Landing page](10-landing-page.md)
