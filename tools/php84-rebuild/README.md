# PHP 8.4 statis XAMPP — rebuild tanpa HTTP/3

Membangun ulang binary `php84` (PHP 8.4.23, static-php-cli) supaya **memaksa
`CURL_HTTP_VERSION_3` tidak lagi abort**. Ini perbaikan di sumber untuk cacat
yang membuat Composer ≤ 2.10.2 mati (SIGABRT `ngtcp2_settings.c:96
ngtcp2_settingslen_version: Unreachable.`, exit 134).

## Akar masalah

Binary 8.4.23 yang dipakai sebelumnya dibangun dengan `--with-libs="nghttp2,
nghttp3,ngtcp2"`. Di build itu, libcurl 8.20 + ngtcp2 abort di jalur QUIC
begitu HTTP/3 **diminta eksplisit**; HTTP/3 otomatis dan HTTP/2 normal.

Di static-php-cli, `nghttp3` dan `ngtcp2` hanya **suggests** milik `curl`
(`spc dev:info curl`), bukan dependency. Jadi build tanpa `--with-suggests`
tidak menyertakan QUIC sama sekali — tidak ada jalur yang bisa abort.

## Isi folder

```
tools/php84-rebuild/
├── paths.sh         ← lokasi state (di luar repo), versi, daftar ekstensi/lib
├── build-php84.sh   ← build PHP 8.4.23 statis tanpa nghttp3/ngtcp2
├── verify.sh        ← uji versi/ekstensi + paksa h3/h2/default (tidak boleh abort)
├── install.sh       ← backup binary lama → pasang → verifikasi ulang
└── README.md        ← file ini
```

Artefak build tidak masuk repo. Default state (lihat `paths.sh`):

```
~/Library/Application Support/SmileCore/php84-rebuild/
├── spc              ← static-php-cli 3.0.0 (diunduh build-php84.sh)
├── build.log        ← log build (bisa dipantau: tail -f build.log)
└── backup/          ← binary php84 lama (install.sh)

~/Library/Caches/SmileCore/php84-rebuild/     ← working dir (TANPA spasi)
├── downloads/  source/  buildroot/
└── log/         ← log mentah spc per paket
```

Working dir sengaja bukan di `Application Support`: `./configure` libiconv
memotong `--prefix` di spasi dan build langsung gagal (`prefix='/Users/…/
Application'`). Library yang sudah selesai dilewati saat build diulang, jadi
build boleh dihentikan dan dijalankan ulang kapan saja.

## Pakai

```bash
cd tools/php84-rebuild
./build-php84.sh      # berjam-jam bila library dikompilasi dari sumber; aman di latar belakang
./verify.sh           # uji buildroot/bin/php
./install.sh          # backup → pasang ke XAMPP → verifikasi
```

`install.sh` menguji binary baru dulu, menyimpan binary lama di `backup/`, lalu
menimpa `/Applications/XAMPP/xamppfiles/php84/bin/php` (dimiliki user, tanpa
sudo). `php.ini` tidak disentuh.

Rollback: salin kembali file di `backup/` ke path target (perintahnya dicetak
`install.sh`).

## Apa yang dijamin `verify.sh`

- `HTTP3 feature: tidak ada` (kalau masih `ADA`, berarti nghttp3/ngtcp2 ikut
  terbawa — build bukan yang diharapkan).
- `paksa h3`: tidak abort; boleh `err≠0` karena curl menolak protokol yang
  tidak didukung.
- `paksa h2` dan `default`: HTTP 200 dari `repo.packagist.org`.
- Ekstensi wajib lengkap (`curl`, `pdo_mysql`, `mbstring`, `dom`, `tokenizer`,
  `fileinfo`, `zip`, `gd`, `soap`, `sockets`, `phar`, `redis`).
- `otool -L` hanya menautkan dylib sistem.

## Catatan

- Build menyertakan ekstensi `intl` (butuh pustaka `icu`; doctor SmileCore
  melaporkan WARN bila `intl` tidak ada). `sodium` tetap tidak disertakan.
- Versi patch sengaja tetap **8.4.23** (sama dengan yang dipakai proyek) supaya
  satu-satunya perubahan adalah hilangnya HTTP/3; ubah
  `PHP84_REBUILD_PHP_VERSION` di `paths.sh` bila ingin patch lebih baru.
- `phar`, `pdo_mysql`, `redis`, dan `mbregex` harus tetap ada: Composer butuh
  `phar`, gate butuh sisanya.
- Setelah rebuild, `membuat Composer 2.10.2 pun kembali aman` karena tidak ada
  lagi build curl yang memuat jalur QUIC. Composer ≥ 2.11 tetap disarankan
  (memakai HTTP/2 untuk https).
