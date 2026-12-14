# 11 — Keamanan database

**Yang dipelajari:** melindungi data dari SQL injection, kebocoran, dan kehilangan.

**Prasyarat:** modul 04–07.

## 1. SQL injection

SQL injection terjadi bila input pengguna disambung langsung ke SQL:

```php
// SALAH — jangan pernah
$db->query("SELECT * FROM students WHERE name = '" . $_GET['q'] . "'");
```

Input `' OR '1'='1` mengubah arti query. Selalu pakai query builder/ORM dengan nilai
terikat:

```php
$rows = Student::query()->where('name', $name)->get()->toArray();
```

SmileCore memakai prepared statement dan hanya mengizinkan **nama kolom** dari allowlist
untuk sort/filter. Nilai tidak pernah masuk SQL sebagai teks.

Aturan tambahan:

- Jangan membuat `ORDER BY` dari input pengguna tanpa allowlist.
- Jangan memakai nama tabel dari input pengguna.
- Jangan menonaktifkan pengecekan dengan menggabungkan string.

## 2. Mass assignment

`fillable` adalah daftar putih kolom:

```php
protected array $fillable = ['name', 'nis'];
```

Tanpa daftar itu, input pengguna bisa mencoba mengubah `role` atau `is_admin`. Jangan
memakai `$fillable = ['*']` pada tabel pengguna.

## 3. Validasi di server

Validasi bukan hanya untuk tampilan; server harus menolak data buruk:

```php
if (mb_strlen($name) < 2) {
    throw ValidationException::withErrors(['name' => ['Nama minimal 2 karakter.']]);
}
```

Validasi yang benar mencegah:

- data kosong/terlalu panjang,
- email ganda,
- angka di kolom tanggal,
- nilai enum di luar pilihan.

## 4. Rahasia dan akun database

- Jangan menulis password di kode, repo, atau tangkapan layar.
- Simpan di `.env`; `.env` tidak boleh masuk Git.
- Buat akun database khusus aplikasi, **bukan** `root`.
- Beri hak minimum: `SELECT, INSERT, UPDATE, DELETE` pada database aplikasi. Hak
  `DROP`/`ALTER` hanya dipakai saat migration.
- Ganti password bila pernah bocor; jangan pakai password yang sama dengan akun lain.

```sql
CREATE USER 'aplikasi'@'localhost' IDENTIFIED BY 'password-panjang-acak';
GRANT SELECT, INSERT, UPDATE, DELETE ON aplikasi.* TO 'aplikasi'@'localhost';
```

## 5. Menampilkan data

- Escape semua output: `$this->e()` di view.
- Jangan tampilkan password, token, atau isi `.env` di halaman error.
- Saat `APP_DEBUG=false`, stack trace tidak dikirim ke browser.
- Log tidak boleh memuat password atau token; gunakan redaksi.

## 6. Backup dan pemulihan

Backup yang belum pernah diuji restore bukan backup. Lakukan:

1. Backup harian dengan `mysqldump` (atau fitur hosting).
2. Simpan di lokasi berbeda dari server.
3. Uji restore ke database latihan setiap bulan.
4. Simpan backup sebelum migration besar atau rollback.

```bash
mysqldump -u aplikasi -p aplikasi > backup-aplikasi-$(date +%F).sql
```

Jangan menyimpan backup di `public_html`; berkas itu bisa diunduh siapa saja.

## 7. Akun dan hak akses

- Satu pengguna satu akun; jangan berbagi akun admin.
- Beri role sesuai tugas; jangan memberi `--system` kecuali benar-benar perlu.
- Hapus akun yang tidak dipakai dan cabut token API yang tidak lagi aktif.
- Periksa permission di server pada setiap aksi yang mengubah data.

## 8. Daftar periksa keamanan database

- [ ] Query memakai ORM/query builder, tidak ada penyambungan input.
- [ ] `fillable` diisi sadar, bukan `*`.
- [ ] Validasi berjalan di server.
- [ ] Akun database bukan `root` dan haknya minimum.
- [ ] `.env` tidak ada di repo dan tidak bisa diunduh.
- [ ] `APP_DEBUG=false` di produksi.
- [ ] Backup rutin dan pernah diuji restore.
- [ ] Permission diperiksa di server, bukan hanya di UI.

## Latihan

1. Cari satu contoh query tidak aman di kode contoh, lalu perbaiki dengan `where()`.
2. Buat akun database terbatas untuk aplikasi dan coba `DROP TABLE` (harus gagal).
3. Backup database, hapus satu baris, lalu restore ke database latihan.
4. Periksa `git status`: pastikan `.env` tidak pernah ikut.

## Cek pemahaman

1. Mengapa nilai terikat mencegah SQL injection?
2. Mengapa akun `root` berbahaya untuk aplikasi?
3. Mengapa backup harus diuji restore?

**Lanjut:** [12 — Deployment](12-deployment.md)
