# 04 — Database, model, migration, dan ORM

**Yang dipelajari:** membuat tabel lewat migration, memetakan tabel ke model, dan menyimpan
data tanpa menulis SQL berulang.

**Prasyarat:** modul 02–03, database sudah dibuat.

## 1. Alur kerja database

```text
migration  →  tabel di MySQL
model      →  kelas PHP yang mewakili tabel
ORM        →  cara membaca/menulis baris lewat model
```

Migration adalah **riwayat perubahan struktur**. Setiap perubahan tabel dibuat sebagai file
baru; file lama tidak diedit setelah dijalankan di komputer lain.

## 2. Membuat migration

```bash
php smile make:migration create_class_rooms --create=class_rooms
```

Buka file baru di `database/migrations/`:

```php
<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('class_rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('major', 40)->default('Umum');
            $table->timestamps();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('class_rooms');
    }
};
```

- `up()` dijalankan saat migrate; `down()` saat rollback.
- `id()` membuat primary key auto-increment.
- `timestamps()` membuat `created_at` dan `updated_at`.
- Selalu isi `down()` agar perubahan bisa dibatalkan.

Jalankan:

```bash
php smile migrate
php smile migrate:status
```

Contoh kolom lain:

```php
$table->string('nis', 20)->unique();
$table->integer('age')->default(0);
$table->boolean('active')->default(true);
$table->decimal('balance', 12, 2)->default(0);
$table->text('address')->nullable();
$table->date('birth_date')->nullable();
$table->foreignId('class_room_id')->nullable();
```

## 3. Model

Model adalah kelas kecil yang memberi tahu SmileCore tabel mana yang dipakai dan kolom mana
yang boleh diisi.

```php
<?php

declare(strict_types=1);

namespace App\Models;

use SmileCore\Database\Orm\Model;

final class ClassRoom extends Model
{
    protected string $table = 'class_rooms';

    /** @var list<string> */
    protected array $fillable = ['name', 'major'];

    /** @var array<string, string> */
    protected array $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
```

`fillable` adalah daftar putih kolom untuk `create()`/`update()`. Kolom di luar daftar itu
diabaikan, sehingga input pengguna tidak bisa mengubah kolom sensitif.

## 4. Membaca dan menulis data

```php
use App\Models\ClassRoom;

// semua baris
$rows = ClassRoom::query()->orderBy('name')->get()->toArray();

// satu baris berdasarkan id (null bila tidak ada)
$room = ClassRoom::find(3);

// gagal dengan exception bila tidak ada
$room = ClassRoom::findOrFail(3);

// filter + urut + batas
$rows = ClassRoom::query()
    ->where('major', 'IPA')
    ->orderBy('name', 'asc')
    ->limit(10)
    ->get()
    ->toArray();

// membuat baris baru
$room = ClassRoom::create(['name' => 'X IPA 1', 'major' => 'IPA']);

// memperbarui
$room->update(['name' => 'X IPA 1A']);

// menghapus
$room->delete();

// hitung
$total = ClassRoom::query()->count();
```

Aturan penting:

- `where()` selalu memakai nilai terikat (prepared statement). Jangan menyusun SQL dengan
  menggabungkan string input.
- `update()` dan `delete()` pada query builder menolak berjalan tanpa `where`, agar tidak
  menghapus seluruh tabel karena lupa.
- Panggil `->get()` untuk mengambil banyak baris dan `->first()` untuk satu baris.

## 5. Service: tempat aturan bisnis

Controller sebaiknya tidak berisi query. Buat service:

```php
use SmileCore\Validation\ValidationException;

final class ClassRoomService
{
    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return ClassRoom::query()->orderBy('name')->get()->toArray();
    }

    /** @param array<string, string> $input */
    public function create(array $input): array
    {
        $name = trim($input['name'] ?? '');

        if (mb_strlen($name) < 3) {
            throw ValidationException::withErrors(['name' => ['Nama minimal 3 karakter.']]);
        }

        return ClassRoom::create(['name' => $name, 'major' => $input['major'] ?? 'Umum'])->toArray();
    }
}
```

## 6. Seeder dan factory

Seeder mengisi data awal; factory membuat data palsu untuk pengujian.

```bash
php smile make:seeder ClassRoom
php smile make:factory ClassRoom
```

Seeder sederhana:

```php
final class ClassRoomSeeder
{
    public function run(): void
    {
        ClassRoom::create(['name' => 'X IPA 1', 'major' => 'IPA']);
        ClassRoom::create(['name' => 'X IPS 1', 'major' => 'IPS']);
    }
}
```

Jalankan:

```bash
php smile db:seed --class=Database\Seeders\ClassRoomSeeder
```

Seeder harus aman dijalankan berulang: periksa apakah data sudah ada sebelum menambah.

## 7. Rollback dan reset

```bash
php smile migrate:rollback   # batalkan batch migration terakhir
php smile migrate            # jalankan lagi
php smile migrate:status     # cek mana yang sudah/belum
```

Hati-hati: `rollback` menjalankan `down()`, yang bisa menghapus tabel beserta datanya.
Jangan melakukannya di database produksi tanpa backup.

## Cek pemahaman

1. Mengapa migration tidak boleh diedit setelah dijalankan di komputer lain?
2. Apa fungsi `fillable`?
3. Apa perbedaan `find()` dan `findOrFail()`?

## Latihan

1. Buat tabel `subjects` dengan kolom `name` dan `hours`.
2. Buat model `Subject` dan isi tiga data lewat seeder.
3. Tampilkan semua subject di route `/subjects` menggunakan service sederhana.
4. Jalankan `migrate:rollback`, lalu `migrate` lagi. Apa yang terjadi pada datamu?

**Lanjut:** [05 — Relasi & CRUD dengan Bake](05-relasi-dan-crud-bake.md)
