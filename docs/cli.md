# CLI (`smile`)

`smilecore/cli` menyediakan binary `smile` untuk proyek SmileCore: generator kode,
migration, database, route, auth/RBAC, REST API, queue, cache, Landing Studio, dan
diagnostik. CLI hanya lapisan konsol — framework dan package fitur tetap bekerja tanpa
package ini.

Command hanya didaftarkan bila sudah diimplementasikan dan diuji, jadi `smile list` tidak
pernah menampilkan command palsu. Saat ini ada 64 command SmileCore (67 baris
`smile list --raw`, termasuk `completion`, `help`, dan `list` bawaan Symfony Console).

## Menjalankan

```bash
# proyek hasil `smile new` (ada shim ./smile)
php smile version

# dari root monorepo
php packages/cli/bin/smile version

# sebagai dependency Composer
vendor/bin/smile version
```

Command yang butuh aplikasi mencari root proyek lewat `bootstrap/app.php` + `composer.json`
(maksimal 12 level ke atas), lalu mem-boot `bootstrap/app.php` memakai autoloader proyek
itu sendiri. Karena itu `composer install` wajib dijalankan di proyek sebelum command
seperti `migrate` atau `queue:work`.

## Daftar command

| Domain | Command |
|---|---|
| Proyek | `new`, `serve`, `version`, `doctor`, `route:list`, `benchmark` |
| Generator kelas | `make:controller`, `make:model`, `make:migration`, `make:middleware`, `make:request`, `make:seeder`, `make:factory`, `make:job`, `make:service` |
| Generator UI & situs | `make:admin`, `make:dashboard`, `make:landing`, `make:page` |
| Bake | `bake` (interaktif dan `bake <mode> <Name>`) |
| Migration & database | `migrate`, `migrate:rollback`, `migrate:status`, `db:backup`, `db:seed`, `db:show` |
| Auth & RBAC | `auth:install`, `make:role`, `make:permission`, `role:grant`, `role:assign`, `user:roles`, `two-factor:reset` |
| REST API | `api:docs`, `api:token`, `api:token:list`, `api:token:revoke` |
| Email | `mail:test` |
| Jaringan | `proxy:cloudflare` |
| Landing Studio | `landing:build`, `landing:preview`, `landing:export`, `landing:publish`, `landing:versions`, `landing:rollback` |
| Cache & config | `cache:clear`, `config:cache`, `config:clear`, `log:rotate` |
| Queue | `queue:work`, `queue:failed`, `queue:retry`, `schedule:run` |
| Routing & storage | `route:cache`, `route:clear`, `storage:link` |
| Tema | `theme:list`, `theme:current`, `theme:install`, `theme:use`, `theme:update`, `theme:remove`, `theme:customize`, `theme:preview` |

Setiap command punya `--help`; sebagian menyertakan contoh pemakaian dan exit code.
Flag global:
`--no-interaction` (`-n`), `--quiet`, `--ansi`/`--no-ansi`, dan `-v`/`-vv`/`-vvv`.

## Exit code

Nilai ini adalah kontrak publik (CI dan skrip deployment bercabang padanya); konstanta
tersedia di `SmileCore\Cli\Support\ExitCode`. Himpunan kode yang mungkin dikembalikan
tiap command didaftar di kolom Exit pada tabel command di
[API PHP](api-php.md) §2d.

| Kode | Arti |
|---|---|
| 0 | Sukses |
| 1 | Error umum / exception tak tertangani |
| 2 | Kesalahan penggunaan (argumen/opsi salah) |
| 3 | Environment/config tidak valid (`.env`, `APP_KEY`, config hilang, bukan proyek) |
| 4 | Database tidak tersedia / migration gagal |
| 5 | Validasi input gagal |
| 6 | Resource tidak ditemukan |
| 7 | Konflik file (target sudah ada, tanpa `--force`) |
| 8 | Prasyarat tidak terpenuhi (`doctor` FAIL, dependency hilang) |
| 130 | Dibatalkan pengguna (Ctrl-C) |

## Generator dan konflik file

- Nama kelas divalidasi sebelum menulis; nama tidak valid berhenti dengan exit `2`.
- File ditulis dengan mode exclusive-create: target yang sudah ada tidak pernah ditimpa.
  Konflik dilaporkan dengan exit `7` dan isi file lama tetap utuh.
- Suffix konvensional tidak digandakan: `make:controller StudentController` dan
  `make:controller Student` menghasilkan `StudentController`; `make:job Invoice` menjadi
  `InvoiceJob`.
- `--dry-run` (pada `bake`) hanya mencetak rencana dan tidak menyentuh disk.

`make:model` menurunkan nama tabel dari nama kelas (`ClassRoom` → `class_rooms`), dan
`make:controller` menghasilkan controller yang langsung dapat dijalankan setelah route
didaftarkan. Untuk generator berbasis schema/database (CRUD, API, UI), lihat
[Bake](bake.md).

## `config:cache` dan `config:clear`

`config:cache` menggabungkan seluruh `config/*.php` menjadi
`bootstrap/cache/config.php` dengan nilai environment yang sudah di-resolve, menulisnya
dengan permission `0640` di `bootstrap/cache` (di luar web root dan git-ignored). Setelah
`.env` atau `config/` berubah, jalankan ulang command ini.

`config:clear` menghapus file cache itu agar `config/*.php` dibaca lagi; menghapus saat
tidak ada cache tetap sukses (`Tidak ada config cache.`). `Application` selalu
memprioritaskan cache bila ada, jadi cache yang basi adalah penyebab umum nilai config
“tidak berubah”.

## `route:cache` dan `route:clear`

`route:cache` menyimpan seluruh route ke `bootstrap/cache/routes.php`; saat boot
`HttpServiceProvider` membaca cache itu dan melewati file route. Route dengan action
Closure atau middleware berupa objek ditolak (exit `1`), dan cache lama dihapus sebelum
proses agar tidak ada cache basi. Setelah mengubah route, jalankan ulang `route:cache`
atau `route:clear` untuk kembali membaca `routes/*.php`.

## `storage:link`

`storage:link` membuat symlink relatif `public/storage -> ../storage/app/public` sehingga
file disk `public` dapat diakses lewat `/storage/...`. Aman dijalankan berulang; target
yang sudah ada tapi bukan symlink ditolak (exit `7`) kecuali dengan `--force`.

## Tema (`theme:*`)

Theme Manager menyimpan tema di `themes/<nama>/`, metadata dan hash file di
`themes/<nama>/theme.json`, tema aktif di `themes/.active`, lalu mempublikasikan aset ke
`public/themes/<nama>/`. `theme:install <nama>` memasang tema bawaan (Aurora) atau dari
`--path`; `theme:use <nama>` mengaktifkan; `theme:update` memperbarui file paket tanpa
menimpa file yang sudah diubah developer (kecuali `--force`); `theme:remove` mempertahankan
file yang diubah (kecuali `--force`); `theme:customize` menulis `themes/<nama>/custom.css`
dari opsi `--accent`, `--radius`, `--font`, atau `--reset`; `theme:preview` hanya
menampilkan ringkasan tanpa server visual.

`auth:install --ui` menulis view `resources/views/auth/svelte.php`, route `/auth`
(`auth.ui`), dan proyek Svelte 5 di `resources/js/auth/` (6 file: `package.json`,
`vite.config.ts`, `index.html`, `src/main.ts`, `src/app.css`, `src/App.svelte`). Build
frontend tetap membutuhkan Node (`npm install && npm run build` di direktori itu).

## Proxy dan rentang Cloudflare

`proxy:cloudflare` mengambil daftar rentang IP resmi Cloudflare (`ips-v4` dan `ips-v6`),
memeriksa setiap baris adalah blok CIDR yang valid, lalu menampilkannya. Dengan `--write`,
file `config/cloudflare-proxies.txt` diganti seluruhnya; `config/http.php` menggabungkan
file itu dengan `TRUSTED_PROXIES` untuk `http.trusted_proxies`.

```bash
php smile proxy:cloudflare --write
php smile proxy:cloudflare --file=ips.txt --write   # server tanpa akses keluar
```

Semua atau tidak sama sekali: unduhan gagal, satu baris tidak valid, atau salah satu famili
IP hilang membuat command berhenti dengan exit `1` tanpa mengubah file lama. Tidak ada
alamat di luar daftar resmi yang ditambahkan. Jalankan berkala (cron) agar daftar tetap
mengikuti Cloudflare; setelah `--write`, jalankan `config:clear` atau `config:cache` bila
config cache aktif. Penjelasan keamanan ada di [Security §1.1](security.md).

## Backup database

```bash
php smile db:backup                                  # storage/backups/<database>-<waktu>.sql
php smile db:backup --output=storage/backups/malam-ini.sql
php smile db:backup --mysqldump=/usr/bin/mysqldump
php smile db:backup --keep=14                       # simpan 14 backup <database>-*.sql terbaru
```

Command memakai `mysqldump` (`--single-transaction --quick --skip-lock-tables`) dan
mengirim password lewat environment `MYSQL_PWD`, bukan argumen. File backup diberi
permission `0600`; direktori default dibuat `0700`. `--keep=N` menghapus file
`<database>-*.sql` lama di direktori output setelah backup berhasil, menyisakan N file
esesuai waktu modifikasi terbaru. File yang sudah ada tidak ditimpa kecuali `--force`
(exit `7`). Bila `mysqldump` tidak ditemukan, command berhenti dengan
exit `8`; kegagalan dump menghasilkan exit `4` dan file parsial dihapus.

Restore tidak dijalankan oleh command ini — gunakan client MySQL di server tujuan. Dump
tidak memuat `CREATE DATABASE`, jadi buat database lebih dulu; password ditanyakan client:

```bash
mysql --host=127.0.0.1 --user=USER -e 'CREATE DATABASE IF NOT EXISTS DATABASE'
mysql --host=127.0.0.1 --user=USER -p --default-character-set=utf8mb4 DATABASE < storage/backups/malam-ini.sql
```

Alur dump → drop → restore diuji otomatis di `tests/Integration/DbBackupCommandTest.php`.

## Rotasi log

```bash
php smile log:rotate
php smile log:rotate --days=14 --max-bytes=10485760 --keep=7
php smile log:rotate --dry-run
```

`log:rotate` merotasi semua file `storage/logs/*.log` yang ukurannya mencapai
`--max-bytes` (default 10 MB) atau umurnya melewati `--days` (default 14 hari). Arsip lama
digeser menjadi `.1`, `.2`, dan seterusnya, maksimal `--keep` arsip (default 7); arsip di
luar batas dihapus. File aktif baru dibuat kosong dan arsip diberi permission `0640`.
Jalankan lewat cron harian agar log aplikasi, request, audit, dan email tidak menumpuk.

## Scheduler

```bash
php smile schedule:run
php smile schedule:run --dry-run
php smile schedule:run --task=queue --force
```

Task didefinisikan di `config/schedule.php` sebagai array `tasks` berisi `name`, `cron`
(5 field: menit jam tanggal bulan hari-minggu, mendukung `*`, daftar, rentang, langkah),
`command` SmileCore (mis. `queue:work --max-jobs=100`), opsional `timeout` detik dan
`enabled`. `schedule:run` menjalankan task yang jatuh tempo pada menit ini, mencatat output,
dan keluar `1` bila ada task gagal. Pasang di cron setiap menit:

```cron
* * * * * cd /home/USER/smilecore && php smile schedule:run >/dev/null 2>&1
```

`--dry-run` hanya menampilkan task yang akan jalan; `--force` mengabaikan jadwal;
`--task=NAMA` membatasi ke satu task (tetap memeriksa jadwal kecuali `--force`).

## Perilaku aman

- Data ditulis ke stdout; diagnostik dan error ke stderr.
- `migrate:rollback` menolak `APP_ENV` selain `local` tanpa `--force` dan tidak meminta
  konfirmasi interaktif; `landing:rollback` tidak memeriksa environment dan juga tidak
  meminta konfirmasi.
- `serve` hanya menerima host/port valid dan default-nya mengikat `127.0.0.1:8000`;
  `--host` dapat mengarahkan ke alamat lain. Ini server pengembangan, bukan produksi.
- `version --json` mengeluarkan `smilecore`, `php`, `project`, `app_name`, `app_env`, dan
  `warnings` untuk skrip; proyek yang gagal boot dilaporkan sebagai warning, bukan error.

## Menambah command

Daftarkan command baru di `SmileCore\Cli\Application::__construct` lewat
`$this->addCommands([...])`. Command mewarisi `SmileCore\Cli\Command\Command` (atau
`ProjectCommand` bila butuh root proyek), memakai atribut `#[AsCommand(name: '...')]`, dan
mengembalikan `ExitCode`. Jangan mendaftarkan command yang belum diimplementasikan.

## Test dan referensi

```bash
SMILE_TEST_DB_PASSWORD=root vendor/bin/phpunit tests/Unit/Cli tests/Integration
```

Test integrasi mencakup `smile new`, `auth:install`, `bake crud`, `make:*`, `config:*`,
`version`, `serve`, `migrate`, `db:backup` (termasuk restore), `log:rotate`, `schedule:run`,
dan `queue:work`.

- [Bake](bake.md) — generator berbasis schema dan database.
- [Auth & RBAC](auth.md) — `auth:install` dan command role/permission.
- [API PHP publik](api-php.md) — daftar kelas dan signature CLI.
- [Blueprint](architecture/blueprint.md) — spesifikasi command dan exit code (§7).
