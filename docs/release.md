# Rilis & publikasi paket

Panduan ini menjelaskan cara membuat arsip rilis setiap paket `smilecore/*` dan cara
membuat `composer create-project smilecore/app` berfungsi. Versi saat ini `1.0.0-rc4` (kandidat rilis keempat). `1.0.0` final hanya setelah gate ADR-0016 lulus.
SmileCore berfokus pada shared hosting. Syarat rilis ada di §6.

## 1. Prasyarat

| Kebutuhan | Keterangan |
|---|---|
| Versi sama di semua paket | `version` di `packages/*/composer.json` harus sama dengan constraint root |
| Git remote | Satu repositori Git untuk setiap paket yang dipublikasikan |
| Akun Packagist | Akun Packagist + akses ke organisasi `smilecore` |
| Akses webhook | Packagist butuh webhook GitHub/GitLab agar tag baru terbaca |

Repositori kerja punya remote `https://github.com/kusmadi/SmileCore.git`. Delapan repo
split di akun `kusmadi` (`smilecore-framework`, `smilecore-auth`, `smilecore-smile`,
`smilecore-landing-studio`, `smilecore-theme-aurora`, `smilecore-ui-generator`,
`smilecore-cli`, `smilecore-app`) sudah aktif di Packagist dan memakai webhook GitHub.

Rilis `1.0.0-rc3` menyamakan `Version::CURRENT` dengan identitas versi di Packagist. Tag `1.0.0-rc2` di repo split
`smilecore-framework` sempat dipindah ke commit yang benar (`f3af9ea`), tetapi Packagist
menolak perubahan referensi tag yang sudah dipublikasikan (lihat
<https://packagist.org/about/version-immutability>): versi `1.0.0-rc2` di Packagist tetap
menunjuk `b2f02a6` yang masih melaporkan `SmileCore 1.0.0-rc`. Karena itu identitas yang
benar diterbitkan sebagai tag baru `1.0.0-rc3`; tag `1.0.0-rc` dan `1.0.0-rc2` tidak
diubah lagi. Jangan pindahkan tag yang sudah terbaca Packagist; terbitkan versi baru.

Rilis `1.0.0-rc4` (24 Desember 2026) sudah dipublikasikan ke delapan repo split dan
Packagist. Monorepo commit `49bb6b9` membawa tag anotasi `1.0.0-rc4`. Hash split:
framework `e8b64d2`, cli `2d94c35`, smile `bceeb92`, auth `adaaa97`, ui-generator
`ceba85d`, landing-studio `3aed340`, theme-aurora `532c560`, app `e94f5e5`.
Gate lokal lulus (PHPUnit 563 tests, 7039 assertions, 4 skipped; PHPStan tanpa error;
PHP-CS-Fixer 0 dari 365 file). `bash tools/check-packagist.sh --version=1.0.0-rc4`
lulus untuk kedelapan paket, dan versi `1.0.0-rc3`, `1.0.0-rc2`, serta `1.0.0-rc` tetap
ada di Packagist. `composer create-project smilecore/app` dengan `COMPOSER_HOME` baru juga
lulus: `php smile version` menampilkan `SmileCore 1.0.0-rc4`, `route:list` 5 route,
`doctor` melaporkan `10 OK, 0 WARN, 0 FAIL`, `migrate` menjalankan 5 migration,
`serve` menjawab HTTP 200 tanpa header `X-Powered-By`, dan `composer audit` bersih.
Push `main` repo `app` memakai `--force` karena templat dibangun ulang sebagai riwayat
baru; tag versi lama tidak dihapus. Perubahan dibanding rc3 ada di `CHANGELOG.md`.

Rilis `1.0.0-rc3` (23 Desember 2026) sudah dipublikasikan ke delapan repo split dan
Packagist. Monorepo commit `fa21fb9` membawa tag anotasi `1.0.0-rc3`. Hash split:
framework `6e0e22a`, cli `9e6026b`, smile `3ef4322`, auth `b0be96f`, ui-generator
`81d4c10`, landing-studio `5e40d6e`, theme-aurora `40b254b`, app `c7c93ca`.
Gate lokal lulus (PHPUnit 557 tests, 6054 assertions, 4 skipped; PHPStan tanpa error;
PHP-CS-Fixer 0 dari 364 file). `bash tools/check-packagist.sh --version=1.0.0-rc3`
lulus untuk kedelapan paket, dan versi `1.0.0-rc2` serta `1.0.0-rc` tetap ada di
Packagist. `composer create-project smilecore/app` dengan `COMPOSER_HOME` baru juga
lulus: `php smile version` menampilkan `SmileCore 1.0.0-rc3`, `route:list` 5 route, dan
`doctor` melaporkan `10 OK, 0 WARN, 0 FAIL`.

Catatan rilis sebelumnya (22 Desember 2026): `1.0.0-rc2` dipublikasikan ke delapan repo
split dan Packagist (`smilecore/*` dan `smilecore/app`).

## 2. Arsip rilis (repositori privat)

Gunakan ini untuk hosting sendiri atau repositori Composer privat:

```bash
php tools/build-release.php                    # build/release/*.zip + SHA256SUMS
php tools/build-release.php --output=/tmp/rls  # direktori lain
```

Script menolak paket tanpa `version`, `license`, nama `smilecore/*`, atau `README.md`.
Arsip tidak memuat `vendor/`, `node_modules/`, cache, `tests/`, atau `demo/`. Daftar paket
ada di konstanta `PACKAGES` di `tools/build-release.php`; tambahkan paket baru di sana.

Konsumen memakai repositori tipe `artifact`:

```json
{
  "repositories": [
    { "type": "artifact", "url": "https://unduhan.contoh.test/smilecore" }
  ]
}
```

Verifikasi checksum sebelum unggah:

```bash
cd build/release && shasum -a 256 -c SHA256SUMS
```

## 3. Templat `smilecore/app`

`packages/appskeleton` adalah templat mentah untuk `smile new`; jangan dipublikasikan
langsung. Bangun templat rilis dari monorepo:

```bash
php tools/build-app-template.php                        # build/app-template
php tools/build-app-template.php --output=/tmp/app-template
```

Script membaca versi dari `packages/framework/composer.json` dan menolak build bila versi
salah satu paket berbeda. Hasil build:

- `name` `smilecore/app`, `type` `project`, `license` MIT, dan `version` terisi;
- tanpa blok `repositories`, jadi dependensi diambil dari Packagist;
- tanpa placeholder monorepo (nama aplikasi, versi, atau daftar repositori);
- `scripts.post-create-project-cmd` menjalankan `scripts/post-create-project.php`, yang
  menyalin `.env.example` ke `.env`, mengisi `APP_NAME` dari nama direktori, membuat
  `APP_KEY` acak 64 karakter, dan menyiapkan direktori `storage/`. Script itu idempoten:
  `.env` dan `APP_KEY` yang sudah ada tidak ditimpa.

`smile new` dari checkout monorepo tidak memakai hasil build ini; jalurnya tetap.

## 4. Publikasi ke Packagist

1. Siapkan repo lokal siap-push tanpa remote, push jaringan, atau publikasi:

```bash
bash tools/split-packages.sh --version=1.0.0-rc4
bash tools/split-packages.sh --output=/tmp/smilecore-split --version=1.0.0-rc4 --force
```

   Skrip menjalankan `git subtree split` untuk tujuh paket `smilecore/*`, membangun
   templat `smilecore/app`, lalu membuat repo bare `build/split/<paket>.git` dan
   `build/split/app.git` dengan branch `main` dan tag versi. Riwayat diambil dari `HEAD`;
   file yang terlacak di folder paket ikut (termasuk `packages/theme-aurora/demo/`),
   sedangkan `vendor/` dan `node_modules/` tidak ikut.

   Periksa hasil split sebelum push:

```bash
bash tools/check-split-packages.sh --version=1.0.0-rc4
```

   Skrip memeriksa branch `main`, tag anotasi `1.0.0-rc4`, `composer.json` (nama, versi,
   lisensi, deskripsi, dependensi `smilecore/*`), `README.md`, tidak adanya remote, dan
   bahwa templat `app` memakai `type: project`, tanpa `repositories`, serta siap dengan
   `post-create-project-cmd`.
2. Delapan repositori GitHub sudah ada (`kusmadi/smilecore-framework`,
   `kusmadi/smilecore-cli`, `kusmadi/smilecore-smile`, `kusmadi/smilecore-auth`,
   `kusmadi/smilecore-ui-generator`, `kusmadi/smilecore-landing-studio`,
   `kusmadi/smilecore-theme-aurora`, `kusmadi/smilecore-app`). Untuk setiap repo bare,
   tambah remote (cukup sekali) lalu push branch dan tag versi baru:

```bash
git --git-dir=build/split/framework.git remote add origin <URL-repo-framework>
git --git-dir=build/split/framework.git push origin main refs/tags/1.0.0-rc4
```

   Ulangi untuk semua paket dan `app`. Jangan pakai `push --mirror` setelah
   `split-packages.sh --force`: repo bare hasil split hanya berisi tag versi baru,
   sehingga `--mirror` akan menghapus tag lama di GitHub dan Packagist ikut menghapus
   versi lama. Push `main` dan tag versi baru saja. Pastikan tag `1.0.0-rc4` terlihat di GitHub.
3. Packagist membaca tag baru lewat webhook GitHub secara otomatis. Bila versi belum
   muncul setelah beberapa menit, buka halaman paket di Packagist lalu klik **Update**
   (atau panggil API `update-package` dengan token Packagist). Jangan memindahkan tag
   yang sudah terbaca Packagist; terbitkan versi baru.
4. Tunggu Packagist selesai membaca tag, lalu verifikasi dengan checklist di bawah.

### Checklist verifikasi setelah publikasi

- [ ] `bash tools/check-packagist.sh --version=1.0.0-rc4` melaporkan `OK` untuk kedelapan
      paket (`framework`, `auth`, `smile`, `landing-studio`, `theme-aurora`,
      `ui-generator`, `cli`, `app`).
- [ ] Halaman Packagist tiap paket menampilkan `1.0.0-rc4`; webhook GitHub aktif untuk
      auto-update; nama paket tetap `smilecore/*` dan `smilecore/app`.
- [ ] Di mesin bersih (atau runner GitHub baru) dengan `COMPOSER_HOME` baru, tanpa
      repositori `path`:

```bash
export COMPOSER_HOME="$(mktemp -d)"
composer create-project smilecore/app demo-app 1.0.0-rc4 --stability=RC --no-interaction
cd demo-app
php smile version          # SmileCore 1.0.0-rc4
php smile route:list
php smile doctor
composer audit
```

- [ ] Proyek baru punya `.env` mode `0600`, `APP_NAME="demo app"`, `APP_KEY` 64 karakter
      heksadesimal, direktori `storage/` dan `bootstrap/cache/` siap.
- [ ] Dengan database MySQL/MariaDB kosong: `php smile migrate` lalu `php smile migrate:status`
      lulus, dan `php smile serve` menjawab HTTP 200 di `/`.
- [ ] `composer audit` bersih dan `php smile version` tetap `1.0.0-rc4`.
- [ ] Bila gagal, periksa versi/tag di repo GitHub, status webhook Packagist, dan
      `composer show smilecore/app --all`; perbaiki lalu ulangi dari langkah 1.

Berikut perintah uji pemasangan bersih sebagai referensi:

```bash
composer create-project smilecore/app demo-app 1.0.0-rc4 --stability=RC
cd demo-app
php smile doctor
php smile migrate
php smile serve
```

### Verifikasi lokal tanpa Packagist

`create-project` bisa diuji dari repositori `path` sebelum ada tag. Buat `COMPOSER_HOME`
sementara agar config global mesin Anda tidak berubah:

```bash
export COMPOSER_HOME=/tmp/smilesrc/home
php tools/build-app-template.php --output=/tmp/smilesrc/app-template
ROOT=$(pwd)
composer config --global repositories.app --json \
  '{"type":"path","url":"/tmp/smilesrc/app-template","options":{"symlink":false}}'
for p in framework cli auth smile ui-generator landing-studio theme-aurora; do
  composer config --global repositories.$p --json \
    "{\"type\":\"path\",\"url\":\"$ROOT/packages/$p\",\"options\":{\"symlink\":false}}"
done
cd /tmp/smilesrc
composer create-project smilecore/app sekolah-demo 1.0.0-rc4 --stability=RC --no-interaction
cd sekolah-demo && php smile route:list && php smile version
```

Opsi `symlink: false` penting: tanpa itu Composer membuat symlink ke direktori sumber dan
`post-create-project` menulis `.env` di tempat yang salah. Hasil yang benar: `.env` ada di
direktori proyek baru, `APP_NAME` sama dengan nama direktori, dan `APP_KEY` berisi 64
karakter heksadesimal.

## 5. Checklist rilis

Diperiksa 14–23 Desember 2026. `[x]` berarti sudah dijalankan pada mesin pengembangan ini.

- [x] `make check` lulus: `470 tests, 4861 assertions, 4 skipped`, PHPStan `[OK] No errors`,
      PHP-CS-Fixer bersih. `make e2e` lulus: 3 passed (Chromium, 2,0 menit). Empat test
      queue di-skip karena XAMPP memakai MariaDB 10.4.28; di 10.6/8.0 tidak ada skip versi.
- [x] `bash tools/check-openapi.sh` sinkron (`public/openapi.json` dan `docs/openapi.json`).
- [x] `npm --prefix docs run docs:check` lulus.
- [x] Versi `1.0.0-rc` sama di tujuh `composer.json` paket, `docs/openapi.json`,
      `packages/framework/src/Foundation/Version.php` (`Version::CURRENT`),
      `packages/theme-aurora/package.json`, dan `CHANGELOG.md`. Root `composer.json` tidak
      memakai `version`, dan `packages/appskeleton/composer.json` masih placeholder
      `{{SMILECORE_VERSION}}` sampai `build-app-template.php` dijalankan.
- [x] `php tools/build-release.php` sukses (7 arsip) dan `shasum -a 256 -c SHA256SUMS` OK.
- [x] `php tools/build-app-template.php` sukses; `composer create-project` dari repositori
      `path` lokal berhasil dan proyek baru menjalankan `php smile route:list` serta
      `php smile version` (`SmileCore 1.0.0-rc`). `.env` ada di direktori proyek,
      `APP_NAME="sekolah demo"`, `APP_KEY` 64 karakter heksadesimal.
- [x] Repositori `path` di `examples/DataSiswa/composer.json` memakai path relatif
      `../../packages/...` (17 Desember 2026). `composer install --dry-run` dan
      `composer update --dry-run` dengan `COMPOSER_HOME` sementara lulus (exit 0);
      ketujuh paket `smilecore/*` terbaca dari path relatif. `install --dry-run` memberi
      peringatan lock file belum sesuai `composer.json`, tetapi tidak mengubah file.
- [x] CI GitHub Actions pernah hijau di commit kode `6a8cf05`/`3e10e05` (17 Desember 2026):
      workflow CI lulus 7 job (termasuk E2E dan PHP 8.4/8.5 di MySQL/MariaDB); workflow
      Docs juga lulus. CI commit checklist `5237045` juga lulus (CI dan Docs). Tag `1.0.0-rc`
      menunjuk commit `e3de7ad` dan sudah di-push ke origin.
- [x] CI hijau pada commit `ba2c186` (20 Desember 2026): run CI `50552464891` sukses untuk
      semua 7 job (PHP 8.4/8.5/8.6 × MySQL 8.0/MariaDB 10.6, Static analysis/OpenAPI,
      Browser E2E); workflow Docs juga sukses. Kegagalan PHPUnit sebelumnya berasal dari 3
      warning `rmdir` pada symlink `public/storage` di `tests/Support/TempProject.php` dan
      diperbaiki di commit `9862460`.
- [x] Tag anotasi `1.0.0-rc` dipindah ke commit `c65ada3` dan di-push ke origin (20 Desember
      2026). CI (`50553247662`), Docs (`50553247658`), dan Clean create-project
      (`50553247719`) hijau di commit `c65ada3`.
- [x] Split paket (20 Desember 2026): `bash tools/split-packages.sh --version=1.0.0-rc
      --force` lulus dan membuat 8 repo bare di `build/split` (tanpa remote): `framework`
      (`b248d91`), `cli` (`62ae61a`), `smile` (`b31a0ed`), `auth` (`eae9520`), `ui-generator`
      (`6e80349`), `landing-studio` (`7916013`), `theme-aurora` (`c42290c`), dan `app`
      (templat). `bash tools/check-split-packages.sh --version=1.0.0-rc` lulus: kedelapan repo
      `OK` dengan branch `main` dan tag anotasi `1.0.0-rc`. Belum ada push atau publikasi.
- [x] Perbaikan keamanan (19 Desember 2026): commit `34e7bf6` memuat RateLimiter atomik,
      perbaikan SSRF webhook, path traversal Landing Studio/Builder/Publisher, pengerasan auth
      (OAuth email terverifikasi, throttle 2FA/login, batas panjang input, reset password
      atomik), tes keamanan baru, `docs/api-php.md`, dan metadata Composer. Commit `6897e84`
      membatasi pengecualian CSRF Bearer hanya pada route `/api/*`. Tes dijalankan di mesin
      lokal saat masing-masing commit (regresi, unit baru, Docs, PHPStan, CS-Fixer); detail
      hasil PHPUnit CI belum bisa dibaca tanpa akses admin repo.
- [x] Aplikasi live `https://smilecore.caklogik.my.id/` sudah memakai paket terbaru dan
      `VerifyCsrfToken.php` dari `6897e84` (hash file server sama dengan repo). Endpoint tulis
      `/api/v1/students` dilindungi Bearer `API_TOKEN`; probe live: `GET /` dan `/students`
      `200`, `GET /api/v1/students` `200`, `POST` tanpa token/token salah `401`, `POST` dengan
      token benar dan body tidak valid `422`. Perubahan middleware, tes, dan dokumentasinya
      sudah di-commit di `ba2c186` dan di-push ke `origin/main`.
- [x] `composer create-project` diuji pada mesin bersih: workflow
      `.github/workflows/create-project-clean.yml` sukses di runner baru pada commit/tag
      `c65ada3` (run `50553247719`).
- [x] `UPGRADING.md` punya bagian `0.1.0 → 1.0.0-rc` yang sesuai: rename
      `smilecore/bake` → `smilecore/smile`, `db:backup`, `schedule:run`/`route:cache` tidak
      tersedia, dan `Version::CURRENT` = `1.0.0-rc`. Tidak ada kelas atau method publik yang
      dihapus, jadi tidak ada langkah tambahan.
- [x] Publikasi ke Packagist disetujui pemilik proyek (20 Desember 2026): 8 repo GitHub
      publik dibuat di akun `kusmadi`, `push --mirror` dari `build/split` sukses untuk
      kedelapan repo (`main` + tag `1.0.0-rc`), dan ke-8 repo disubmit ke Packagist berurutan
      (`framework`, `auth`, `smile`, `landing-studio`, `theme-aurora`, `ui-generator`, `cli`,
      `app`) dengan status sukses.
- [x] `bash tools/check-packagist.sh --version=1.0.0-rc` lulus: kedelapan paket `OK` untuk
      versi `1.0.0-rc`.
- [x] `composer create-project smilecore/app demo-app 1.0.0-rc --stability=RC` dari Packagist
      dengan `COMPOSER_HOME` baru lulus (20 Desember 2026). `php smile version` menampilkan
      `SmileCore 1.0.0-rc`, `php smile route:list` menampilkan 5 route, dan `php smile doctor`
      melaporkan `8 OK, 2 WARN, 0 FAIL` (WARN: ekstensi `intl` tidak tersedia dan database
      belum terhubung). Setelah reboot PHP 8.4.23 dengan `intl` (21 Desember 2026),
      `doctor` pada proyek baru melaporkan `10 OK, 0 WARN, 0 FAIL`.
- [x] Rilis `1.0.0-rc4` (24 Desember 2026): gate lokal lulus (`563 tests, 7039 assertions,
      4 skipped`; PHPStan tanpa error; PHP-CS-Fixer `0 of 365 files`), tag `1.0.0-rc4` di
      monorepo `49bb6b9` dan delapan repo split di-push, `check-packagist.sh
      --version=1.0.0-rc4` lulus, uji `create-project` bersih lulus (`version`, `route:list`,
      `doctor` 10 OK, `migrate` 5 migration, `serve` HTTP 200, `composer audit` bersih), dan
      7 arsip rilis `1.0.0-rc4` + `SHA256SUMS` valid. CI run `52`, Docs run `50`, dan
      Clean create-project run `6` sukses pada commit `49bb6b9`.
- [x] Rilis `1.0.0-rc3` (23 Desember 2026): CI (`51282967317`) dan Clean create-project
      (`51282967667`) sukses di commit tag `fa21fb9`. Workflow Docs di tag itu gagal karena
      tautan audit keluar dari folder `docs`; tautan diperbaiki di commit `854ab4b`, lalu
      Docs (`51286446701`) dan CI (`51286446663`) sukses.
- [x] Verifikasi rc3 tambahan (23 Desember 2026): `composer audit` pada proyek baru bersih;
      `php smile migrate` menjalankan 5 migration, `migrate:status` lulus, dan
      `php smile serve` menjawab HTTP 200 di `/`; `php tools/build-release.php` menghasilkan
      7 arsip `1.0.0-rc3` dan `shasum -a 256 -c SHA256SUMS` OK.

## 6. Syarat rilis

Syarat rilis SmileCore:

1. CI GitHub Actions hijau pada commit yang sama dengan tag `1.0.0-rc4` (§5).
2. `composer create-project smilecore/app` lulus di mesin bersih (§4).
3. Pemilik proyek menyetujui publikasi ke Packagist (§4).

SmileCore berfokus pada shared hosting. Job PHP 8.6 bersifat eksperimental dan tidak
memblokir rilis.
