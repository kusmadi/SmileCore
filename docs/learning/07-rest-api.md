# 07 — REST API

**Yang dipelajari:** membuat endpoint JSON yang stabil, memakai pagination/filter, dan
mengamankan API dengan token.

**Prasyarat:** modul 04–06.

## 1. Kapan memakai API

API dipakai bila data dibaca aplikasi lain: aplikasi mobile, dashboard Svelte, atau sistem
sekolah lain. Halaman web biasa tetap memakai HTML.

| Kebutuhan | Pilihan |
|---|---|
| Halaman untuk manusia | View PHP |
| Data untuk aplikasi lain | JSON API |
| Form admin Svelte | `/admin/api/*` (sesi + CSRF) |

## 2. Versi API

`config/api.php` menentukan versi dan file route:

```php
return [
    'default_version' => 'v1',
    'versions' => [
        'v1' => ['routes' => ['routes/api.php']],
    ],
    'middleware' => ['throttle'],
];
```

Route di `routes/api.php` ditulis **tanpa** prefix versi; hasilnya `/api/v1/...`.
Menambah v2 berarti file route baru, sehingga klien v1 tidak rusak.

## 3. Controller API

```php
<?php

declare(strict_types=1);

namespace App\Http\Api\V1;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Api\ApiException;
use SmileCore\Api\ApiRequest;
use SmileCore\Api\ApiResponse;
use SmileCore\Api\ListQuery;
use SmileCore\Database\Connection\Connection;
use SmileCore\Validation\ValidationException;

final class StudentController
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $list = ListQuery::fromRequest($request, [
            'sortable' => ['name', 'nis', 'created_at'],
            'filterable' => ['status'],
            'searchable' => ['name', 'nis'],
            'default_sort' => '-created_at',
            'per_page' => 15,
            'max_per_page' => 50,
        ]);

        $page = $list->paginate($this->db->table('students'));

        return ApiResponse::paginated($page, static fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'status' => $row['status'],
        ], $list->meta($page));
    }

    public function show(string $id): ResponseInterface
    {
        $row = $this->db->table('students')->where('id', (int) $id)->first();

        if ($row === null) {
            throw ApiException::notFound('Siswa tidak ditemukan.');
        }

        return ApiResponse::data($row);
    }

    public function store(ServerRequestInterface $request): ResponseInterface
    {
        $input = ApiRequest::json($request);

        if (!isset($input['name']) || !is_string($input['name']) || trim($input['name']) === '') {
            throw ValidationException::withErrors(['name' => ['Nama wajib diisi.']]);
        }

        $id = $this->db->table('students')->insertGetId(['name' => trim($input['name'])]);

        return ApiResponse::created(
            ['id' => $id, 'name' => trim($input['name'])],
            '/api/v1/students/' . $id,
        );
    }
}
```

Bentuk respons:

```json
{ "data": { "id": 1, "name": "Budi" } }
```

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Data yang dikirim tidak valid.",
    "details": { "name": ["Nama wajib diisi."] },
    "request_id": "6e1fee0ecb3e4fcb"
  }
}
```

Satu bentuk error untuk semua status membuat klien mudah menangani kegagalan. `request_id`
juga ada di header `X-Request-ID`, sehingga laporan pengguna bisa dicocokkan dengan log.

## 4. Query daftar

| Parameter | Contoh | Aturan |
|---|---|---|
| `page` | `?page=2` | ≥ 1 |
| `per_page` | `?per_page=25` | 1–`max_per_page` |
| `sort` | `?sort=name,-created_at` | hanya kolom `sortable` |
| `filter` | `?filter[status]=active` | hanya kolom `filterable` |
| `q` | `?q=budi` | hanya kolom `searchable` |

Kolom yang tidak diizinkan menghasilkan **400**, bukan diabaikan diam-diam. Nilai selalu
di-bind; hanya nama kolom dari allowlist yang masuk SQL.

## 5. OpenAPI

```bash
php smile api:docs --output=public/openapi.json
php smile api:docs --output=public/openapi.json --check   # untuk CI
```

Dokumen dibuat dari route yang benar-benar terdaftar, jadi tidak bisa melenceng dari kode.
`--check` keluar dengan kode 1 bila dokumen berbeda dari kode.

## 6. API dengan token

Endpoint API untuk aplikasi mobile memakai Bearer token, bukan cookie:

```bash
php smile api:token budi@example.test --abilities=students.read --days=90
```

Token ditampilkan **sekali**. Simpan di tempat aman aplikasi klien; jangan di kode sumber.

```php
$router->get('/students', [StudentController::class, 'index'])
    ->middleware('auth.api:students.read', 'throttle.api');
```

- `auth.api` memeriksa token; `auth.api:students.read` juga memeriksa ability.
- `throttle.api` membatasi 120 request/menit per token (bisa diatur).
- Request dengan `Authorization: Bearer ...` tidak memakai cookie, sehingga tidak terkena
  CSRF; request ber-cookie tetap wajib CSRF.

## 7. Mencoba dengan curl

```bash
curl -s http://127.0.0.1:8000/api/v1/students | head

curl -s "http://127.0.0.1:8000/api/v1/students?q=budi&sort=name&per_page=5"

curl -s -X POST http://127.0.0.1:8000/api/v1/students \
  -H 'Content-Type: application/json' \
  -d '{"name":"Sari"}'

curl -s http://127.0.0.1:8000/api/v1/students \
  -H 'Authorization: Bearer TOKEN_DI_SINI'
```

## 8. Kesalahan umum

| Gejala | Penyebab |
|---|---|
| 419 saat POST | memakai cookie tanpa `X-CSRF-TOKEN` |
| 401 | token salah/kadaluarsa/ability kurang |
| 400 `invalid_sort` | kolom tidak ada di `sortable` |
| 422 | validasi gagal; baca `details` |
| 429 | melewati rate limit; tunggu atau naikkan kuota |

## Latihan

1. Buat endpoint `/api/v1/subjects` dengan `ListQuery` (sortable `name`).
2. Tambahkan `POST` dengan validasi dan respons 201 + header `Location`.
3. Buat token dengan ability `subjects.read`, uji dengan dan tanpa token.
4. Jalankan `api:docs --check` dan pastikan exit code 1 setelah route berubah.

## Cek pemahaman

1. Mengapa API memakai path `/api/v1`, bukan `/api`?
2. Mengapa nama kolom sort/filter harus memakai allowlist?
3. Apa bedanya autentikasi token dan sesi cookie?

**Lanjut:** [08 — Frontend Svelte & Aurora](08-frontend-svelte-aurora.md)
