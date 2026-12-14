# Security audit — Fase 12 (2 Desember 2026)

**Status:** audit internal selesai; **tidak ada temuan High/Critical** pada lingkup yang
diperiksa. Ini bukan pentest eksternal dan bukan DAST: hasilnya adalah review kode +
bukti test otomatis + audit dependency. Risiko residual dicatat di bawah dan diterima
untuk `1.0.0-rc`.

**Lingkup:** `packages/framework` (HTTP, session, CSRF, security header, rate limit,
upload, audit, cache, error handling, webhook), `packages/auth` (login, reset, RBAC,
token API, installer), `packages/cli` (command auth/RBAC dan `db:backup`), serta
`packages/appskeleton/config` sebagai konfigurasi bawaan.

**Metode**

1. Membaca implementasi dan konfigurasi bawaan untuk setiap kontrol.
2. Menjalankan `vendor/bin/phpunit tests/Security` dan suite penuh.
3. Menjalankan `composer audit` terhadap `composer.lock`.
4. Memeriksa dokumentasi (`docs/security.md`, `docs/auth.md`) terhadap perilaku kode.

## 1. Bukti otomatis

| Pemeriksaan | Hasil | Tanggal |
|---|---|---|
| `tests/Security` (AuthSecurityTest + SecurityPhase6Test) | **OK (24 test, 214 assertion)** | 2 Des 2026 |
| Suite penuh | **OK (338 test, 3244 assertion)** | 2 Des 2026 |
| `composer audit` | **No security vulnerability advisories found** | 2 Des 2026 |
| PHPStan level 8 / PHP-CS-Fixer | `[OK] No errors` / `0 of 294 files` | 2 Des 2026 |

Skenario yang diuji langsung: regenerasi session saat login dan invalidasi saat logout,
blokir percobaan login ke-6 (429), CSRF wajib pada request pengubah state, otorisasi
backend per permission, reset password sekali pakai yang membatalkan session lama,
password ter-hash dan mass assignment tidak bisa menaikkan privilege, role sistem dan
lockout `role:assign`, registrasi 404 saat nonaktif, token API (issue/list/revoke, scoped
ke pemilik, ability), header keamanan + nonce baru per respons, HSTS hanya HTTPS,
`X-Request-ID`, body oversize ditolak sebelum controller, CORS hanya origin terdaftar,
rate limit per alamat, error produksi tanpa detail, upload PHP menyamar ditolak, dan
traversal nama file upload.

## 2. Kontrol dan bukti implementasi

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Urutan middleware global | `RequestId → SecurityHeaders → RequestSizeLimit → HandleCors → StartSession → VerifyCsrfToken` | `docs/security.md` §1, `HttpServiceProvider` |
| CSRF | Token per session, `hash_equals()`, header `X-CSRF-TOKEN`, pengecualian eksplisit `security.csrf_except` | `SecurityPhase6Test`, `AuthSecurityTest` |
| Session | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` otomatis di HTTPS; ID diregenerasi saat login/logout; hash password dibandingkan tiap request | `AuthSecurityTest::testLoginRegeneratesSessionAndLogoutInvalidatesEverySession` |
| Password | `password_hash()` (argon2id bila tersedia), minimum 10 karakter + daftar password umum lokal | `AuthSecurityTest::testPasswordsAreHashedAndMassAssignmentCannotSetPrivileges` |
| Login throttle | 5 kegagalan per (email+IP) / 15 menit, dicek sebelum verifikasi password, respons 429 generik | `AuthSecurityTest::testSixthFailedAttemptIsBlockedWith429` |
| Reset password | Token 32 byte, disimpan SHA-256, sekali pakai, kedaluwarsa 60 menit, membatalkan session lama | `AuthSecurityTest::testPasswordResetIsSingleUseAndRevokesExistingSessions` |
| RBAC | `Gate` + permission `resource.action`, middleware `can:`, role `is_system`, guard lockout `role:assign` | 4 test RBAC di `AuthSecurityTest` |
| Token API | Opaque, disimpan SHA-256, Bearer, abilities, rate limit per token (default 120/menit) | `ApiAuthKernelTest` (7 test), `ApiTokenMiddlewareTest` |
| Upload | Tipe dari isi file (`finfo`), ekstensi dari MIME, nama acak, batas ukuran/piksel, disk private | `SecurityPhase6Test` (upload dan traversal) |
| Header & CSP | Nonce per respons, `nosniff`, frame-options, referrer-policy, permissions-policy; HSTS hanya HTTPS | `SecurityPhase6Test` |
| CORS | Deny-by-default, hanya origin persis terdaftar | `SecurityPhase6Test::testCorsAllowsOnlyConfiguredOrigins` |
| Body limit | `RequestSizeLimit` menolak 413 sebelum controller | `SecurityPhase6Test::testOversizedRequestBodyIsRejectedBeforeTheController` |
| Error | Produksi tanpa trace; `request_id` dikembalikan dan dicatat | `SecurityPhase6Test::testProductionErrorsDoNotLeakDetails` |
| Audit log | Actor/action/resource/result/IP/metadata dengan redaksi password/token/cookie | `AuditLogger`, `docs/security.md` §6 |
| Webhook | JSON + HMAC-SHA256, guard SSRF (`allow_private` default false) | `WebhookChannel`, `docs/integration.md` |
| Backup | `db:backup` memakai `MYSQL_PWD` (bukan argumen), file `0600`, direktori `0700`, restore teruji | `DbBackupCommandTest` (5 test) |

## 3. Temuan dan risiko residual

| ID | Severitas | Temuan | Status |
|---|---|---|---|
| F-01 | Medium | Tidak ada 2FA TOTP. Akun admin hanya dilindungi password + throttle; password bocor berarti akses penuh. | Diterima — dicatat di README/`CHANGELOG` sebagai fitur yang sengaja tidak tersedia |
| F-02 | Medium | Transport reset password bawaan menulis tautan ke `storage/app/auth-reset-links.txt` (0600), bukan email. | Diterima untuk dev — produksi wajib mengganti binding `ResetLinkSender` dengan mailer |
| F-03 | Low | Tidak ada daftar session yang dapat dicabut per session. Invalidasi bergantung pada perbandingan hash password, sehingga tidak bisa mematikan satu session lain saja. | Diterima — logout lokal dan reset/ganti password bekerja |
| F-04 | Low | Rate limit memakai kunci IP + path (`REMOTE_ADDR`), bukan akun; di belakang reverse proxy perlu konfigurasi alamat yang benar. Serangan terdistribusi tidak sepenuhnya tertahan. | Diterima — didokumentasikan di `docs/security.md` |
| F-05 | Low | Endpoint yang dikecualikan dari CSRF (`api/*`, `security.csrf_except`) harus benar-benar stateless/Bearer. Menambah endpoint ber-cookie di sana akan membuka CSRF. | Diterima — aturan terdokumentasi |
| F-06 | Low | Upload tidak melakukan antivirus/re-encode; validasi hanya MIME, ukuran, dan piksel. | Diterima — batasan v1 |
| F-07 | Info | Rotasi/retensi audit log dan file backup masih tanggung jawab operator. | Diterima |
| F-08 | Info | Belum ada endpoint `report-uri`/`report-to` untuk pelanggaran CSP. | Diterima |
| F-09 | Info | Tidak ada pentest eksternal, DAST, atau uji fuzzing; cakupan keamanan bergantung pada test yang ada. | Diterima untuk rc; disarankan sebelum `1.0.0` final |

**Tidak ditemukan:** SQL injection pada query builder (nilai selalu binding, identifier
divalidasi), XSS pada view (escaping `e()`/`attr()`), open redirect pada middleware auth,
mass assignment di luar `$fillable`, kebocoran trace di produksi, atau dependency dengan
advisory yang diketahui.

## 4. Rekomendasi sebelum `1.0.0` final

1. Ganti transport reset password ke email dan uji pengiriman nyata.
2. Tambahkan rate limit per akun untuk endpoint login/reset di samping per IP.
3. Pertimbangkan 2FA TOTP untuk role `is_system` (fitur, bukan perbaikan celah).
4. Jalankan pentest eksternal ringan atau DAST terhadap aplikasi contoh sebelum rilis final.
5. Sediakan dokumentasi rotasi audit log dan retensi backup.

## 5. Batas audit

Tidak ada uji beban, uji penetrasi, atau pengujian pada shared hosting/VPS nyata dalam
audit ini. Angka dan status di atas adalah hasil perintah pada 2 Desember 2026 di mesin
pengembangan (PHP 8.4.24, MySQL 9.7.1); hasil dapat berbeda pada matrix CI.
