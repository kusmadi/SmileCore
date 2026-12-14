# Tutorial — Buku Tamu

Kamu akan menjalankan aplikasi Buku Tamu yang sudah ada di skeleton, lalu mengubahnya
sendiri. Hasil akhir: form tamu yang menyimpan data ke MySQL, menampilkan daftar, dan bisa
menghapus entri.

**Waktu:** sekitar 60 menit. **Level:** pemula.

## Yang dipelajari

- alur route → controller → service → model → view,
- migration dan seeder,
- form POST dengan CSRF,
- validasi di server,
- escape output.

## 1. Siapkan proyek

Dari root SmileCore:

```bash
php packages/cli/bin/smile new bukutamu
cd bukutamu
```

Buat database `bukutamu`, lalu isi `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bukutamu
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan:

```bash
php smile doctor
php smile migrate
php smile db:seed
php smile serve
```

Buka `http://127.0.0.1:8000/tamu`. Kamu akan melihat dua entri contoh. Kirim satu pesan
baru, lalu hapus. Semua sudah berjalan — sekarang kita pelajari mengapa.

## 2. Route

`routes/web.php`:

```php
$router->get('/tamu', [GuestbookController::class, 'index'])->name('guestbook.index');
$router->post('/tamu', [GuestbookController::class, 'store'])->name('guestbook.store');
$router->post('/tamu/{id}/delete', [GuestbookController::class, 'destroy'])
    ->where('id', '\d+')
    ->name('guestbook.destroy');
```

- GET menampilkan halaman.
- POST menyimpan.
- POST dengan `/delete` menghapus (form HTML tidak bisa DELETE).
- `where('id', '\d+')` mencegah id aneh masuk.

Cek dengan `php smile route:list`.

## 3. Controller

`app/Controllers/GuestbookController.php`:

```php
public function index(Session $session): ResponseInterface
{
    return $this->render($session);
}

public function store(ServerRequestInterface $request, Session $session): ResponseInterface
{
    $body = $request->getParsedBody();
    $body = is_array($body) ? $body : [];

    $name = is_string($body['name'] ?? null) ? $body['name'] : '';
    $message = is_string($body['message'] ?? null) ? $body['message'] : '';

    try {
        $this->guestbook->add($name, $message);
    } catch (ValidationException $exception) {
        return $this->render($session, [
            'errors' => $exception->errors,
            'old' => ['name' => $name, 'message' => $message],
        ], 422);
    }

    return Response::redirect('/tamu', 303);
}
```

Perhatikan:

1. Input dibaca dari objek request, bukan `$_POST`.
2. Validasi dilakukan service; controller hanya menangani hasilnya.
3. Saat gagal, form ditampilkan lagi dengan pesan dan isi sebelumnya, status 422.
4. Saat berhasil, redirect 303 agar refresh tidak mengirim ulang.

## 4. Service dan validasi

`app/Services/Guestbook.php` memeriksa panjang nama dan pesan:

```php
if (mb_strlen($name) < 2) {
    $errors['name'] = 'Nama minimal 2 karakter.';
}

if (mb_strlen($message) < 5) {
    $errors['message'] = 'Pesan minimal 5 karakter.';
}

if ($errors !== []) {
    throw new ValidationException($errors);
}
```

Coba kirim nama satu huruf. Kamu akan melihat pesan error dan data lain tetap aman.

## 5. Model dan migration

`database/migrations/2026_11_28_000001_create_guestbook_entries.php` membuat tabel:

```php
$schema->create('guestbook_entries', function (Blueprint $table): void {
    $table->id();
    $table->string('name', 80);
    $table->string('message', 500);
    $table->timestamps();
});
```

`app/Models/GuestbookEntry.php` menentukan tabel dan kolom yang boleh diisi:

```php
protected array $fillable = ['name', 'message'];
```

Service memakai model, bukan SQL mentah:

```php
GuestbookEntry::query()->orderBy('id', 'desc')->get()->toArray();
GuestbookEntry::create(['name' => $name, 'message' => $message]);
GuestbookEntry::query()->where('id', (int) $id)->delete();
```

## 6. View dan keamanan

`resources/views/guestbook/index.php`:

```php
<form method="post" action="<?= $this->e($this->route('guestbook.store')) ?>">
    <?= $this->raw($csrfField) ?>
    <input type="text" name="name" value="<?= $this->e($old['name'] ?? '') ?>" required>
    <textarea name="message" required><?= $this->e($old['message'] ?? '') ?></textarea>
    <button type="submit">Kirim</button>
</form>
```

- `$this->e()` meng-escape HTML; teks `<script>` tampil sebagai teks, bukan dijalankan.
- `$csrfField` adalah token CSRF; tanpa token, POST ditolak.
- `$this->route()` menghasilkan URL dari nama route, sehingga path berubah pun tautan tetap
  benar.

## 7. Ubah sendiri

Tambahkan kolom **asal kota**:

1. Buat migration baru:

```bash
php smile make:migration add_city_to_guestbook_entries --create=guestbook_entries
```

2. Isi `up()`:

```php
$schema->table('guestbook_entries', function (Blueprint $table): void {
    $table->string('city', 80)->nullable();
});
```

3. Tambahkan `'city'` ke `$fillable`, ke validasi service, dan input di view.
4. Simpan nilai di `Guestbook::add()`.
5. Jalankan `php smile migrate`, lalu uji form.

Bila langkah 3–4 terlewat, kolom tidak akan tersimpan meskipun input ada. Itu contoh
mengapa `fillable` penting.

## 8. Uji

```bash
php smile serve
```

Uji manual:

- [ ] Kirim nama dan pesan valid → muncul di daftar.
- [ ] Kirim nama satu huruf → pesan error, data lama tidak hilang.
- [ ] Hapus entri → hilang dari daftar.
- [ ] Buka `/tamu/abc/delete` → 404.
- [ ] Hapus token CSRF dari form (edit sementara) → POST ditolak.

## 9. Tantangan

1. Tambahkan pagination 10 entri per halaman.
2. Tambahkan kolom kota dengan filter.
3. Ganti urutan menjadi terbaru di atas (sudah begitu) lalu coba terlama di atas.
4. Tambahkan konfirmasi sebelum menghapus memakai JavaScript sederhana.

## Selesai?

Kamu sudah menjalankan alur lengkap sebuah aplikasi web. Lanjut ke
[Tutorial Data Siswa](data-siswa.md) untuk menghasilkan CRUD dengan generator.
