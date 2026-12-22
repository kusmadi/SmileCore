# Audit dan perbaikan — 22 Desember 2026

**Status:** audit internal selesai; temuan Medium sudah diperbaiki di kode dan diuji.
Bukan pentest eksternal atau DAST.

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

## Temuan yang sudah terkendali

- Query builder: nilai selalu binding; identifier divalidasi `Grammar::wrap()`.
- CSRF: token per session, `hash_equals()`; pengecualian Bearer hanya untuk `/api/*`.
- Upload: MIME dari isi file, ekstensi dari MIME, nama acak, batas ukuran/piksel,
  re-encode opsional, ClamAV opsional.
- S3/Redis/OAuth: transport tanpa shell; endpoint OAuth wajib HTTPS; OAuth hanya menautkan
  email terverifikasi.
- Editor Landing Studio: token per run, cek `Sec-Fetch-Site`, tolak `..` pada preview.
- Backup: password lewat `MYSQL_PWD`; file `0600`; direktori `0700`.

## Sisa risiko yang diterima untuk `1.0.0-rc`

- Uji beban/konkurensi nyata dan pentest eksternal/DAST belum ada.
- Rotasi log dan retensi backup bergantung cron operator (`log:rotate`, `db:backup --keep`).
- Rate limit di belakang reverse proxy bergantung `TRUSTED_PROXIES` yang benar.
- Commit lama yang sudah ditulis ulang masih bisa dibuka lewat hash langsung sampai
  dibersihkan GitHub.

## Bukti

Targeted test (PHP 8.4.23, 22 Desember 2026): `LoginThrottlePruneTest`,
`ApiTokenAuthTest`, `TwoFactorTotpTest`, `AuthSecurityTest`, dan `OAuthControllerTest`
lulus — 84 test, 1006 assertion, 0 gagal. Gate penuh (`make check`: PHP-CS-Fixer,
PHPStan, PHPUnit) dijalankan ulang setelah perbaikan; hasilnya dicatat di
[`CHANGELOG.md`](../../../CHANGELOG.md).
