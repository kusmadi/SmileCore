# 03 — Routing dan controller

**Yang dipelajari:** menghubungkan URL ke kode, membaca parameter, memberi nama route, dan
menulis controller yang tipis.

**Prasyarat:** modul 02, proyek sudah berjalan.

## 1. Route pertama

Buka `routes/web.php`:

```php
<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use SmileCore\Routing\Router;

return function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'])->name('home');
};
```

Artinya: permintaan `GET /` dijalankan oleh method `index` pada `HomeController`, dan route
itu punya nama `home`.

Tambahkan route baru:

```php
$router->get('/halo', static function (): string {
    return 'Halo dari SmileCore!';
})->name('halo');
```

Buka `http://127.0.0.1:8000/halo`. Route boleh mengembalikan string, tetapi aplikasi nyata
memakai controller agar rapi.

## 2. Method HTTP

| Method | Dipakai untuk | Contoh |
|---|---|---|
| GET | Menampilkan halaman | melihat daftar siswa |
| POST | Mengirim/mengubah data | menyimpan siswa baru |
| PUT/PATCH | Memperbarui data (API) | mengubah nama siswa |
| DELETE | Menghapus data (API) | menghapus siswa |

```php
$router->post('/tamu', [GuestbookController::class, 'store'])->name('guestbook.store');
```

Form HTML hanya mendukung GET dan POST. Untuk update/delete di web, gunakan POST dengan URL
khusus (contoh Buku Tamu: `POST /tamu/{id}/delete`).

## 3. Parameter dan constraint

```php
$router->get('/siswa/{id}', [StudentController::class, 'show'])
    ->where('id', '\d+')
    ->name('students.show');
```

- `{id}` menjadi argumen `$id` di controller.
- `where('id', '\d+')` memastikan hanya angka. URL `/siswa/abc` menghasilkan 404, bukan
  error database.
- Selalu batasi tipe parameter yang masuk.

## 4. Grup dan prefix

```php
$router->group(['prefix' => '/admin', 'middleware' => [Authenticate::class]], function (Router $router): void {
    $router->get('/siswa', [AdminStudentController::class, 'index'])->name('admin.students.index');
});
```

Semua route di dalam grup mendapat awalan `/admin` dan middleware login. Nama route sebaiknya
juga diberi awalan (`admin.`) agar mudah dicari.

## 5. Controller

Controller adalah kelas biasa. Dependency (service, view, CSRF) disuntikkan lewat
constructor.

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Guestbook;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Http\Response;

final class GuestbookController
{
    public function __construct(private readonly Guestbook $guestbook)
    {
    }

    public function index(): ResponseInterface
    {
        return Response::html('<h1>Buku Tamu</h1>');
    }

    public function store(ServerRequestInterface $request): ResponseInterface
    {
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];

        $name = is_string($body['name'] ?? null) ? $body['name'] : '';
        $this->guestbook->add($name, 'Pesan contoh');

        return Response::redirect('/tamu', 303);
    }
}
```

Aturan praktis:

1. Controller **tidak** berisi query SQL panjang; pindahkan ke service atau model.
2. Controller memvalidasi bentuk input, lalu memanggil service.
3. Controller mengembalikan response: HTML, JSON, redirect, atau 404.
4. Setelah POST berhasil, **redirect** (pola POST–Redirect–GET) agar refresh tidak
   mengirim ulang data.

## 6. Response yang tersedia

```php
use SmileCore\Http\Response;

Response::html($html);                       // 200 text/html
Response::json(['data' => $rows]);           // 200 application/json
Response::redirect('/tamu', 303);            // redirect
Response::noContent();                       // 204
Response::text('OK');                        // text/plain
```

## 7. Membaca input

```php
$body = $request->getParsedBody();           // form-urlencoded / multipart
$body = is_array($body) ? $body : [];

$name = is_string($body['name'] ?? null) ? trim($body['name']) : '';

$query = $request->getQueryParams();         // ?q=budi
$id = (string) ($request->getAttribute('id') ?? '');
```

Jangan pernah memakai `$_POST` langsung. Memakai objek request membuat kode bisa diuji
tanpa server.

## 8. Melihat semua route

```bash
php smile route:list
```

Perintah ini menampilkan method, path, nama, dan middleware. Biasakan memeriksanya setelah
menambah route: route yang tidak muncul berarti file route belum dimuat di `config/http.php`.

## 9. Latihan terarah

Buat halaman `/tentang` yang menampilkan nama aplikasi dari config:

```php
$router->get('/tentang', static function (\SmileCore\Foundation\Application $app): string {
    return '<h1>Tentang ' . htmlspecialchars((string) $app->config('app.name'), ENT_QUOTES, 'UTF-8') . '</h1>';
})->name('about');
```

Perhatikan `htmlspecialchars`. Di view, SmileCore menyediakan `$this->e()` agar tidak perlu
menulisnya berulang.

## Cek pemahaman

1. Apa akibatnya jika parameter `{id}` tidak diberi constraint?
2. Mengapa setelah POST kita melakukan redirect?
3. Di mana middleware login dipasang untuk sekelompok route?

## Latihan

1. Tambahkan route `GET /waktu` yang menampilkan tanggal hari ini.
2. Tambahkan route `GET /siswa/{id}` dengan constraint angka yang mengembalikan 404 bila
   `id` bukan angka.
3. Pindahkan logika route `/tentang` ke controller `AboutController`.

**Lanjut:** [04 — Database, model, migration](04-database-model-migration.md)
