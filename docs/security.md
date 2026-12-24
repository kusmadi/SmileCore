# Security & Performance (PHASE 6)

Fondasi keamanan dan performa yang aktif secara default di skeleton, beserta batasannya.
Semua yang didokumentasikan di sini diuji di `tests/Security/SecurityPhase6Test.php`,
`tests/Unit/Cache`, `tests/Unit/Storage`, dan `tests/Unit/Audit`.

## 1. Urutan middleware global

Skeleton mendaftarkan urutan berikut di `config/http.php` (yang pertama paling luar):

```text
TrustProxies → RequestId → SecurityHeaders → RequestSizeLimit → HandleCors → StartSession → VerifyCsrfToken
```

- `TrustProxies` membaca `X-Forwarded-Proto` dan `X-Forwarded-For` dari proxy tepercaya:
  skema request naik menjadi `https`, dan alamat visitor asli disimpan untuk rate limit,
  percobaan login, dan log. Lihat §1.1.
- `RequestId` memberi kode korelasi dan header `X-Request-ID` pada semua respons, termasuk
  respons error.
- `SecurityHeaders` memasang header keamanan dan nonce CSP sebelum session berjalan, sehingga
  halaman 403 CSRF pun ikut terlindungi.
- `RequestSizeLimit` menolak body besar sebelum session, CSRF, dan controller dijalankan.

Middleware route dapat ditambahkan per route, mis. `->middleware('throttle:60,1')`.

### 1.1 HTTPS di belakang reverse proxy atau Cloudflare

Bila TLS berakhir di proxy, PHP menerima request lewat HTTP. Tanpa bantuan, skema request
adalah `http`, sehingga cookie sesi tidak memakai `Secure` dan HSTS tidak dikirim.
`TrustProxies` menaikkan skema ke `https` bila dua syarat terpenuhi:

1. `REMOTE_ADDR` (peer langsung) ada di `http.trusted_proxies`.
2. Header `X-Forwarded-Proto` bernilai `https`.

Isi daftar proxy di `.env`; nilainya alamat IP atau CIDR, IPv4/IPv6, dipisah koma:

```dotenv
TRUSTED_PROXIES=10.0.0.1,172.16.0.0/12,2606:4700::/32
```

Atau langsung di `config/http.php`:

```php
'trusted_proxies' => ['10.0.0.1', '172.16.0.0/12', '2606:4700::/32'],
```

Daftar kosong (default) berarti header diabaikan. Wildcard tidak didukung. Hanya masukkan
alamat proxy Anda sendiri: siapa pun yang dapat menghubungi PHP langsung dan berada di daftar
ini dapat memalsukan skema `https`.

Untuk Cloudflare, jangan menyalin rentangnya dengan tangan. Jalankan:

```bash
php smile proxy:cloudflare --write
```

Command itu mengunduh daftar resmi `cloudflare.com/ips-v4` dan `ips-v6`, memeriksa setiap
baris adalah blok CIDR yang valid, lalu mengganti `config/cloudflare-proxies.txt` sebagai
satu kesatuan. `config/http.php` menggabungkan file itu dengan `TRUSTED_PROXIES`. Bila
unduhan gagal atau ada baris yang tidak valid, command berhenti dan daftar lama tidak
berubah, jadi tidak ada alamat di luar daftar resmi yang dipercaya. Jalankan ulang secara
berkala (mis. cron harian) agar rentang yang berubah atau ditarik Cloudflare ikut
terperbarui. Jangan percaya seluruh internet dengan `0.0.0.0/0`.

`X-Forwarded-For` berisi alamat visitor, lalu alamat proxy yang meneruskan request, mis.
`203.0.113.9, 10.0.0.10`. `TrustProxies` membaca daftar itu dari kanan ke kiri dan memakai
alamat pertama yang bukan proxy tepercaya. Jadi header yang dikirim client sendiri tidak bisa
menentukan alamatnya. Nilai paling kiri hanya dipakai bila semua entri adalah proxy
tepercaya.

Alamat hasil itu disimpan di atribut `client_ip` pada request. `REMOTE_ADDR` tetap alamat peer
langsung, jadi jangan membacanya langsung. Pakai helper yang sama dengan framework:

```php
use SmileCore\Http\ClientIp;

$ip = ClientIp::from($request); // "203.0.113.9" atau REMOTE_ADDR bila tidak ada proxy
```

Rate limit route dan kolom `login_attempts.ip` sudah memakai helper ini, jadi tiap visitor
di belakang Cloudflare punya kuota sendiri. Satu daftar `http.trusted_proxies` dipakai untuk
skema dan alamat; tidak ada config kedua. Bila header tidak ada atau ada entri yang bukan
alamat IP yang valid, alamat peer langsung yang dipakai (header diabaikan seluruhnya).

Sesi tidak terikat ke alamat IP (sesuai desain), jadi nilai `client_ip` tidak mengubah
cookie sesi. Error log (`storage/logs/app.log`) mencatat alamat asli lewat
`ClientIp::from($request)`: entrinya memuat `request_id=` dan `ip=`, mis.

```text
[2026-01-01 04:00:00] request_id=6f1c... ip=203.0.113.9 RuntimeException: ...
```

Nilai yang bukan alamat IP yang valid dicatat sebagai `ip=unknown`, sehingga header request
tidak dapat memecah baris log. Log lain yang memakai `ClientIp::from($request)` juga akan
mencatat alamat asli.

## 2. Header keamanan dan CSP

Header default:

| Header | Nilai |
|---|---|
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `DENY` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |
| `Cross-Origin-Opener-Policy` | `same-origin` |
| `Content-Security-Policy` | lihat di bawah |
| `Strict-Transport-Security` | hanya pada request HTTPS (termasuk HTTPS dari proxy tepercaya, §1.1) |

`ResponseEmitter` dan router `smile serve` menghapus header bawaan SAPI `X-Powered-By`
sebelum mengirim respons. Tetap set `expose_php = Off` di server produksi sebagai lapisan
tambahan.

CSP default:

```text
default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none';
img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self';
script-src 'self' 'nonce-<acak per respons>'; style-src 'self' 'unsafe-inline'
```

Inline script **wajib** memakai nonce:

```php
<script nonce="<?= e(csp_nonce()) ?>">
    // ...
</script>
```

`csp_nonce()` mengembalikan nonce respons saat ini, atau string kosong di luar request HTTP
(mis. saat view dirender langsung dari CLI/test).

Konfigurasi di `config/security.php`:

- `csp.enabled`, `csp.report_only`, `csp.script_src`, `csp.style_src`,
  `csp.directives` (override/penambahan direktif).
- `hsts.enabled`, `hsts.max_age`, `hsts.include_subdomains`, `hsts.preload`.
- `headers` untuk override header individual.

`'unsafe-inline'` hanya dipakai untuk `style-src`. Ini trade-off yang disadari: style inline
umum pada template server-rendered, sedangkan script tetap dibatasi nonce. Bila aplikasi tidak
memakai style inline, hapus `'unsafe-inline'` lewat `csp.directives.style-src`.

## 3. CORS

CORS tertutup secara default (`cors.enabled = false`). Saat diaktifkan, hanya `Origin` yang
**persis** ada di `cors.allowed_origins` yang dilayani. `*` ditolak bila `credentials = true`.
Origin request tidak pernah direfleksikan tanpa pencocokan, dan respons CORS menyertakan
`Vary: Origin`.

```php
'cors' => [
    'enabled' => true,
    'allowed_origins' => ['https://app.example.test'],
    'allowed_methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
    'allowed_headers' => 'Content-Type, Accept, Authorization, X-CSRF-TOKEN',
    'credentials' => true,
    'max_age' => 600,
],
```

Preflight `OPTIONS` dijawab `204` tanpa menjalankan controller.

## 4. Rate limiting

`SmileCore\Security\RateLimiter` memakai cache engine (fixed window; window dimulai pada hit
pertama dan tidak bergeser). Middleware route:

```php
$router->post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
```

Arti argumen: `maksimal,menit`. Respons yang lolos mendapat `X-RateLimit-Limit` dan
`X-RateLimit-Remaining`; yang ditolak mendapat `429`, `Retry-After`, dan `X-RateLimit-Remaining: 0`.
Key di-hash dari method + path + `REMOTE_ADDR`, sehingga alamat IP tidak tersimpan mentah di cache.

Pemeriksaan batas dan pencatatan hitungan berjalan dalam satu operasi cache atomik
(`Store::incrementWindow()`). `FileStore` memakai `flock`, `DatabaseStore` mengunci baris
di transaksi, dan `RedisStore` menjalankan skrip Lua; `RateLimiter::attempt()` serta
middleware `throttle` memakai operasi itu. Dua request bersamaan untuk key yang sama
tidak bisa membaca hitungan yang sama lalu sama-sama lolos melewati batas.

Pemakaian langsung:

```php
$limiter = $app->container()->get(\SmileCore\Security\RateLimiter::class);

if ($limiter->tooManyAttempts('export:user:7', 3)) {
    return Response::json(['error' => ['status' => 429]], 429, [
        'Retry-After' => (string) $limiter->availableIn('export:user:7'),
    ]);
}

$limiter->hit('export:user:7', 3600);
```

Login juga memiliki throttle berbasis tabel `login_attempts` dari PHASE 5: batas
per (email+IP) dan batas per akun dari semua IP (`login.account_max_attempts`, default 20).
Batas per akun menahan tebak password yang berpindah IP; konsekuensinya penyerang yang tahu
satu email dapat mengunci akun itu selama jendela `login.decay_minutes`. Login yang berhasil
menghapus kegagalan sebelumnya, tetapi tidak bisa membuka blok yang sedang aktif. Rate limit
route dan throttle login independen dan saling melengkapi. Route `POST /login` juga dibatasi
`throttle:20,1` per IP, sehingga penyerang yang mengganti-ganti email acak untuk memicu
verifikasi password (Argon2id) tetap dibatasi. Panjang email dibatasi 254 karakter dan
password 4096 karakter sebelum hashing, baik saat login, registrasi, maupun reset password.

Batas percobaan kode 2FA yang gagal memakai tabel yang sama dengan kunci
`email = '2fa:<user id>'` dan jendela 15 menit. Batasnya 5 kegagalan per pengguna+IP, jadi
login ulang (sesi tantangan baru) tidak mereset hitungan. Selama diblokir, `POST
/two-factor-challenge` dan `POST /two-factor/enroll` menjawab `429` dengan `Retry-After`
serta menghapus tantangan. Kode yang benar menghapus hitungan untuk pengguna+IP itu. Route
`POST /register` dibatasi `throttle:5,15` (lima permintaan per 15 menit per IP) agar
pembuatan akun tidak dapat dibanjiri. Baris `2fa:` yang lebih tua dari jendela dihapus saat
kegagalan baru dicatat dan oleh pemangkasan `login_attempts`.

Tabel itu memakai dua indeks: `(email, ip, success, created_at)` untuk hitungan throttle dan
`(created_at)` untuk pemangkasan. Tanpa indeks, setiap login gagal memindai seluruh tabel,
sehingga tabel yang menumpuk juga menjadi jalur lambat (dan vektor beban). Pengukuran pada
200.000 baris dan MySQL lokal:

| Query | Tanpa indeks | Dengan indeks |
|---|---|---|
| Hitung throttle (`email`+`ip`+`success`+jendela) | 187 ms | 1,1 ms |
| Baris tertua untuk `Retry-After` | 225 ms | 2,5 ms |
| Pindai pemangkasan (ekor 6.680 baris) | 113 ms | 16,7 ms |

Pembuatan kedua indeks pada 200.000 baris memakan ~2 detik. Instalasi lama mendapat satu
migration `*_add_auth_indexes.php` saat `php smile auth:install` dijalankan ulang;
migration itu memakai `Schema::createIndex()` yang idempoten, jadi aman diulang.

## 5. Upload file

```php
use SmileCore\Storage\Upload;

$stored = $app->container()->get(Upload::class)->store($request->getUploadedFiles()['file']);

// $stored->path, ->mimeType, ->size, ->disk, ->originalName
```

Yang dijamin:

- Tipe file ditentukan `finfo_buffer()` dari isi file; `Content-Type` dan nama dari client
  diabaikan.
- Ekstensi diambil dari peta MIME yang diizinkan di `config/storage.php`, bukan dari nama file.
- Nama file acak 16 byte, disimpan sebagai `uploads/YYYY/MM/<random>.<ext>`.
- Ukuran dibatasi `storage.uploads.max_bytes` (default 5 MB) dan body request dibatasi
  `security.max_body_bytes` (default 10 MB).
- Gambar diperiksa dengan `getimagesizefromstring()` dan batas `max_image_pixels`
  (default 40 juta piksel) untuk mencegah decompression bomb.
- Bila `storage.uploads.reencode_images` true (default skeleton), gambar JPEG/PNG/WebP/GIF
  di-decode dan di-encode ulang dengan GD. Ini membuang metadata dan payload tambahan di
  belakang data gambar. Server membutuhkan ekstensi `gd`; tanpa itu upload gambar ditolak
  dengan pesan pemrosesan gambar tidak tersedia.
- Pemindaian antivirus opsional lewat ClamAV (`storage.uploads.clamav.enabled`, `command`
  default `/usr/bin/clamdscan`, `timeout` 10 detik). Scan berjalan pada byte final sebelum
  file disimpan; exit `1` (terinfeksi) ditolak dengan HTTP 422, exit lain dianggap gagal
  upload. Nonaktif secara default agar shared hosting tanpa ClamAV tetap berjalan.
- Path divalidasi per segmen: `..`, path absolut, backslash, dan null byte ditolak
  (`InvalidPathException`).
- Disk default `private` berada di `storage/app/private` (di luar `public/`), file ditulis 0640.
- Error validasi menjadi HTTP 422 dengan pesan generik (`InvalidUploadException`).

Untuk mengirim file private ke pengguna, gunakan `Response::file($path, $downloadName)` dari
controller setelah memeriksa otorisasi — jangan menaruh dokumen rahasia di disk `public`.

Driver `local` dan `s3` tersedia. `S3Disk` menandatangani request dengan AWS SigV4
(SHA-256 payload), memvalidasi path per segmen seperti disk lokal, dan menolak konfigurasi
bucket/region/kredensial yang kosong. Kredensial S3 dan Redis harus berasal dari `.env`,
tidak pernah dari `public/` atau kode yang di-commit.

## 6. Audit log

```php
use SmileCore\Audit\AuditLogger;

$audit = $app->container()->get(AuditLogger::class);
$audit->record(
    action: 'student.delete',
    resource: 'student:42',
    metadata: ['before' => $student->toArray()],
    result: 'success',
    actor: 'user:7',
    ip: $request->getServerParams()['REMOTE_ADDR'] ?? null,
);
```

Entry berisi `actor`, `action`, `resource`, `result` (`success`/`failure`/`denied`), `ip`,
`metadata`, dan `created_at` (UTC, ISO-8601).

Redaksi: key yang mengandung `password`, `token`, `secret`, `authorization`, `cookie`,
`session`, `csrf`, `api_key`, `private_key`, atau `credit_card` diganti `[redacted]`.
Nilai dibatasi scalar/array (objek menjadi `[NamaKelas]`), kedalaman 3, maksimal 50 key,
string 500 karakter. Password/token tidak pernah ditulis.

Driver (`config/audit.php`):

- `file` (default): JSON-lines ke `storage/logs/audit.log`, permission 0600, append dengan lock.
- `database`: tabel `audit_logs`:

```sql
create table audit_logs (
  id bigint unsigned not null auto_increment primary key,
  actor varchar(120) null,
  action varchar(120) not null,
  resource varchar(191) null,
  result varchar(20) not null,
  ip varchar(45) null,
  metadata text not null,
  created_at varchar(40) not null
) engine=InnoDB default charset=utf8mb4 collate=utf8mb4_unicode_ci;
```

## 7. Cache engine

`SmileCore\Cache\Cache` tersedia lewat container (`Cache::class`).

```php
$cache = $app->container()->get(\SmileCore\Cache\Cache::class);

$students = $cache->remember('students.active', 300, fn () => Student::query()->where('active', 1)->get());
$cache->forget('students.active');
```

Driver (`config/cache.php`):

| Driver | Keterangan |
|---|---|
| `file` | Default; `storage/framework/cache/data`, nama file = hash SHA-256 key, tulis atomik + 0640 |
| `array` | Per request; untuk test dan proses sekali jalan |
| `database` | Tabel `cache` (lihat DDL di bawah); untuk hosting tanpa direktori writable |

```sql
create table cache (
  `key` varchar(191) not null primary key,
  value text not null,
  expires_at bigint null
) engine=InnoDB default charset=utf8mb4 collate=utf8mb4_unicode_ci;
```

Key selalu diberi prefix (`cache.prefix`) lalu di-hash, sehingga key apa pun aman dan tidak
dapat mempengaruhi path file. Nilai di-`unserialize` dengan `allowed_classes => false`.

CLI:

```bash
php smile cache:clear     # kosongkan store default
php smile config:cache    # gabungkan config/*.php → bootstrap/cache/config.php (0640)
php smile config:clear    # hapus config cache
```

`config:cache` **membekukan nilai `.env`** saat command dijalankan. Jalankan ulang setiap kali
`.env` atau `config/` berubah. File cache berisi nilai rahasia, jadi jangan di-commit
(`bootstrap/cache/` sudah di-ignore).

## 8. Error handling dan request ID

- Setiap respons memiliki `X-Request-ID` (8 byte acak → 16 hex). Header masuk dipakai ulang
  hanya bila cocok `^[A-Za-z0-9._-]{8,64}$`.
- Respons error produksi tidak memuat pesan exception, path, atau trace; pengguna melihat
  kode permintaan yang dapat dicocokkan dengan baris log:

```text
[2026-11-29 07:00:00] request_id=9f2c... RuntimeException: ... in /app/...:12
```

- Error JSON menyertakan `error.request_id`; halaman HTML menampilkan baris `Kode: ...`.
- `APP_DEBUG=true` hanya berlaku di luar `APP_ENV=production` (sudah ditegakkan `Application`).
- Access log per request bersifat opt-in: tambahkan `SmileCore\Http\Middleware\RequestLog`
  ke `http.middleware` setelah `TrustProxies` dan `RequestId`. Satu baris per request ditulis
  ke `storage/logs/request.log` dengan method, path, status, durasi, `request_id`, dan
  `ip` dari `ClientIp::from()`; query string tidak dicatat. Baris ditulis juga saat handler
  melempar exception (`status=500`), lalu exception diteruskan ke error handler.

## 9. Benchmark

```bash
php smile benchmark --iterations=200
```

Mengukur bootstrap, pemuatan config, dispatch route, kernel HTTP, cache put/get, dan
`select 1` pada mesin yang sama. Angka bukan janji performa: bandingkan hanya dengan
perangkat, iterasi, dan kondisi database yang sama.

Contoh keluaran di mesin pengembangan (PHP 8.4.24, MySQL 9.7.1, 20 iterasi). Angka ini
adalah rekaman saat PHASE 6; baseline lokal sekarang XAMPP `php84` 8.4.23, jadi jalankan
ulang perintah di atas untuk angka terkini:

```text
bootstrap       1   52.92 ms
config-load    20    1.15 ms/op
route-dispatch 20    1.23 ms/op
http-kernel    20    2.95 ms/op
cache-put-get  20    1.96 ms/op
db-select-1    20    0.71 ms/op
memori puncak   6.00 MB
```

> Build 8.4.24 (Homebrew) dan MySQL 9.7.1 pada keluaran di atas tidak lagi terpasang di
> mesin pengembangan. Semua perintah lokal kini memakai
> `/Applications/XAMPP/xamppfiles/php84/bin/php` (8.4.23); angka di atas sengaja dibiarkan
> sebagai rekaman historis, bukan hasil build sekarang.

Pengukuran 8 Desember 2026 — PHP 8.5.13 (XAMPP), `smile benchmark --iterations=100` pada
proyek `examples/DataSiswa`, dijalankan **selagi mesin juga mengompilasi PHP di latar
belakang** (load rata-rata puluhan), jadi angka ini batas bawah optimistis untuk mesin ini:

```text
bootstrap       1   51.72 ms
config-load   100    0.64 ms/op
route-dispatch 100   0.27 ms/op
http-kernel   100    1.84 ms/op    (~543 request/detik in-process)
cache-put-get 100    1.48 ms/op
memori puncak        8.00 MB
```

Cache file tampak lambat karena direktori ini berada di volume eksternal; pada SSD internal
angka `cache-put-get` biasanya jauh lebih rendah. `http-kernel` sudah mencakup routing,
pipeline middleware, session, dan rendering respons, tetapi **bukan** koneksi database atau
I/O jaringan. Di produksi, aktifkan OPcache (lihat `docs/deployment.md`) karena tanpa itu
setiap request mengompilasi ulang seluruh framework.

## 10. Cakupan terhadap blueprint §69

| Uji | Cakupan |
|---|---|
| SQL injection | Semua nilai lewat prepared statement; identifier divalidasi (PHASE 3) |
| XSS | Escape view + CSP nonce |
| CSRF | Token per session, semua non-GET (kecuali `csrf_except`; `Authorization: Bearer` hanya dikecualikan untuk route `/api/*`) |
| IDOR | Cek otorisasi per resource adalah tanggung jawab controller; `can:` tersedia |
| Brute-force | Login throttle (DB) + `throttle` route (cache) + batas kode 2FA per pengguna+IP (DB, bertahan saat login ulang) |
| Account enumeration | Pesan error identik + verifikasi terhadap hash dummy saat email tidak dikenal, sehingga waktu respons tidak membedakan akun ada/tidak |
| Pertumbuhan data | `login_attempts` dipangkas (1 dari 50 login) dan file session kedaluwarsa disapu (1 dari 100 request, driver `file`) |
| Session fixation | Regenerasi ID saat login (PHASE 5) |
| Session hijacking | Baris `auth_sessions` per login; mencabut satu perangkat lewat `/account/sessions` menolak sesi itu pada request berikutnya |
| Privilege escalation | Mass assignment fillable-only + RBAC `is_system` (PHASE 5) |
| Upload attacks | MIME dari isi file, ekstensi dari MIME, nama acak, batas ukuran/piksel, re-encode gambar, pemindai ClamAV opsional |
| Path traversal | `Disk` menolak `..`/absolut/backslash/null byte; key cache di-hash |
| Mass assignment | `Model` hanya mengisi `$fillable` |
| Open redirect | `Authenticate` hanya redirect ke path lokal |
| Auth bypass | Session + hash password divalidasi per request |
| 2FA bypass | Password benar tanpa 2FA terkonfirmasi tidak membuat sesi; role `is_system` wajib mendaftar dan tidak dapat mematikan 2FA |

## 11. Batasan PHASE 6

- Driver storage `local` dan `s3` (SigV4) tersedia; kredensial wajib diisi sendiri.
  Cache Redis memakai koneksi TCP RESP murni PHP; Redis queue belum tersedia.
  Re-encode gambar dan pemindaian antivirus ClamAV tersedia sebagai opsi konfigurasi
  upload. OAuth memverifikasi `state` sesi sekali pakai, menolak akun ber-2FA lewat OAuth,
  dan hanya membuat akun baru bila registrasi aktif.
- Rate limit dan `login_attempts.ip` memakai alamat visitor dari `ClientIp::from()`
  (lihat §1.1), bukan `REMOTE_ADDR`; daftarkan proxy tepercaya agar alamatnya benar.
- `config:cache` tidak mendeteksi perubahan `.env`; deployment harus menjalankannya ulang.
- Benchmark adalah pengukuran mikro, bukan load test konkuren.
- Session baru hanya disimpan dan diberi cookie bila benar-benar dipakai (ada data,
  token CSRF, atau flash). Request anonim tanpa pemakaian session — misalnya API GET atau
  bot — tidak membuat file session. Ini menahan pertumbuhan file session oleh request
  tanpa cookie.
- Pemangkasan `login_attempts` dan sapuan file session berjalan dengan kadens yang dapat
  diatur (`LoginThrottle::$pruneEvery`, `SessionManager::$gcEvery`): `0` mematikan, `1`
  menjalankan setiap kali (dipakai tes), `N > 1` berarti kira-kira 1 dari N. Pada setelan
  default keduanya bersifat probabilistik, bukan scheduler, jadi tidak ada jaminan kapan
  tepatnya berjalan — hanya bahwa data kedaluwarsa tidak menumpuk tanpa batas.
- Penyetaraan waktu login memakai algoritma yang sedang dipakai `PasswordHasher` (Argon2id,
  atau `PASSWORD_DEFAULT` bila Argon2id tidak tersedia). Baris lama dengan algoritma berbeda
  (mis. bcrypt warisan) masih bisa dibedakan dari waktu sampai pengguna berhasil login dan
  `needsRehash` memperbarui hash-nya.
