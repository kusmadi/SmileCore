# Bake

`smilecore/smile` menghasilkan kode dari definisi field: model, controller, service,
migration, factory, CRUD, API resource, relasi, dan halaman UI. Sumber definisi ada
dua — file schema `database/schema/<table>.php` (mis. `students.php`) atau introspeksi
`information_schema` — dan keduanya dipetakan ke bentuk yang sama.

Bake dipakai lewat CLI:

```bash
php smile bake                                  # menu interaktif
php smile bake model Student
php smile bake crud Student
php smile bake crud Student --api
php smile bake crud Student --ui --api
php smile bake scaffold
php smile bake relation Student belongsTo ClassRoom
```

## Rencana dulu, menulis kemudian

`SmileCore\Smile\Bake` **tidak menulis file**. Ia membaca proyek (schema, migration, model
yang sudah ada) lalu mengembalikan `GenerationPlan`; penulisan terjadi lewat
`GenerationPlan::write()`. Pemisahan ini yang membuat `--dry-run` jujur: mode itu hanya
mencetak rencana, bukan menulis lalu menghapus.

```php
use SmileCore\Smile\Bake;
use SmileCore\Smile\SchemaFile;

$fields = SchemaFile::load('database/schema/students.php');
$plan = (new Bake($basePath))->model($fields);

$plan->files();                        // daftar {path, contents, optional}
$plan->isEmpty();                      // true bila tidak ada yang perlu ditulis
$plan->write($basePath, force: false); // WriteResult
```

| Kelas | Peran |
|---|---|
| `Bake` | Membangun rencana untuk setiap mode |
| `Field`, `FieldSet` | Definisi field, cast, aturan validasi, bentuk migration |
| `SchemaFile` | Memuat `database/schema/<table>.php` |
| `Introspector` | Membaca tabel/kolom/PK/FK/index dari database |
| `GenerationPlan` | Rencana file, blok, import, entri array, catatan |
| `PlannedFile` | Satu file yang akan ditulis |
| `Stubs` | Render stub dari `stubs/` |
| `WriteResult` | Hasil penulisan (ditulis, dilewati, dibackup, konflik) |

## Mode

| Mode | Output |
|---|---|
| `model` | Model + factory + `database/schema/<table>.php` + migration (bila belum ada) |
| `controller` | Controller sederhana tanpa service, request, atau entri route |
| `crud` | Model, migration, service, controller, route, view PHP |
| `crud --api` | + controller `app/Http/Api/V1`, API resource, `routes/api.php`, `docs/openapi/<table>.json` |
| `crud --ui` | + halaman Svelte 5 (list/detail/form) memakai Aurora UI |
| `api` | Controller API, API resource, `routes/api.php`, `docs/openapi/<table>.json` |
| `migration` | Migration kosong berisi komentar untuk menambah kolom |
| `relation` | Method relasi pada model yang sudah ada |
| `scaffold` | Pilih tabel dari database, lalu generate CRUD + API untuk tabel itu |

CRUD web (tanpa `--ui`) mencakup search, filter, sort, pagination, validasi, dan empty
state. Varian `--ui` menambahkan loading/error state serta route yang dijaga permission
`can:<table>.*`.

## Definisi field

```php
return [
    'table' => 'students',
    'model' => 'Student',
    'timestamps' => true,
    'fields' => [
        'name' => ['type' => 'string', 'length' => 150, 'required' => true, 'index' => true],
        'nis' => ['type' => 'string', 'length' => 20, 'unique' => true],
        'class_room_id' => [
            'type' => 'foreignId',
            'references' => 'class_rooms.id',
            'onDelete' => 'cascade',
        ],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive'], 'default' => 'active'],
    ],
];
```

Tipe field menentukan bentuk migration, cast model, dan aturan validasi. `references`
dipakai untuk mengisi dropdown relasi **dan** untuk menulis constraint foreign key di
migration. `enum` memakai daftar `values`.

## Foreign key dan onDelete

Field yang punya `references` menghasilkan constraint di migration, ditulis setelah semua
kolom:

```php
$table->foreign('class_room_id')->references('id')->on('class_rooms')->onDelete('cascade');
```

`onDelete` menerima `cascade`, `restrict`, `set null`, `no action`, atau `set default`.
Tanpa `onDelete`, MySQL memakai `restrict`. Nilai yang tidak dikenal, atau `onDelete` tanpa
`references`, ditolak sebelum satu file pun ditulis.

`foreignId` sudah membuat index pada kolomnya, jadi constraint tidak menambah index kedua.

Yang harus diperhatikan:

- Buat tabel induk lebih dulu. Bake tidak mengurutkan migration; nama file memakai waktu
  generate.
- `down()` menjalankan `drop table`, jadi tabel anak harus dihapus lebih dulu bila masih
  mereferensikan tabel induk.
- `set null` membutuhkan kolom `nullable`.

## Proteksi file developer

1. Sebelum menulis, hash file dibandingkan dengan `bake.lock`.
2. File hasil generate yang sudah diubah developer → pilihan
   `[s]kip / [b]ackup+diff / [a]bort`, default abort.
3. File buatan developer yang bukan hasil generate tidak pernah ditimpa.
4. `--force` tetap membuat backup `.bak` bertimestamp.
5. File besar seperti `routes/web.php` tidak di-merge otomatis; Bake menyisipkan blok
   bertanda `// @bake:students` agar bisa diperbarui atau dihapus secara idempoten.

## Alur kerja yang disarankan

```bash
# 1. tulis schema (atau pakai tabel yang sudah ada)
#    database/schema/students.php
php smile bake crud Student --api
php smile migrate
php smile route:list
```

Untuk alur end-to-end (generate → migrate → CRUD berjalan), contohnya ada di
`examples/DataSiswa` dan tutorial Data Siswa.

## Batasan

- Bake tidak menjalankan migration atau seeder; ia hanya menghasilkan file.
- Perubahan schema setelah generate tidak otomatis memperbarui file yang sudah diubah
  developer — konflik harus diselesaikan manual.
- View PHP hasil `crud` adalah halaman server-rendered sederhana; varian `--ui`
  membutuhkan build frontend (lihat [Frontend Aurora](frontend.md)).

## Test dan referensi

```bash
SMILE_TEST_DB_PASSWORD=root vendor/bin/phpunit tests/Integration/BakeGeneratorTest.php tests/Integration/BakeCrudTest.php
```

`BakeGeneratorTest` menguji setiap mode dan `--dry-run`; `BakeCrudTest` menguji alur
generate → migrate → CRUD berjalan.

- [CLI](cli.md) — `smile bake` dan exit code.
- [API PHP publik](api-php.md) — signature kelas Bake.
- [Blueprint](architecture/blueprint.md) — spesifikasi lengkap (§8).
