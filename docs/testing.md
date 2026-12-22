# Testing

Panduan menjalankan test SmileCore: suite PHPUnit, test database, browser E2E,
pemeriksaan dokumentasi, dan verifikasi aset Aurora.

## 1. Prasyarat

- PHP ≥ 8.4.1 dengan ekstensi `mbstring`, `pdo_mysql`, `fileinfo`, `curl`, `dom`,
  `xml`, dan `tokenizer`. XAMPP `php84` (8.4.23) adalah default lokal; XAMPP `php85`
  tetap didukung.
- Composer **≥ 2.11** disarankan, dijalankan dengan PHP 8.4+ (bukan PHP bawaan XAMPP
  8.2.4/8.3); jalankan `composer install` di root repo. Dengan PHP lebih lama, Composer
  menolak constraint `>=8.4.1`. Binary `php84` 8.4.23 yang terpasang sekarang adalah hasil
  rebuild tanpa HTTP/3 (§9), jadi Composer ≤ 2.10.2 yang memaksa `CURL_HTTP_VERSION_3`
  tidak lagi abort — syarat 2.11 tinggal soal fitur Composer, bukan soal crash.
- MySQL/MariaDB untuk test database (opsional tetapi disarankan; tanpa server, test
  database di-skip dengan alasan yang jelas).
- Node 22 hanya untuk E2E Playwright dan situs dokumentasi/Aurora.

```bash
composer install
```

## 2. Suite PHPUnit

```bash
vendor/bin/phpunit --colors=never              # semua suite
vendor/bin/phpunit tests/Unit                  # unit saja
vendor/bin/phpunit tests/Integration           # integrasi (butuh database)
vendor/bin/phpunit tests/Security              # keamanan auth + PHASE 6
vendor/bin/phpunit --filter NamaTest
```

| Suite | Isi |
|---|---|
| `tests/Unit` | Container, config, env, routing, ORM, generator plan, kontrak dokumentasi (`tests/Unit/Docs`), Aurora |
| `tests/Integration` | Kernel HTTP, API, auth installer, Bake/alur generate, queue, config cache, backup/restore, Landing Studio, `smile new` |
| `tests/Security` | Login/throttle/session/CSRF/RBAC/reset, header, CORS, rate limit, upload, error produksi |

Test kontrak dokumentasi (`tests/Unit/Docs`) membaca `docs/api-php.md` dan `docs/cli.md`;
mengubah daftar kelas, signature, default config, argumen/opsi CLI, exit code command,
skema auth (termasuk index/unique/default/nullable), tabel exit code, atau stub tanpa
memperbarui dokumen akan menggagalkan suite ini.

PHP 8.5 me-resolve `self`/`parent` menjadi nama kelas saat `ReflectionType` di-cast ke
string (8.4 dan sebelumnya mempertahankan kata kuncinya). §2b tetap ditulis dengan `self`, jadi
`PublicApiSignatureContractTest` menormalkan hasil refleksi kembali ke `self`/`parent`.
Signature yang tampak berbeda antar versi PHP bukan berarti dokumen salah.

### PHP 8.4 (baseline, XAMPP `php84`)

XAMPP macOS resmi 8.4 hanya dirilis untuk arm64, sedangkan mesin pengembangan ini
Intel (x86_64), dan build source 8.4.28 tidak realistis karena kontensi mesin
(load rata-rata > 100). Karena itu `php84` di XAMPP memakai binary statis
**PHP 8.4.23** dari static-php-cli
(`https://dl.static-php.dev/static-php-cli/common/php-8.4.23-cli-macos-x86_64.tar.gz`)
yang disalin ke `/Applications/XAMPP/xamppfiles/php84/bin/php` beserta `etc/php.ini`.
Binary ini mandiri (`otool -L` hanya menautkan dylib sistem), jadi tidak bergantung
pada Homebrew dan tidak ada salinan PHP 8.4 lain di mesin. Ekstensi yang dibundel
mencakup yang dibutuhkan gate (`pdo_mysql`, `mbstring`, `dom`, `tokenizer`,
`fileinfo`, `curl`, `zip`, `gd`, `soap`, `sockets`) dan `intl` (ditambahkan lewat
rebuild 20 Desember 2026, lihat `tools/php84-rebuild/`); `sodium` tidak ada dan
tidak dipakai proyek (`composer check-platform-reqs` lulus).

Binary ini default `make` dan `./tools/php84`. Gate baseline:

```bash
PHP84=/Applications/XAMPP/xamppfiles/php84/bin/php
$PHP84 vendor/bin/phpunit --colors=never
$PHP84 vendor/bin/phpstan analyse --no-progress --memory-limit=512M
$PHP84 vendor/bin/php-cs-fixer fix --dry-run --diff
cd tests/e2e && PATH=/Applications/XAMPP/xamppfiles/php84/bin:$PATH npm test
```

atau `make check` / `make e2e` (default 8.4) dan `make check84`/`make e2e84`.

### PHP 8.5 (XAMPP)

XAMPP macOS menyediakan PHP 8.5 di `/Applications/XAMPP/xamppfiles/php85/bin/php`
(kanonis proyek). Terminal XAMPP sendiri masih PHP 8.2.4, jadi **semua perintah
lokal — termasuk `composer` — harus lewat binary itu** atau
`PATH=/Applications/XAMPP/xamppfiles/php85/bin:$PATH`; dengan `php` bawaan,
`composer install`/`update` menolak constraint `>=8.4.1`. Shortcut tanpa ekspor PATH:
`make test85`/`make analyse85`/`make check85` atau
`./tools/php85 "$(command -v composer)" test`. Gate PHP 8.5 harus
dipanggil lewat binary itu:

```bash
XAMPP_PHP=/Applications/XAMPP/xamppfiles/php85/bin/php
$XAMPP_PHP vendor/bin/phpunit --colors=never
$XAMPP_PHP vendor/bin/phpstan analyse --no-progress --memory-limit=512M
$XAMPP_PHP vendor/bin/php-cs-fixer fix --dry-run --diff
cd tests/e2e && PATH=/Applications/XAMPP/xamppfiles/php85/bin:$PATH npm test
```

### Database test

Default: `127.0.0.1:3306`, database `smilecore_test`, user `root`, password kosong.
Override lewat environment:

```bash
SMILE_TEST_DB_HOST=127.0.0.1 \
SMILE_TEST_DB_PORT=3306 \
SMILE_TEST_DB_DATABASE=smilecore_test \
SMILE_TEST_DB_USERNAME=root \
SMILE_TEST_DB_PASSWORD=secret \
vendor/bin/phpunit --colors=never
```

Buat database sekali:

```bash
mysql -h127.0.0.1 -uroot -p -e "CREATE DATABASE IF NOT EXISTS smilecore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Bila koneksi gagal, `DatabaseTestCase` memanggil `markTestSkipped` dengan pesan yang
menyebut variabel `SMILE_TEST_DB_*`; test yang di-skip bukan berarti lulus. Beberapa test
membuat dan menghapus tabelnya sendiri; jangan memakai database produksi.

`DbBackupCommandTest` memerlukan binary `mysqldump` dan `mysql`; tanpa keduanya test
di-skip.

## 3. Analisis statis dan format

```bash
vendor/bin/phpstan analyse --no-progress --memory-limit=512M
vendor/bin/php-cs-fixer fix --dry-run --diff
composer validate --no-check-publish
```

## 4. OpenAPI

```bash
bash tools/check-openapi.sh          # bandingkan generator dengan docs/openapi.json
bash tools/check-openapi.sh --write  # tulis ulang file yang di-commit
```

Script membangun fixture dari `packages/appskeleton` dan menjalankan `api:docs --check`,
jadi route skeleton yang berubah harus disertai pembaruan `docs/openapi.json`.

## 5. Dokumentasi

```bash
npm --prefix docs ci
npm --prefix docs run docs:check     # tautan + anchor, lalu build VitePress
```

`docs:check` memeriksa tautan file dan anchor heading di seluruh `docs/` sebelum build.
Hindari menulis kurung kurawal ganda di prosa Markdown karena VitePress membacanya sebagai
interpolasi Vue.

## 6. Aurora UI

```bash
cd packages/theme-aurora
npm install
npm run check      # svelte-check, TypeScript strict
npm run build      # token + Vite + manifest checksum + anggaran
npm run verify     # check + build + verifikasi artefak
vendor/bin/phpunit ../../tests/Unit/Theme/AuroraTest.php
```

`npm run build` gagal bila CSS/JS melewati anggaran gzip (30 kB/80 kB) atau referensi
jaringan eksternal muncul. `AuroraTest` memeriksa checksum manifest, kontras WCAG AA,
token, ekspor komponen, dan publisher yang menolak bundle berubah.

## 7. Browser E2E

```bash
cd tests/e2e
npm install
npx playwright install chromium
npm test
```

E2E menjalankan panel admin hasil generator pada `127.0.0.1` dengan database
`smilecore_e2e` yang dibuat ulang setiap run. Variabel `E2E_*` (host, port, database,
username, password, port server) dijelaskan di `tests/e2e/README.md`. Di mesin tanpa
Chromium, langkah ini tidak dapat dijalankan; jangan mengklaim UI sudah diuji.

## 8. CI

`.github/workflows/ci.yml` menjalankan:

- **quality** — PHP 8.5: PHPStan, PHP-CS-Fixer, `tools/check-openapi.sh`, dan
  `composer install --dry-run` + `composer validate --no-check-publish` di
  `examples/DataSiswa` (lock contoh harus dapat dipasang terhadap constraint
  `smilecore/*`; lock basi atau `composer.json` tidak valid langsung menggagalkan CI).
- **php** — matriks PHP 8.4 dan 8.5 × MySQL 8.0/MariaDB 10.6: suite PHPUnit penuh; PHP 8.6
  berjalan sebagai job eksperimental (`continue-on-error`).
- **e2e** — PHP 8.5 + MySQL 8.0: Playwright Chromium.

Workflow dokumentasi (`.github/workflows/docs.yml`) menjalankan `docs:check` dan mengunggah
hasil build.

**PHP 8.6 sengaja dipertahankan sebagai job eksperimental** (`continue-on-error`), bukan
baseline (ADR-0018). Kompatibilitasnya sudah diverifikasi, bukan diasumsikan: semua
constraint `php` di repo adalah `>=8.4.1` tanpa batas atas, dan `composer why-not php 8.6.0`
menjawab tidak ada paket terpasang yang bergantung pada `php` di versi selain 8.6.0 —
sejalan dengan sapuan `composer/semver` atas 81 paket `composer.lock` plus 10
`composer.json` (tidak ada `require`/`conflict` yang menolak 8.6.0). Jadi job ini adalah sinyal *forward compatibility* termurah — satu kombinasi
PHPUnit yang menangkap deprecation atau API yang dihapus sebelum 8.6 naik jadi baseline.
Karena non-blocking, merah di sana tidak menahan merge, dan 8.5 tetap kanonis untuk
PHPStan/PHP-CS-Fixer (dukungan runtime 8.6 belum tersedia). Job ini dipromosikan menjadi
blocking saat 8.6 masuk baseline lewat ADR baru; kalau merah terus sementara 8.4/8.5 hijau,
artinya framework butuh perubahan besar dan job-nya dihapus, bukan didiamkan.

## 9. Troubleshooting

| Gejala | Penyebab umum |
|---|---|
| Test database di-skip | Server MySQL tidak berjalan atau `SMILE_TEST_DB_*` salah |
| `DbBackupCommandTest` di-skip | `mysqldump`/`mysql` tidak ada di `PATH` |
| Test kontrak Docs gagal | `docs/api-php.md` belum diperbarui setelah perubahan API/CLI/config/stub |
| `docs:check` gagal | Tautan/anchors rusak, atau `kurung kurawal ganda` di prosa |
| E2E gagal | Chromium belum dipasang, port dipakai, atau database `smilecore_e2e` tidak bisa dibuat |
| Composer abort `ngtcp2_settings.c:96 … Unreachable` (exit 134) | Binary statis `php84` **lama** (libcurl 8.20 + ngtcp2) abort saat Composer ≤ 2.10.2 memaksa `CURL_HTTP_VERSION_3` — pasang binary hasil rebuild lewat `./tools/php84-rebuild/install.sh`, atau pakai Composer ≥ 2.11 |

**Status: sudah diperbaiki di sumber dan terpasang (8 Desember 2026).** Binary statis
`php84` lama (libcurl 8.20 + ngtcp2) abort dengan SIGABRT — `ngtcp2_settings.c:96
ngtcp2_settingslen_version: Unreachable.` — setiap kali `CURL_HTTP_VERSION_3` dipaksa.
Composer 2.10.2 memaksa h3 pada semua URL https tanpa knob konfigurasi, jadi
`install`/`update`/`require`/`show -a`/`diagnose`/`why-not` untuk versi tak terpasang
mati exit 134. Composer ≥ 2.11 memakai `CURL_HTTP_VERSION_2_0` untuk https (upstream
menghapus permintaan h3 di composer/composer#12987), sehingga tidak perlu
`COMPOSER_DISABLE_NETWORK`.

**Rebuild tanpa HTTP/3.** `tools/php84-rebuild/` membangun ulang binary statis 8.4.23
dengan `nghttp2,brotli,zstd` saja. `nghttp3`/`ngtcp2` tidak diminta (keduanya hanya
*suggests* milik `curl` di static-php-cli), sehingga `curl_version()["features"]`
tidak lagi memuat `CURL_VERSION_HTTP3` dan pemanggil yang tetap memaksa
`CURL_HTTP_VERSION_3` tidak punya jalur QUIC untuk abort.

Hasil verifikasi binary yang terpasang:

```text
HTTP3 feature: tidak ada
paksa h3 (CURL_HTTP_VERSION_3):   err=0 http=200
paksa h2 (CURL_HTTP_VERSION_2_0): err=0 http=200
default:                          err=0 http=200
otool -L: hanya dylib sistem (libSystem, libresolv, CoreFoundation, CoreServices,
SystemConfiguration)
```

`make check` dengan binary ini: PHPUnit `354 tests, 3823 assertions`, 4 skipped,
PHPStan `[OK] No errors`, PHP-CS-Fixer `0 dari 297 file`. Composer 2.11.3 berjalan di
atasnya (`composer check-platform-reqs` sukses).

Urutan pemakaian kit: `./build-php84.sh` → `./verify.sh` → `./install.sh` (backup
otomatis ke `backup/php-<versi>-<stamp>`, `php.ini` tidak disentuh). Build penuh di
mesin 4 core yang sedang dipakai kerja lain memakan 27.893 detik (sekitar 7 jam 45
menit); pada mesin idle jauh lebih cepat. Artefak build berada di luar repo; lihat
README kit.

## 10. DAST lokal (OWASP ZAP / Nuclei)

Skrip `tools/dast-local.sh` menjalankan pemindaian DAST terhadap aplikasi contoh
`examples/DataSiswa` di `http://127.0.0.1:<port>`. Target dikunci ke `127.0.0.1`;
skrip menolak host lain. Pemindaian hanya memakai pemeriksaan pasif/non-intrusif
(ZAP baseline dan template Nuclei yang dipilih) dan bukan pengganti pentest eksternal.

Prasyarat (pilih salah satu atau keduanya):

```bash
brew install nuclei                  # Nuclei (paling mudah dijalankan lokal)
nuclei -update-templates             # sekali, butuh internet

# OWASP ZAP (opsional): unduh dari https://www.zaproxy.org/download/
# atau `brew install --cask zap` untuk aplikasi desktop.
# Skrip memanggil zap-baseline.py; sebut path-nya lewat --zap-bin=... bila tidak
# ada di PATH. ZAP baseline resmi tersedia di image Docker
# ghcr.io/zaproxy/zaproxy:stable, bukan di aplikasi desktop saja.
```

Jalankan dari root repo:

```bash
./tools/dast-local.sh                        # mulai contoh + semua alat yang ada
./tools/dast-local.sh --tool=zap             # ZAP saja, port 8000
./tools/dast-local.sh --port=8080 --tool=both
./tools/dast-local.sh --no-server --tool=both  # pakai aplikasi yang sudah jalan di 127.0.0.1:8000
```

Skrip memulai `php smile serve --host=127.0.0.1 --port=PORT` di `examples/DataSiswa`,
menunggu sampai siap, menjalankan alat, lalu mematikan server lagi. Folder laporan
default: `build/dast/<waktu>/` (diabaikan Git).

Cara membaca hasil:

- `summary.txt`: target, status alat, jumlah temuan per tingkat.
- `zap.html` / `zap.md` / `zap.json`: laporan ZAP. Buka `zap.html` di browser.
  `High` dan `Medium` diperiksa lebih dulu; `Low`/`Info` untuk header dan konfigurasi.
  Kode keluar ZAP dicatat di ringkasan; nilai bukan nol berarti ada alert atau
  pemeriksaan perlu dilihat di laporan.
- `nuclei.txt` / `nuclei.jsonl`: temuan Nuclei. `nuclei.txt` ringkas; `nuclei.jsonl`
  berisi detail per baris (`template-id`, `matched-at`, `info.severity`).
  `info` biasanya hanya informasi teknologi/header, bukan celah.
- Log mentah: `server.log`, `zap-stdout.log`, `nuclei-stderr.log`.

Temuan harus diverifikasi manual sebelum diperbaiki atau dilaporkan. ZAP/Nuclei bisa
salah positif dan bisa melewatkan bug. Jangan arahkan skrip ke host selain loopback,
dan jangan jalankan DAST pada server produksi bersama tanpa izin.

## 11. Uji beban lokal (k6)

Skrip `tools/k6-example.js` menguji endpoint baca utama aplikasi contoh `examples/DataSiswa`
dengan k6. Skrip hanya memakai GET (tidak mengubah data) dan menolak `BASE_URL` selain
`http://127.0.0.1` atau `http://localhost`.

Endpoint yang diuji: `/`, `/students`, `/students/create`, `/students/1`,
`/api/v1/students`, `/api/v1/students/1`. ID siswa bisa diubah lewat `STUDENT_ID`.

Pasang k6 lebih dulu (misalnya `brew install k6`, atau unduh binary resmi dari
rilis Grafana k6).

Terminal 1 (server contoh):

```bash
cd examples/DataSiswa && PHP_CLI_SERVER_WORKERS=4 ../../tools/php84 smile serve --host=127.0.0.1 --port=8000
```

Terminal 2 (k6, dari root repo):

```bash
k6 run tools/k6-example.js
BASE_URL=http://127.0.0.1:8000 VUS=10 DURATION=15s k6 run tools/k6-example.js
k6 run --summary-export=build/loadtest/summary.json tools/k6-example.js
```

Ambang bawaan: `http_req_failed < 1%`, `http_req_duration p(95) < 500 ms`,
`checks > 99%`. Hasil menampilkan `http_reqs`, `http_req_failed`, `http_req_duration`
(`avg`, `med`, `p(90)`, `p(95)`, `max`), serta `latency_<endpoint>` dan
`errors_<endpoint>` per endpoint. `check` yang gagal menandai error pada endpoint itu.

Uji ini memakai server pengembangan PHP dan satu mesin lokal, jadi angkanya bukan
kapasitas produksi. Jalankan di server staging untuk hasil yang lebih mewakili.
