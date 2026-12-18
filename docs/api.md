# REST API & OpenAPI

Panduan lapisan API PHASE 9. Backend tetap dapat dipakai tanpa frontend Svelte; API ini
membuat kontrak JSON yang stabil untuk aplikasi terpisah maupun SPA admin.

Keputusan terkait: [ADR-0012](architecture/adr/0012-api-integration-baseline.md).

## 1. Versi dan pendaftaran route

Setiap versi mendapat prefix `/api/<versi>`. File route mendaftarkan path **tanpa** prefix,
jadi controller yang sama bisa melayani v1 dan v2 dari file berbeda.

```php
// config/api.php
return [
    'default_version' => 'v1',
    'versions' => [
        'v1' => ['routes' => ['routes/api.php']],
        // 'v2' => ['routes' => ['routes/api-v2.php']],
    ],
    'middleware' => ['throttle'],
];
```

```php
// routes/api.php
use Psr\Http\Message\ResponseInterface;
use SmileCore\Api\ApiResponse;
use SmileCore\Routing\Router;

return function (Router $router): void {
    $router->get('/students', [StudentController::class, 'index'])->name('students.index');
    $router->get('/students/{id}', [StudentController::class, 'show'])
        ->where('id', '\d+')
        ->name('students.show');
};
```

Hasilnya: `GET /api/v1/students` dan `GET /api/v1/students/{id}`. Nama route otomatis
berprefix `api.v1.`.

`ApiServiceProvider` menambahkan middleware versi ke setiap grup. Respons selalu membawa
`X-API-Version`. Versi yang ditandai `deprecated` juga mengirim `Deprecation: true` dan
`Sunset` bila tanggalnya diisi:

```php
'v0' => [
    'routes' => ['routes/api-v0.php'],
    'deprecated' => true,
    'sunset' => 'Wed, 31 Dec 2027 23:59:59 GMT',
],
```

## 2. Format respons

Sukses:

```json
{ "data": { "id": 1, "name": "Budi" } }
```

Daftar dengan paginasi (meta tambahan dari `ListQuery` ikut disertakan):

```json
{
  "data": [{ "id": 1, "name": "Budi" }],
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 1,
      "last_page": 1,
      "from": 1,
      "to": 1
    },
    "sort": ["-created_at"],
    "filters": { "status": "active" },
    "search": "budi"
  }
}
```

Gagal — satu bentuk untuk 4xx/5xx:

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

`request_id` juga dikirim di header `X-Request-ID` (dari middleware `RequestId`), sehingga
laporan pengguna bisa dicocokkan dengan log server. Stack trace tidak pernah dikirim saat
`APP_DEBUG=false`; detail hanya muncul di mode debug.

Kode error bawaan:

| Status | `code` | Muncul saat |
|---|---|---|
| 400 | `invalid_json`, `invalid_query_parameter`, `invalid_sort`, `invalid_filter`, `invalid_search` | Body/parameter tidak valid |
| 401 | `unauthorized` | Middleware autentikasi menolak |
| 403 | `forbidden` | Otorisasi menolak |
| 404 | `not_found` | Route/resource tidak ada |
| 405 | `method_not_allowed` | Method salah (header `Allow` disertakan) |
| 413 | `payload_too_large` | Body melebihi `security.max_body_bytes` |
| 422 | `validation_failed` | `ValidationException` |
| 429 | `too_many_requests` | `throttle` |
| 500 | `http_error` | Exception tak tertangani (pesan aman) |

Kode khusus aplikasi memakai `ApiException`:

```php
throw new ApiException('seat_taken', 'Kursi sudah dipesan.', 409, ['seat' => 'A1']);
```

## 3. Controller

```php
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
            'filterable' => ['status', 'class_room'],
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

- `ApiRequest::json()` menolak JSON rusak dengan `invalid_json` (400) dan menerima body kosong.
- `ApiResponse::created()` mengirim 201 dan header `Location`.
- `ApiResponse::noContent()` untuk DELETE.
- `ValidationException` otomatis menjadi 422 dengan envelope yang sama, baik untuk API
  maupun halaman web (di web: halaman 422).

## 4. Paginasi, filter, sort, pencarian

| Parameter | Contoh | Aturan |
|---|---|---|
| `page` | `?page=2` | ≥ 1, default 1 |
| `per_page` | `?per_page=25` | 1–`max_per_page` (default 25, batas atas 100) |
| `sort` | `?sort=name,-created_at` | maksimal 3 kolom; `-` = desc; hanya `sortable` |
| `filter` | `?filter[status]=active` | hanya `filterable`; `a,b` atau `filter[x][]=` = IN |
| `q` | `?q=budi` | hanya `searchable`, ≤ 100 karakter |

Kolom yang tidak dideklarasikan menghasilkan 400 (`invalid_sort`/`invalid_filter`), bukan
diabaikan diam-diam. Nilai selalu di-bind; hanya nama kolom dari allowlist yang masuk SQL.
Pencarian dibungkus tanda kurung (`whereAny`), sehingga `OR` pencarian tidak membatalkan
filter `AND`.

Nilai pencarian di-escape untuk `%` dan `_`, jadi `q=50%` dicari secara literal.

## 5. OpenAPI

Dokumen dibuat dari route yang benar-benar terdaftar, sehingga tidak bisa melenceng dari kode. File
kanonis ada di [`openapi.json`](./openapi.json) dan diperiksa CI lewat
`bash tools/check-openapi.sh`:

```bash
php smile api:docs --output=docs/openapi.json
php smile api:docs --api-version=v1 --output=docs/openapi.json
php smile api:docs --output=docs/openapi.json --check   # CI: exit 1 bila beda
```

Tanpa `--output`, JSON dicetak ke stdout. `--check` tidak menulis apa pun; cocok untuk CI.

Yang dihasilkan:

- `paths` + method, `operationId` dari nama route (`students.index` → `students_index`),
  tag dari segmen resource (`students`).
- Parameter path bertipe `integer` bila route memakai `where('id', '\d+')`.
- Parameter query standar untuk GET daftar (`page`, `per_page`, `sort`, `q`, `filter`).
- Respons standar (200/201/204, 400, 404, 422, 401/403 bila `security` diisi, 429 bila
  `throttle` aktif).
- Schema `Error`, ditambah `api.openapi.schemas` milik aplikasi (dan
  `api.openapi.security_schemes` untuk skema keamanan seperti `bearerAuth`).

Menimpa/memperkaya satu operasi:

```php
'openapi' => [
    'title' => 'Sekolah API',
    'version' => '1.2.0',
    'operations' => [
        'GET /api/v1/students' => [
            'summary' => 'Daftar siswa',
            'description' => 'Mendukung filter status dan pencarian nama/NIS.',
        ],
    ],
],
```

Dokumen ini **tidak** menebak schema resource dari database. Tambahkan schema yang sudah
Anda miliki (mis. hasil `bake crud --api` di `docs/openapi/<table>.json`) ke
`openapi.schemas`, atau tulis operasi sendiri lewat `operations`.

## 6. Middleware dan keamanan

`api.middleware` dijalankan setelah middleware versi, untuk semua route API. Default
skeleton: `['throttle']` (60 request/menit per IP, memakai `RateLimiter` + cache).

- **CSRF tetap aktif untuk request ber-cookie.** Pemanggil same-origin mengirim
  `X-CSRF-TOKEN`; client Aurora melakukannya otomatis. Request yang membawa
  `Authorization: Bearer ...` otomatis melewati CSRF karena browser tidak mengirim header
  itu sendiri (lihat bagian 7).
- **Autentikasi token** lewat `smilecore/auth`: middleware `auth.api` per route, atau
  `['throttle', 'auth.api', 'throttle.api']` di `api.middleware` bila seluruh API hanya
  untuk pemanggil ber-token (bagian 7). Token opaque disimpan sebagai hash SHA-256.
- **Rate limit per token** (`throttle.api`) memakai kuota bersama semua endpoint, terpisah
  dari `throttle` per IP+path.
- CORS tertutup secara default (`security.cors.allowed_origins`); daftarkan origin frontend
  terpisah secara eksplisit.
- Jangan mengembalikan kolom internal (password hash, token, kolom audit) dari controller;
  `ApiResponse` tidak memfilter apa pun.

## 7. Autentikasi token API

Frontend terpisah (SPA, mobile, layanan lain) dapat memakai `/api/v1` tanpa cookie sesi
dengan Bearer token. Fitur ini berasal dari `smilecore/auth`; jalankan
`php smile auth:install` lebih dulu agar tabel `api_tokens` dan `AuthServiceProvider`
tersedia. Aplikasi yang sudah memasang auth sebelum rilis ini perlu menambahkan migration
`api_tokens` (lihat stub `packages/auth/stubs/migration.php`) lalu `php smile migrate`.

```bash
php smile api:token budi@example.test --name="Mobile app" --abilities=students.read,students.write --days=90
```

Perintah mencetak token `smile_<64 hex>` **satu kali**; database hanya menyimpan SHA-256-nya.
`--abilities` default `*` (semua), `--days` opsional (tanpa opsi = tanpa kedaluwarsa).

Lindungi route dengan middleware `auth.api`:

```php
$router->get('/students', [StudentController::class, 'index'])
    ->middleware('auth.api:students.read');
```

- Tanpa header atau token salah/kedaluwarsa → 401 `unauthorized` +
  `WWW-Authenticate: Bearer`.
- Ability tidak cocok → 403 `forbidden`.
- Pengguna token tidak aktif → 401.
- Request Bearer melewati CSRF; endpoint yang masih memakai cookie sesi tetap wajib CSRF.
- `last_used_at` ditulis paling sering sekali per 60 detik per token
  (`auth.tokens.touch_interval`), jadi request API biasa tidak menambah satu UPDATE.

### Rate limit per token

`throttle.api` (dari `smilecore/auth`) membatasi request per token: default **120 request
per menit** (`auth.tokens.rate_limit`, `auth.tokens.rate_limit_window`). Kuota dipakai
bersama oleh semua endpoint, jadi menyebar request ke path lain tidak menambah jatah.
Middleware ini membaca token, jadi harus dijalankan setelah `auth.api` — baik per route:

```php
$router->get('/students', [StudentController::class, 'index'])
    ->middleware('auth.api:students.read', 'throttle.api');
```

maupun untuk seluruh API:

```php
// config/api.php
'middleware' => ['throttle', 'auth.api', 'throttle.api'],
```

Batas habis → 429 dengan envelope `too_many_requests` dan header `Retry-After`,
`X-RateLimit-Limit`, `X-RateLimit-Remaining`; respons sukses membawa dua header
`X-RateLimit-*` terakhir.

`throttle.api` memakai cache aplikasi seperti `throttle`, jadi `CacheServiceProvider` +
`config/cache.php` harus terdaftar (skeleton sudah melakukannya). Driver `array` hanya untuk
test: hitungannya tidak bertahan antar-proses, sehingga tiap request mendapat kuota baru.

Controller membaca pengguna dan token dari request:

```php
use SmileCore\Auth\Api\ApiToken;

$user = $request->getAttribute(ApiToken::USER_ATTRIBUTE);
$token = $request->getAttribute(ApiToken::ATTRIBUTE);
```

Lihat token milik pengguna — ID, nama, ability, kedaluwarsa, dan pemakaian terakhir:

```bash
php smile api:token:list budi@example.test
```

Tambahkan `--json` untuk skrip; bentuknya array objek `id`, `name`, `abilities`,
`expires_at`, dan `last_used_at` (null bila belum dipakai atau tanpa kedaluwarsa):

```bash
php smile api:token:list budi@example.test --json
```

```json
[
  {
    "id": 12,
    "name": "Mobile app",
    "abilities": ["students.read"],
    "expires_at": "2027-02-27 10:00:00",
    "last_used_at": null
  }
]
```

Daftar hanya berisi token milik email itu, dan token plaintext tidak pernah ditampilkan.

Cabut token lewat CLI dengan ID dari daftar itu:

```bash
php smile api:token:revoke budi@example.test 12
```

Pencabutan dibatasi pada pemilik, jadi email yang salah tidak dapat menghapus token
pengguna lain; token yang tidak ada atau bukan milik email itu dijawab dengan exit code 1.
Dari kode gunakan `SmileCore\Auth\Api\ApiTokenStore::revoke($id, $userId)`. Token juga dapat
dibuat langsung dari kode dengan `$store->issue($userId, $name, $abilities, $expiresInDays)`.

Agar OpenAPI menyatakan skema keamanan Bearer:

```php
'openapi' => [
    'security' => [['bearerAuth' => []]],
    'security_schemes' => [
        'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer'],
    ],
],
```

## 8. Batasan

- Validator tersedia lewat `SmileCore\Validation\Validator` dan `FormRequest`;
  `ValidationException` membawa error per kolom untuk respons 422.
- Login OAuth Google/GitHub tersedia lewat `config/auth.php` bagian `oauth` (lihat
  [auth.md](auth.md)). Belum ada rate limit per pengguna (yang tersedia per token),
  JSON:API, atau UI dokumentasi (Swagger UI).
- OpenAPI dihasilkan dari route, bukan dari anotasi controller.
