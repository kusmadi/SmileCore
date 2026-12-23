# Audit dan perbaikan — 22 Desember 2026

**Status:** audit internal selesai; temuan Medium sudah diperbaiki di kode dan diuji.
Uji beban lokal (k6) dan DAST lokal (Nuclei) terhadap aplikasi contoh ditambahkan
22 Desember 2026; ini bukan pentest eksternal.

**Lingkup:** `packages/framework` (security, session, cache, queue, storage, view, HTTP
middleware), `packages/auth` (login, throttle, 2FA, remember-me, token API, OAuth,
password reset), `packages/cli` (backup, rotasi log, tema, Cloudflare, symlink), serta
`packages/landing-studio` (editor/preview). Pemeriksaan dilakukan lewat review kode,
pencarian pola berisiko, dan gate lokal.

## Temuan dan perbaikan

| ID | Severitas | Temuan | Perbaikan |
|---|---|---|---|
| A-01 | Medium | `LoginThrottle::retryAfter()` mem-parse `login_attempts.created_at` (UTC, ditulis `gmdate()`) dengan `strtotime()` lokal. Di `Asia/Jakarta`, `time() - createdAt` menjadi +25.200 detik, sehingga blokir 5 kegagalan hanya 1 detik, bukan 900 detik. | Parse `DateTimeImmutable` dengan zona `UTC`. Tes `testRetryAfterStaysInTheFullWindowOutsideUtc`. |
| A-02 | Medium | `TwoFactor::retryAfterFailedChallenge()` memakai pola `strtotime()` yang sama untuk batas 2FA, sehingga batas 5 kode salah juga runtuh menjadi 1 detik. | Parse UTC yang sama. |
| A-03 | Low | `RememberMe::user()` membaca `expires_at` (UTC) dengan `strtotime()` lokal. Di zona positif token kedaluwarsa 7 jam lebih awal; di zona negatif lebih lambat. | Parse UTC; tes `testRememberTokenExpiryIsReadAsUtcOutsideUtc`. |
| A-04 | Low | `ApiTokenStore::hydrate()` mengubah daftar ability kosong atau rusak menjadi `['*']` (wildcard penuh) — gagal terbuka. | Ability kosong dipertahankan kosong; token tanpa ability tidak boleh memakai route ber-ability. Tes `testEmptyAbilitiesAreRejectedInsteadOfGrantingWildcard`. |
| A-05 | Low | Verifikasi TOTP dan kode pemulihan 2FA membaca lalu menulis tanpa klaim atomik; dua request bersamaan dengan kode yang sama bisa sama-sama lolos. | `UPDATE` bersyarat untuk `last_used_step` dan `recovery_codes`; hanya satu request yang mendapat 1 baris terpengaruh. |
| A-06 | Info | `OAuthController` memakai `$profile['email_verified']` langsung, bukan variabel `$emailVerified` yang sudah dinormalisasi. | Memakai `$emailVerified`. |
| A-07 | Low | DAST lokal (Nuclei) menemukan router `smile serve` menyajikan dotfile di `public/` (`/.htaccess`, `/.env`) sebagai file statis HTTP 200. Hanya berlaku di server pengembangan loopback, bukan Apache/Nginx produksi. | Router tidak lagi menyajikan segmen dotfile kecuali `/.well-known`; request jatuh ke front controller (404). Dicek dengan curl: `/.htaccess` dan `/.env` 404, aset statis tetap 200. |

## Temuan yang sudah terkendali

- Query builder: nilai selalu binding; identifier divalidasi `Grammar::wrap()`.
- CSRF: token per session, `hash_equals()`; pengecualian Bearer hanya untuk `/api/*`.
- Upload: MIME dari isi file, ekstensi dari MIME, nama acak, batas ukuran/piksel,
  re-encode opsional, ClamAV opsional.
- S3/Redis/OAuth: transport tanpa shell; endpoint OAuth wajib HTTPS; OAuth hanya menautkan
  email terverifikasi.
- Editor Landing Studio: token per run, cek `Sec-Fetch-Site`, tolak `..` pada preview.
- Backup: password lewat `MYSQL_PWD`; file `0600`; direktori `0700`.

## Sisa risiko yang diterima untuk `1.0.0-rc` sampai `1.0.0-rc3`

- Pentest eksternal belum ada. Uji beban lokal dan DAST lokal sudah dijalankan
  (lihat bagian Bukti); hasilnya bukan jaminan kapasitas produksi dan bukan pengganti
  pentest eksternal.
- Rotasi log dan retensi backup bergantung cron operator (`log:rotate`, `db:backup --keep`).
- Rate limit di belakang reverse proxy bergantung `TRUSTED_PROXIES` yang benar.
- Commit lama yang sudah ditulis ulang masih bisa dibuka lewat hash langsung sampai
  dibersihkan GitHub.

## Bukti

Targeted test (PHP 8.4.23, 22 Desember 2026): `LoginThrottlePruneTest`,
`ApiTokenAuthTest`, `TwoFactorTotpTest`, `AuthSecurityTest`, dan `OAuthControllerTest`
lulus — 84 test, 1006 assertion, 0 gagal. Gate penuh (`make check`: PHP-CS-Fixer,
PHPStan, PHPUnit) dijalankan ulang setelah perbaikan; hasilnya dicatat di
`CHANGELOG.md` di akar repositori.

### Uji beban lokal (k6) — 22 Desember 2026

`tools/k6-example.js`, k6 v2.4.0, 10 VU, 15 detik, `PHP_CLI_SERVER_WORKERS=4`, server
pengembangan di `127.0.0.1`:

- 600 request (37,04 req/detik), error rate 0,00% (0 dari 600), 1800 check lulus.
- Latensi: rata-rata 245,7 ms, median 238,2 ms, p90 378,4 ms, p95 433,2 ms,
  maksimum 614,1 ms.
- Endpoint: `/`, `/students`, `/students/create`, `/students/1`,
  `/api/v1/students`, `/api/v1/students/1`.
- Bukan kapasitas produksi: hanya server pengembangan PHP di satu mesin lokal.

### DAST lokal (Nuclei) — 22 Desember 2026

`tools/dast-local.sh --tool=nuclei`, Nuclei v3.11.1, 2.793 template non-intrusif
(`technologies`, `misconfiguration`, `exposures`, `miscellaneous`, `takeovers`), target
`http://127.0.0.1`: 11 temuan, semuanya `info`, tanpa `low`/`medium`/`high`/`critical`.
Rincian dan triase:

- `htaccess-config`: `/.htaccess` dikembalikan 200 oleh router `smile serve`; diperbaiki
  sebagai A-07 dan diverifikasi ulang (404).
- `cookies-without-secure`: cookie sesi tanpa `Secure` di HTTP loopback; perilaku yang
  diharapkan di pengembangan lokal. Produksi wajib HTTPS dan cookie `Secure`.
- `missing-cookie-samesite-strict`: cookie memakai `SameSite=Lax`, bukan `Strict`;
  `Lax` adalah pilihan aplikasi dan bukan temuan kerentanan.
- `http-missing-security-headers`: Nuclei menandai `Strict-Transport-Security`,
  `Cross-Origin-Resource-Policy`, `Cross-Origin-Embedder-Policy`,
  `X-Permitted-Cross-Domain-Policies` tidak ada. HSTS tidak berlaku di HTTP lokal.
  Respons sudah memuat CSP, `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`.
- `php-detect`, `tech-detect`, `options-method` (OPTIONS 405, `Allow: GET`),
  `addeventlistener-detect`: temuan informasi/fingerprint, bukan celah.

ZAP baseline belum dijalankan karena `zap-baseline.py` hanya tersedia di image Docker
ZAP dan Docker tidak terpasang di mesin ini. Ini bukan pentest eksternal.
