# 06 — Autentikasi dan otorisasi

**Yang dipelajari:** memasang login, melindungi halaman, membuat role dan permission.

**Prasyarat:** modul 04–05, migration berjalan.

## 1. Dua istilah

- **Autentikasi** = “siapa kamu?” (login).
- **Otorisasi** = “boleh apa kamu?” (permission).

Keduanya berbeda. Pengguna yang sudah login belum tentu boleh menghapus data.

## 2. Memasang auth

```bash
php smile auth:install
```

Preset:

| Preset | Isi |
|---|---|
| `minimal` | login, logout, session |
| `standard` (default) | + reset password + RBAC |
| `full` | + registrasi |

Bisa juga memilih fitur:

```bash
php smile auth:install --features=login,logout,session,reset,rbac,registration
```

Installer menulis migration, `config/auth.php`, `routes/auth.php`, model `User`, view auth,
dan mendaftarkan provider. File yang sudah ada **tidak ditimpa**.

Lalu:

```bash
php smile migrate
```

Buka `/login`. Untuk membuat pengguna pertama, pasang dengan `--preset=full` sementara dan
daftar lewat `/register`, atau isi user lewat seeder. Setelah punya akun admin, registrasi
boleh dimatikan lagi di `config/auth.php` (`'registration' => false`).

## 3. Melindungi halaman

Middleware login adalah `Authenticate::class`:

```php
use SmileCore\Auth\Middleware\Authenticate;

$router->get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(Authenticate::class)
    ->name('dashboard');
```

Pengguna yang belum login otomatis diarahkan ke `/login`. Setelah login, ia kembali ke
halaman yang dituju.

Memeriksa pengguna di controller:

```php
use SmileCore\Auth\Auth;
use SmileCore\Session\Session;

final class DashboardController
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function index(Session $session): ResponseInterface
    {
        $user = $this->auth->user($session);   // null bila tamu

        if ($user === null) {
            return Response::redirect('/login', 303);
        }

        return Response::html('Halo ' . htmlspecialchars((string) $user->getAttribute('name')));
    }
}
```

## 4. Role dan permission

Buat role dan permission lewat CLI:

```bash
php smile make:role Admin --system
php smile make:role Guru --label="Guru Pengajar"
php smile make:permission students.view
php smile make:permission students.create
php smile make:permission students.delete
php smile role:grant Guru students.view
php smile role:grant Admin students.delete
```

- `--system` memberi role semua permission, termasuk yang dibuat kemudian.
- `role:grant ... --revoke` mencabut permission.

Cek permission di route:

```php
$router->post('/students', [StudentController::class, 'store'])
    ->middleware(Authenticate::class, 'can:students.create');
```

Atau di controller (objek `$user` berasal dari `Auth::user($session)`):

```php
if (!$this->gate->allows($user, 'students.delete')) {
    return Response::html('Akses ditolak', 403);
}
```

## 5. Memberi role ke pengguna

Role disimpan di tabel `roles`, permission di `permissions`. Penghubungnya dua tabel pivot:
`role_permission` (permission milik role) dan `user_role` (role milik pengguna).
`role:grant` mengisi `role_permission`; `role:assign` mengisi `user_role`.

Untuk memberi role ke pengguna, gunakan email akun yang sudah terdaftar:

```bash
php smile role:assign Guru budi@sekolah.test
```

Mencabutnya:

```bash
php smile role:assign Guru budi@sekolah.test --revoke
```

Perintah ini memvalidasi nama role dan email, mencari role serta pengguna terlebih dahulu,
lalu menulis relasi. Aman dijalankan berulang: role yang sudah dimiliki tidak digandakan.
Exit code `6` berarti role atau pengguna tidak ditemukan; exit code `2` berarti format
role/email salah.

Periksa hasilnya tanpa query database:

```bash
php smile user:roles budi@sekolah.test
php smile user:roles budi@sekolah.test --json
```

Keluaran teks berisi email, id, dan daftar role. `--json` menghasilkan
`{"email":"...","user_id":1,"roles":["Guru"]}` sehingga bisa dipakai CI atau
skrip pemeriksaan. Pengguna tanpa role menghasilkan daftar kosong dan pesan
“belum punya role”, bukan error. Exit code `6` berarti pengguna tidak ditemukan.

Untuk aplikasi nyata, sediakan halaman admin yang memanggil logika yang sama — jangan
menyimpan id pengguna di kode.

## 6. Keamanan yang sudah ditangani framework

- Password di-hash dengan `password_hash` (bcrypt/Argon2 sesuai PHP).
- Login dibatasi 5 percobaan per 15 menit (bisa diatur di `config/auth.php`).
- Session diregenerasi setelah login; logout menghapus session.
- Form login, register, dan reset dilindungi CSRF.
- Pesan gagal login tidak membocorkan apakah email terdaftar.
- Reset password memakai token sekali pakai dengan masa berlaku.

Yang tetap menjadi tanggung jawabmu:

- Jangan menampilkan password di log atau pesan error.
- Terapkan permission di **setiap** aksi yang mengubah data, bukan hanya di menu.
- Gunakan HTTPS di produksi agar cookie session tidak disadap.

## 7. Latihan

1. Pasang auth dengan `--preset=full`, migrate, lalu daftar satu akun.
2. Buat role `Guru` dan permission `students.view`.
3. Beri permission itu ke `Guru`, lalu hubungkan akunmu ke role `Guru`:
   `php smile role:assign Guru emailmu@example.test`.
4. Lindungi `/students` dengan `can:students.view`, lalu login dan pastikan halaman terbuka.
5. Login sebagai pengguna tanpa role dan pastikan mendapat 403.
6. Matikan registrasi di `config/auth.php` dan pastikan `/register` menjadi 404.

## Cek pemahaman

1. Apa perbedaan autentikasi dan otorisasi?
2. Mengapa permission harus dicek di server, bukan hanya menyembunyikan tombol?
3. Apa fungsi `--system` pada `make:role`?

**Lanjut:** [07 — REST API](07-rest-api.md)
