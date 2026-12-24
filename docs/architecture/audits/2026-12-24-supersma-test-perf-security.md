# Cek SuperSMA, uji performa dan keamanan SmileCore (24 Desember 2026)

Addendum ini mencatat pengecekan proyek SuperSMA, uji ulang keamanan dan performa
SmileCore `1.0.0-rc4`, serta satu perbaikan yang ditemukan dari uji itu. Laporan audit
tanggal 1–2 Desember 2026 dan addendum 24 Desember sebelumnya tidak diubah.

## 1. Status proyek SuperSMA

Folder `../SuperSMA` hanya berisi `SuperSMA.md` (± 33 KB). Isinya adalah *master prompt*
untuk membangun SmileCore (judul dokumen: "MASTER SUPER PROMPT — SMILECORE FRAMEWORK"),
bukan spesifikasi bisnis sekolah. Tidak ada kode aplikasi SuperSMA (`app/`, `public/`,
`config/`, `composer.json`, test, atau migration).

Artinya SuperSMA belum dimulai sebagai aplikasi. Dokumen itu bisa dipakai sebagai acuan
umum, tetapi kebutuhan bisnis SuperSMA (siswa, kelas, guru, absensi, nilai, jadwal, rapor,
peran sekolah) belum tertulis dan perlu dibuat terpisah.

Yang sudah disediakan SmileCore untuk menjadi basis SuperSMA:

| Kebutuhan SuperSMA | Status di SmileCore |
|---|---|
| Kernel HTTP, router, middleware, session, CSRF, rate limit | Tersedia |
| ORM, relasi, migration, seeder, factory, validasi | Tersedia |
| Auth, reset password, verifikasi email, 2FA TOTP, "Ingat saya" | Tersedia (paket `smilecore/auth`) |
| RBAC role/permission, policy, middleware `can:` | Tersedia |
| REST API `/api/v1`, token API, OpenAPI | Tersedia |
| Generator CRUD/API (`smile bake`), admin UI, Aurora UI | Tersedia |
| Cache file/database/Redis, queue database + cron, scheduler | Tersedia |
| Config cache, route cache, benchmark, `doctor` | Tersedia |
| Dokumentasi, tutorial, learning mode | Tersedia |

Langkah berikutnya untuk SuperSMA: buat proyek baru dari templat resmi
(`composer create-project smilecore/app supersma`) atau `php smile new supersma`, lalu
tulis kebutuhan bisnis sekolah dan buat domain tersebut di dalam aplikasi. Kode bisnis
tidak boleh masuk ke paket SmileCore.

## 2. Uji yang dijalankan

Lingkungan: macOS, PHP 8.4.23 (XAMPP `php84`), MariaDB lokal, proyek contoh
`examples/DataSiswa` memakai paket lokal `1.0.0-rc4`.

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Security suite | `php vendor/bin/phpunit tests/Security` | **OK — 69 test, 894 assertion, 0 gagal** |
| Audit dependency | `composer audit` | Tidak ada advisory keamanan |
| Diagnostik contoh | `smile doctor` di `examples/DataSiswa` | 10 OK, 0 WARN, 0 FAIL |
| Header HTTP langsung | `curl -D -` ke server PHP lokal | CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `X-Request-ID` ada; `X-Powered-By` tidak ada |
| Benchmark in-process | `smile benchmark --iterations=200` | Lihat §3 |
| Test unit/HTTP terkait session | `CookieTest`, `tests/Unit/Session`, `HttpKernelTest` | OK — 39 test, 107 assertion |

DAST (ZAP/Nuclei) dan uji beban k6 tidak dijalankan ulang pada sesi ini karena alatnya
tidak terpasang; hasil terakhir tetap yang tercatat di
[addendum ZAP](2026-12-23-zap-baseline-addendum.md) dan
[audit 22 Desember 2026](2026-12-22-audit-perbaikan.md).

## 3. Temuan dan perbaikan

| ID | Severitas | Temuan | Perbaikan |
|---|---|---|---|
| S-01 | Low (keamanan) / Medium (performa) | `SessionManager::commit()` menulis file session dan mengirim cookie untuk setiap request anonim yang belum punya session, walau session tidak pernah dipakai. Bot, scraper, atau penyerang bisa menumpuk file dan inode di `storage/framework/sessions` hanya dengan GET berulang ke API atau halaman publik. Benchmark 200 request juga membuat 200 file. | Session baru hanya disimpan dan diberi cookie bila sudah dipakai (`isDirty()`), misalnya ada data, token CSRF, atau flash. Request anonim tanpa pemakaian session tidak membuat file dan tidak mendapat `Set-Cookie`. Route yang memakai session tetap mendapat cookie dan file seperti biasa. Diuji di `CookieTest`; dicek live: `GET /api/v1/students` tanpa `Set-Cookie`, `GET /students` (form ber-CSRF) tetap dengan `Set-Cookie`. |

Perbandingan benchmark pada mesin dan proyek yang sama (`--iterations=200`, tanpa beban
lain), sebelum dan sesudah S-01:

| Operasi | Sebelum | Sesudah |
|---|---:|---:|
| `http-kernel` | 14,40 ms/op (69 req/detik) | 9,25 ms/op (108 req/detik) |
| File session dibuat | 200 | 0 |

Selisih waktu berasal dari hilangnya tulis file session per request anonim di volume
eksternal; angkanya mikrobenchmark in-process, bukan throughput produksi. Angka
`http-kernel` di sini lebih tinggi dari laporan 8 Desember 2026 (1,84 ms/op) karena
proyek contoh sekarang merender halaman beranda dengan query database dan volume disk
berbeda; bandingkan hanya dengan pengukuran pada sesi yang sama.

## 4. Catatan keamanan yang masih terbuka

- CSP masih memakai `style-src 'unsafe-inline'` (Medium di ZAP). Ini trade-off
  terdokumentasi di [Keamanan](../../security.md); bisa dihapus lewat konfigurasi bila
  aplikasi tidak memakai style inline.
- Uji VPS nyata, uji ulang shared hosting dengan rc4, bukti email produksi, dan keputusan
  pentest eksternal tetap terbuka seperti tercatat di
  [audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md).
- Endpoint baca API contoh (`GET /api/v1/students`) tidak memakai `throttle` per IP.
  Untuk SuperSMA, tambahkan middleware `throttle` pada route API publik atau wajibkan
  token, sesuai kebutuhan.
- PHP lokal 8.4.23 belum rilis patch terbaru; server produksi tetap wajib memakai rilis
  patch terbaru dan `expose_php = Off`.

## 5. Berkas terkait

- [Audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md)
- [Addendum ZAP baseline](2026-12-23-zap-baseline-addendum.md)
- [Audit perbaikan 22 Desember 2026](2026-12-22-audit-perbaikan.md)
- [Keamanan](../../security.md), [Rilis](../../release.md)
