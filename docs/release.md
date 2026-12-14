# Rilis & publikasi paket

Panduan ini menjelaskan cara membuat arsip rilis setiap paket `smilecore/*` dan cara
membuat `composer create-project smilecore/app` berfungsi. Sebelum rilis, gate framework
[ADR-0016](architecture/adr/0016-framework-first.md) harus lulus dan versi tetap `1.0.0-rc`
sampai `1.0.0` ditetapkan.

## 1. Prasyarat

| Kebutuhan | Keterangan |
|---|---|
| Versi sama di semua paket | `version` di `packages/*/composer.json` harus sama dengan constraint root |
| Git remote | Satu repositori Git untuk setiap paket yang dipublikasikan |
| Akun Packagist | Akun Packagist + akses ke organisasi `smilecore` |
| Akses webhook | Packagist butuh webhook GitHub/GitLab agar tag baru terbaca |

Saat ini repositori kerja belum berupa Git, dan paket belum dipublikasikan. Karena itu
`composer create-project smilecore/app` masih gagal dengan "Could not find package".
Bagian 3–4 di bawah menutup celah itu.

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

1. Buat satu repositori Git untuk templat dari isi `build/app-template/`, dan satu
   repositori untuk setiap paket dari isi `packages/<nama>/`.
   `git subtree split --prefix=packages/framework -b release/framework` mempertahankan
   riwayat; ulangi untuk setiap paket.
2. Tag versi tanpa awalan `v` atau dengan `v` yang konsisten, mis. `1.0.0-rc`.
3. Kirim setiap repositori ke Packagist lewat menu **Submit**, lalu aktifkan auto-update
   lewat webhook. Publikasikan paket `smilecore/*` lebih dulu, templat terakhir.
4. Tunggu Packagist selesai membaca tag, lalu uji pemasangan bersih:

```bash
composer create-project smilecore/app demo-app 1.0.0-rc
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
composer create-project smilecore/app sekolah-demo 1.0.0-rc --stability=RC --no-interaction
cd sekolah-demo && php smile route:list && php smile version
```

Opsi `symlink: false` penting: tanpa itu Composer membuat symlink ke direktori sumber dan
`post-create-project` menulis `.env` di tempat yang salah. Hasil yang benar: `.env` ada di
direktori proyek baru, `APP_NAME` sama dengan nama direktori, dan `APP_KEY` berisi 64
karakter heksadesimal.

## 5. Checklist rilis

- [ ] `make check` lulus (PHPUnit, PHPStan, PHP-CS-Fixer) dan `make e2e` lulus.
- [ ] `bash tools/check-openapi.sh` sinkron.
- [ ] `npm --prefix docs run docs:check` lulus.
- [ ] Versi di delapan `composer.json`, `docs/openapi.json`, dan `CHANGELOG.md` sama.
- [ ] `php tools/build-release.php` sukses dan `SHA256SUMS` cocok.
- [ ] `php tools/build-app-template.php` sukses; `composer create-project` dari repositori
      lokal berhasil dan proyek baru menjalankan `php smile route:list`.
- [ ] Tag Git dibuat setelah CI hijau.
- [ ] `composer create-project` di atas diuji pada mesin bersih.
- [ ] `UPGRADING.md` diperbarui untuk perubahan yang memutus kompatibilitas.
