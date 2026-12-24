# Panduan upgrade SmileCore

Dokumen ini mencatat langkah yang harus dilakukan aplikasi saat naik versi. Versi
mengikuti D18: `0.x` sampai gate ADR-0016 lulus, `1.0.0-rc4` disiapkan pada PHASE 12, dan
`1.0.0` final hanya setelah gate lulus.

## 0.1.0 → 1.0.0-rc4

**Status:** release candidate. `0.1.0` tidak pernah dipublikasikan; semua aplikasi yang
ada dibangun dari source monorepo sebelum rilis ini. Karena itu tidak ada langkah migrasi
data dari rilis publik sebelumnya.

**Dari `1.0.0-rc3` ke `1.0.0-rc4`:** tidak ada perubahan API, config, skema, atau migration.
Ganti constraint Composer ke `1.0.0-rc4`, jalankan `composer update`, lalu bersihkan cache
config. Nilai tambahnya: header `X-Powered-By` dihapus di respons dinamis dan aset statis,
serta `smile serve` mengirim `X-Content-Type-Options: nosniff` untuk aset statis.

### Ringkasan perubahan

| Area | Perubahan |
|---|---|
| API PHP | Dibekukan di `docs/api-php.md` (kelas §2, signature §2b, config §2c, CLI §2d, skema auth §2e, stub §2f). Tidak ada kelas/method publik yang dihapus pada siklus ini. |
| Nama paket | Paket generator `smilecore/bake` berganti nama menjadi `smilecore/smile`, namespace `SmileCore\Bake` menjadi `SmileCore\Smile`. Perintah CLI `php smile bake` tidak berubah. |
| CLI | `db:backup`, `log:rotate`, `make:service`, `schedule:run`, `route:cache`, `route:clear`, `storage:link`, dan `theme:*` ditambahkan. Exit code per command dan tabel kode di `docs/cli.md` kini dibekukan test kontrak. |
| Skema database inti | Tidak berubah. Migration auth (`users`, `password_reset_tokens`, `api_tokens`, `login_attempts`, `roles`, `permissions`, `role_permission`, `user_role`) tetap sama. |
| Config | Default `app.name`, `app.url`, `api.middleware`, `api.versions`, `auth.model`, dan `security.*` didokumentasikan ulang sesuai file config bawaan; tidak ada key yang dihapus. |
| Dokumentasi | `docs/testing.md`, `docs/deployment.md`, laporan security/performance/compatibility Fase 12. |
| Versioning | `SmileCore\Foundation\Version::CURRENT` = `1.0.0-rc4`; seluruh package `smilecore/*` (termasuk `theme-aurora`), OpenAPI hasil `bake`/`api:docs`, dan `docs/openapi.json` memakai nomor yang sama. `1.0.0` final belum ditetapkan. |

### Langkah upgrade

1. **Perbarui constraint Composer** di `composer.json` aplikasi:

   ```json
   {
       "require": {
           "smilecore/framework": "1.0.0-rc4",
           "smilecore/cli": "1.0.0-rc4"
       }
   }
   ```

   Paket fitur mengikuti versi yang sama: `smilecore/auth`, `smilecore/smile`,
   `smilecore/landing-studio`, `smilecore/ui-generator`, dan `smilecore/theme-aurora`
   (termasuk manifest `dist` Aurora). Paket `smilecore/bake` sudah tidak ada; ganti
   constraint dan import `SmileCore\Bake\...` menjadi `SmileCore\Smile\...`.

2. Jalankan `composer update smilecore/framework smilecore/cli` (tambahkan paket fitur
   yang dipakai aplikasi). Karena rilis ini kandidat, gunakan constraint persis
   `1.0.0-rc4`, bukan `^1.0.0`.

3. Tidak ada migration baru untuk tabel inti. Tetap jalankan (di produksi `migrate`
   menolak tanpa `--force`):

   ```bash
   php smile migrate --force   # APP_ENV=production
   php smile doctor
   ```

4. Bersihkan cache config lama agar nilai dari file config baru terbaca:

   ```bash
   php smile config:clear
   php smile config:cache     # hanya bila deployment memakai config cache
   ```

5. Bila memakai auth, periksa `config/auth.php`:
   - `model` harus menunjuk model aplikasi yang memperluas `SmileCore\Auth\User`
     (installer menulis `App\Models\User`).
   - Default `login.max_attempts` 5, `decay_minutes` 15, `password.min_length` 10,
     `reset.expires_minutes` 60, dan `tokens.*` tidak berubah.

6. Bila memakai reset password atau verifikasi email, periksa `config/notification.php`.
   Tautan sekarang dikirim lewat mailer notifikasi. Untuk shared hosting set
   `MAIL_TRANSPORT=mail` dan `MAIL_FROM`; transport `log` hanya menulis ke
   `storage/logs/mail.log`. Binding `ResetLinkSender`/`VerificationLinkSender` masih bisa
   diganti bila aplikasi punya transport sendiri.

7. Bila deployment memakai cron, jadwalkan `schedule:run` setiap menit atau `queue:work --max-jobs=100`; keduanya berhenti sendiri. Jangan mencari `--stop-when-empty`; gunakan `--max-jobs`. Setelah deploy, jalankan `php smile route:cache` (atau `route:clear` bila route berubah). Route dengan action Closure atau middleware objek ditolak oleh `route:cache`; gunakan controller string.

8. Jalankan gate aplikasi: `php smile route:list`, `php smile migrate:status`, dan
   smoke test halaman/endpoint utama. Untuk proyek baru, lihat `docs/deployment.md`.

### Perubahan yang membutuhkan perhatian

- **PHP minimum:** `1.0.0-rc4` membutuhkan **PHP ≥ 8.4.1** ([ADR-0018](docs/architecture/adr/0018-php-baseline-8.4.md),
  menggantikan ADR-0017/ADR-0001). `composer.json` (root, delapan package, skeleton)
  memakai `>=8.4.1`, `Application::MINIMUM_PHP` = `8.4.1`, dan `php smile doctor`
  menampilkan `PHP >= 8.4.1`. PHP 8.3 tetap tidak bisa memasang paket karena dependency
  menuntut `>=8.4.1`. XAMPP `php84` 8.4.23
  (`/Applications/XAMPP/xamppfiles/php84/bin/php`, binary statis) adalah default
  `make` dan `./tools/php84`; XAMPP `php85` tetap didukung lewat target `*85`.
  Jalankan **semua perintah lokal, termasuk `composer`,** dengan salah satu binary itu;
  `composer install`/`update` dengan `php` bawaan (8.2.4/8.3) menolak constraint. Job
  CI PHP 8.6 hanya eksperimental (`continue-on-error`); tidak ada build PHP 8.6 lokal.
- **Model auth:** default installer adalah `App\Models\User`. Aplikasi yang masih memakai
  `SmileCore\Auth\User` langsung tetap bekerja karena framework memakai fallback, tetapi
  relasi/accessor aplikasi sebaiknya pindah ke model sendiri.
- **CSRF:** pengecualian hanya lewat `security.csrf_except` (dan request Bearer). Jangan
  menambah endpoint ber-cookie ke daftar itu.
- **Command destruktif:** `migrate:rollback` menolak `APP_ENV` selain `local` tanpa
  `--force`; `landing:rollback` tidak memeriksa environment dan tidak meminta konfirmasi.
- **Backup:** `db:backup` menulis file `0600` dan menolak menimpa tanpa `--force`.
  Restore memakai client MySQL, bukan command SmileCore. Dump tidak memuat
  `CREATE DATABASE`, jadi buat database tujuan lebih dulu.

### Rollback

Belum ada perubahan destruktif pada skema inti. Untuk kembali ke kondisi sebelumnya, catat
versi/commit yang berjalan sebelum upgrade (mis. output `php smile version --json`), pin
ulang constraint ke versi itu atau checkout commit source sebelumnya, lalu jalankan
`composer update` dan `php smile config:clear`. Backup database sebelum upgrade produksi:

```bash
php smile db:backup --output=storage/backups/pre-upgrade.sql
```

### Checklist

- [ ] Constraint Composer diperbarui dan `composer update` selesai tanpa konflik.
- [ ] `php smile migrate` dan `php smile migrate:status` bersih.
- [ ] `php smile doctor` tidak melaporkan FAIL.
- [ ] `config:clear`/`config:cache` dijalankan pada environment yang tepat.
- [ ] Reset password memakai mailer produksi (bila fitur dipakai).
- [ ] Cron menjalankan `schedule:run` atau `queue:work --max-jobs=100` (bukan `--stop-when-empty`).
- [ ] `php smile route:cache` dijalankan setelah deploy (bila dipakai).
- [ ] Smoke test login, CRUD utama, dan endpoint API lulus.
- [ ] Backup database sebelum dan sesudah upgrade tersedia.
