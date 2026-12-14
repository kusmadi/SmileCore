# 05 — Relasi dan CRUD dengan Bake

**Yang dipelajari:** menghubungkan dua tabel, lalu menghasilkan CRUD lengkap dari satu
definisi schema.

**Prasyarat:** modul 04, tabel dan model dasar sudah bisa dibuat.

## 1. Relasi satu-ke-banyak

Contoh: satu kelas punya banyak siswa.

Tabel `students` menyimpan `class_room_id`:

```php
$table->foreignId('class_room_id')->nullable();
```

Model `ClassRoom`:

```php
public function students(): \SmileCore\Database\Orm\Relations\HasMany
{
    return $this->hasMany(Student::class, 'class_room_id');
}
```

Model `Student`:

```php
public function classRoom(): \SmileCore\Database\Orm\Relations\BelongsTo
{
    return $this->belongsTo(ClassRoom::class, 'class_room_id');
}
```

Memakai relasi (akses lewat properti, bukan memanggil `get()` pada objek relasi):

```php
$room = ClassRoom::findOrFail(1);
$students = $room->students->toArray();      // Collection

$student = Student::findOrFail(7);
$room = $student->classRoom;                 // ?ClassRoom

// Muat banyak induk sekaligus: satu query untuk semua relasi (hindari N+1)
$rooms = ClassRoom::query()->with('students')->get();

foreach ($rooms as $item) {
    $jumlah = count($item->students);
}
```

Akses relasi secara malas (lazy) pada model yang sudah ada bisa dilarang dengan
`Model::preventLazyLoading()` di provider; gunakan `with()` agar tetap efisien.

Nama foreign key boleh dihilangkan bila mengikuti konvensi: `class_room_id` untuk
`ClassRoom`, `student_id` untuk `Student`.

## 2. Kapan memakai relasi, kapan query biasa

| Kebutuhan | Cara |
|---|---|
| Satu induk, banyak anak | `hasMany` |
| Anak butuh induknya | `belongsTo` |
| Satu anak satu induk | `hasOne` |
| Laporan gabungan rumit | query builder `Connection::table()` |

Relasi cocok untuk tampilan detail. Untuk laporan dengan agregasi (SUM, COUNT, GROUP BY),
tulis query eksplisit agar jelas dan mudah diukur.

## 3. Kenalan dengan `bake`

`bake` membaca definisi field dari `database/schema/<tabel>.php`, lalu menghasilkan:

- model, migration, service validasi,
- controller web + view (list, detail, form tambah/ubah),
- route web dan (dengan `--api`) controller API + resource + stub OpenAPI.

```bash
php smile bake crud Student
php smile bake crud Student --api
php smile bake crud Student --api --dry-run
```

`--dry-run` mencetak rencana file tanpa menulis apa pun. Biasakan memakainya dulu.

## 4. Mendefinisikan schema

Jalankan `bake crud Student`; bila `database/schema/students.php` belum ada, generator
membuat file schema dengan field default. Buka dan sesuaikan:

```php
<?php

declare(strict_types=1);

return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'name' => ['type' => 'string', 'length' => 80, 'required' => true, 'index' => true],
        'nis' => ['type' => 'string', 'length' => 20, 'required' => true, 'unique' => true],
        'gender' => ['type' => 'enum', 'values' => ['L', 'P'], 'required' => true],
        'class_room_id' => ['type' => 'foreignId', 'references' => 'class_rooms.id', 'nullable' => true],
    ],
];
```

Arti beberapa kunci:

| Kunci | Efek |
|---|---|
| `required` | validasi wajib + atribut form |
| `unique` | validasi unik (422) + constraint unik di database |
| `length` | panjang kolom string / presisi decimal |
| `values` | pilihan `enum` (validasi `in:`) |
| `references` | dropdown relasi di form dan endpoint opsi |
| `index` | indeks database (membantu sort/filter) |

Pencarian memakai kolom string pertama (di sini `name`); filter memakai kolom `enum`
(di sini `gender`). Tidak ada kunci `searchable`/`filterable` terpisah.

Setelah schema berubah, jalankan ulang `bake`. File yang sudah ada **tidak** ditimpa; gunakan
`--force` bila memang ingin menimpa (file lama disimpan sebagai `.bak`).

## 5. Hasil yang bisa langsung dipakai

```bash
php smile migrate            # tabel students
php smile db:seed            # data contoh (bila seeder dibuat)
php smile serve
```

Buka `/students`. Yang tersedia:

- daftar dengan pencarian, filter, sort, dan pagination;
- form tambah/ubah dengan validasi;
- detail dan hapus;
- `/api/v1/students` (bila `--api`).

Validasi yang gagal menghasilkan 422 dan pesan per kolom, bukan halaman error.

## 6. Menambah relasi dengan `bake`

```bash
php smile bake relation Student belongsTo ClassRoom
php smile bake relation ClassRoom hasMany Student
```

Perintah ini menambahkan method relasi ke model tanpa menimpa method lain.

## 7. Kapan tidak memakai generator

Generator mempercepat CRUD standar. Tetap tulis manual bila:

- alur bisnis punya banyak langkah (pendaftaran, pembayaran),
- data tidak boleh diubah sembarang (audit, approval),
- tampilan sangat khusus.

Generator menghasilkan kode yang bisa kamu baca dan ubah. Ia bukan kotak hitam.

## 8. Latihan

1. Buat tabel `class_rooms` (modul 04).
2. Jalankan `bake crud Student --api`.
3. Tambahkan `class_room_id` ber-`references` ke `class_rooms`, jalankan ulang `bake`.
4. Migrate, buka `/students`, buat dua siswa dengan kelas berbeda.
5. Uji API: `curl http://127.0.0.1:8000/api/v1/students`.
6. Sengaja kirim data tidak valid dan amati respons 422.

## Cek pemahaman

1. Apa yang dibaca `bake` sebelum menghasilkan kode?
2. Mengapa file hasil generate tidak langsung ditimpa?
3. Kapan relasi lebih baik daripada query manual?

**Lanjut:** [06 — Autentikasi & otorisasi](06-autentikasi-dan-otorisasi.md)
