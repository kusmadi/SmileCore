# ADR-0009 — Baseline keamanan & performa PHASE 6

- **Status:** Diterima
- **Tanggal:** 29 November 2026
- **Konteks fase:** PHASE 6 — Security & Performance

## Konteks

PHASE 5 menyelesaikan autentikasi dan RBAC. Sebelum UI dan generator UI dibangun, fondasi harus
siap menghadapi trafik dan input yang tidak dipercaya: header keamanan, CSP, CORS, rate limit,
upload, audit, cache, error yang aman, dan pengukuran performa. Semua harus berjalan di shared
hosting tanpa daemon, Redis, atau layanan berbayar (blueprint §31, §35, §37–§39).

## Keputusan

1. **Header keamanan + CSP nonce per respons.** `SecurityHeaders` membuat nonce acak 18 byte,
   menaruhnya sebagai atribut request dan `csp_nonce()`, lalu memasang CSP. `script-src`
   memakai nonce; `style-src` masih mengizinkan `'unsafe-inline'`. HSTS hanya dikirim lewat HTTPS.
2. **CORS deny-by-default.** Hanya Origin yang persis terdaftar yang dilayani; `*` ditolak bila
   credentials aktif. Tidak ada refleksi Origin.
3. **Rate limiting di atas cache engine.** `RateLimiter` fixed window + middleware
   `throttle:max,minutes`. Tidak menambah dependency rate limiter baru.
4. **Upload: tipe dari isi file.** `finfo_buffer()` menentukan MIME, ekstensi diambil dari peta
   MIME, nama file acak, disk default private, plus batas ukuran dan piksel gambar. Path
   divalidasi per segmen di `Disk`.
5. **Audit default file JSON-lines 0600.** Redaksi key sensitif, nilai dibatasi, driver
   database opsional dengan tabel `audit_logs` yang didokumentasikan.
6. **Cache file/array/database.** Key diberi prefix dan di-hash; file ditulis atomik 0640;
   `unserialize` dengan `allowed_classes => false`.
7. **Config cache opt-in.** `smile config:cache` menulis `bootstrap/cache/config.php`;
   `Application` memakainya bila ada, dan `config:clear` menghapusnya.
8. **Request ID dan error aman.** `RequestId` middleware + `ExceptionRenderer` selalu memberi
   kode korelasi; log memuat `request_id`; produksi tidak menampilkan detail exception.
9. **Benchmark reproducible lewat CLI.** `smile benchmark` mengukur bootstrap, config, routing,
   HTTP kernel, cache, dan query; angka tidak diklaim sebagai jaminan.

## Konsekuensi

Positif:

- Semua perlindungan aktif tanpa konfigurasi tambahan di skeleton.
- Tidak ada dependency runtime baru; tetap shared-hosting friendly.
- Serangan upload umum (PHP disguised, traversal, oversize, image bomb) tertutup oleh test.
- Audit dan cache bisa dipakai tanpa database maupun dengan database.

Negatif / trade-off:

- `style-src 'unsafe-inline'` masih ada demi template server-rendered; aplikasi yang tidak
  memakainya dapat memperketat lewat config.
- Rate limit berbasis IP+path, bukan per user; route sensitif sebaiknya menambah key sendiri.
- `config:cache` membekukan `.env`; salah urutan deploy menghasilkan konfigurasi basi.
- Audit file tidak dirotasi otomatis; operator perlu logrotate.
- Upload belum memindai malware dan belum me-re-encode gambar.

## Alternatif yang ditolak

- **JWT untuk semua request** — bertentangan dengan ADR-0006 dan menambah kompleksitas tanpa
  manfaat untuk aplikasi first-party.
- **Rate limiter dari package eksternal** — satu dependency baru untuk fungsi yang bisa dibangun
  di atas cache yang sudah ada.
- **Redis wajib** — melanggar batasan shared hosting.
- **Mempercayai `Content-Type`/ekstensi dari client** — tidak aman.
- **CSP tanpa nonce dengan `'unsafe-inline'` untuk script** — melemahkan proteksi XSS.
- **Menambah adapter S3 sekarang** — membutuhkan SDK/SigV4 dan kredensial; ditunda sampai ada
  kebutuhan nyata, dengan driver selain `local` ditolak eksplisit.
