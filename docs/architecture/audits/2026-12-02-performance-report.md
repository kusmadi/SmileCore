# Performance report — Fase 12 (2 Desember 2026)

**Kesimpulan:** baseline performa pertama tercatat. Pada mesin ini, bootstrap aplikasi
± 21–79 ms, HTTP kernel ± 1,20–1,85 ms per request, dan `SELECT 1` ke MySQL lokal
± 0,27–0,43 ms. Angka ini mikrobenchmark satu mesin, bukan load test dan bukan janji
produksi.

## 1. Lingkungan pengukuran

| Item | Nilai |
|---|---|
| Mesin | Mac OS 15.8.1, Intel Core i5-5350U @ 1,80 GHz, RAM 8 GB |
| PHP | 8.4.24 (NTS), CLI |
| OPcache CLI | **nonaktif** (`opcache.enable_cli=0`), JIT `disable` |
| Database | MySQL 9.7.1 lokal (Homebrew), `127.0.0.1:3306` |
| Proyek | `smile new smilebench --no-install` di `/tmp`, autoload proyek menunjuk monorepo |
| Perintah | `php smile benchmark --iterations=1000` |
| Pengulangan | 3 run berurutan, tanpa cache antar-run |

Benchmark bawaan (`packages/cli/src/Command/BenchmarkCommand.php`) mengukur satu kali
bootstrap, lalu 1000 iterasi untuk config-load, route-dispatch, HTTP kernel, cache
put/get, dan `select 1`. Tidak ada pemanasan (warm-up) dan tidak ada cache lintas run.

## 2. Hasil

Nilai rata-rata per operasi dari tiga run (ms). Median dipakai untuk ringkasan; rentang
menunjukkan variasi antar-run.

| Operasi | Iterasi | Median (ms/op) | Rentang (ms/op) | Ops/detik (median) |
|---|---:|---:|---:|---:|
| bootstrap | 1 | 52,85 | 21,76–79,40 | 19 |
| config-load | 1000 | 1,1392 | 0,9473–1,5578 | 878 |
| route-dispatch | 1000 | 0,0338 | 0,0240–0,0349 | 29.602 |
| http-kernel | 1000 | 1,2582 | 1,2002–1,8524 | 795 |
| cache-put-get | 1000 | 1,3032 | 1,1329–1,3326 | 767 |
| db-select-1 | 1000 | 0,3750 | 0,2710–0,4257 | 2.666 |

Memori puncak: **8,00 MB** pada ketiga run (angka `memory_get_peak_usage(true)`).

Data mentah per run:

| Run | bootstrap | config-load | route-dispatch | http-kernel | cache-put-get | db-select-1 |
|---|---:|---:|---:|---:|---:|---:|
| 1 | 79,40 | 1,1392 | 0,0349 | 1,8524 | 1,3326 | 0,4257 |
| 2 | 52,85 | 0,9473 | 0,0338 | 1,2002 | 1,1329 | 0,3750 |
| 3 | 21,76 | 1,5578 | 0,0240 | 1,2582 | 1,3032 | 0,2710 |

## 3. Interpretasi

- **Bootstrap** didominasi autoload Composer, pembacaan `config/*.php`, validasi
  konfigurasi, dan registrasi service provider. Rentangnya lebar karena pengukuran hanya
  satu sampel per run dan mesin sedang menjalankan proses lain.
- **config-load** ± 1,1 ms untuk 12 file config; nilainya naik-turun mengikuti cache
  filesystem OS.
- **route-dispatch** ± 0,03 ms karena hanya mencocokkan route; **http-kernel** ± 1,3 ms
  karena mencakup pipeline middleware, session, dan render respons.
- **db-select-1** ± 0,38 ms untuk query trivial lewat PDO tanpa emulate-prepares; ini
  mengukur round-trip lokal, bukan performa query nyata.
- **cache-put-get** ± 1,3 ms didominasi driver file (tulis + baca disk), bukan memori.

## 4. Baseline dan perbandingan

Belum ada laporan performa sebelumnya di repo, jadi tabel di atas adalah **baseline
pertama**. Perbandingan regresi harus memakai mesin, Proyek, dan `--iterations` yang sama;
angka dari mesin atau konfigurasi berbeda tidak sebanding.

Anggaran frontend tidak diukur ulang di laporan ini. Nilai yang tercatat di README untuk
Aurora (CSS 7,7 kB gzip, JS 52,9 kB gzip) berada di bawah anggaran `verify-dist.mjs`
(30 kB/80 kB) dan dijaga `AuroraTest`.

## 5. Batasan

- Mikrobenchmark single-process; **bukan** load test konkuren, tanpa HTTP server nyata,
  tanpa jaringan.
- OPcache CLI nonaktif. Produksi PHP-FPM dengan OPcache dapat berbeda; belum diukur dan
  tidak diklaim sebagai percepatan.
- Hanya satu mesin (Intel i5 generasi 2015, 8 GB). Shared hosting dan VPS belum diuji.
- Tidak ada pengukuran memori per request, throughput sustained, atau latensi p99.
- Benchmark memakai `select 1`, bukan query ORM/relasi; N+1 detector diuji terpisah.

## 6. Langkah berikutnya

1. Jalankan benchmark yang sama di shared hosting dan VPS target, catat hasilnya di
   laporan ini sebagai bagian compatibility test Fase 12.
2. Tambahkan baseline kedua setelah optimasi apa pun, dengan mesin dan iterasi identik.
3. Pertimbangkan benchmark HTTP nyata (mis. `php -S` atau PHP-FPM) untuk mengukur
   throughput, bukan hanya biaya internal.
