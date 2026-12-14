# ADR-0006 — Auth web berbasis session cookie + API token opaque

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D10
- **Menggantikan:** —

## Konteks

SmileCore melayani dua kelas klien: browser (aplikasi admin, dashboard, CRUD) dan integrasi mesin (mobile app, webhook konsumen, layanan pihak ketiga). Satu mekanisme untuk keduanya biasanya berarti JWT untuk semua — keputusan yang populer tetapi bermasalah di target kita:

- JWT tidak dapat dicabut seketika (logout, suspend, ganti password) tanpa daftar blokir server-side, yang menghapus manfaat stateless-nya.
- Penyimpanan token di browser (localStorage) membuka jalan XSS menjadi pencurian sesi permanen.
- Shared hosting tidak menyediakan secret rotation yang rapi; `APP_KEY` tunggal membuat rotasi kunci JWT menyakitkan.

## Keputusan

1. **Web first-party memakai session cookie** (PHP session), dengan `HttpOnly`, `Secure` saat HTTPS, `SameSite=Lax`, `Path=/`.
2. Session ID diregenerasi saat login dan saat privilege berubah (`session_regenerate_id(true)`); session lama dihapus. Idle timeout dan absolute timeout diterapkan.
3. CSRF memakai synchronizer token per session, dibandingkan dengan `hash_equals()`; header `X-CSRF-TOKEN` diterima untuk request JSON. Middleware menolak semua non-GET tanpa token valid.
4. Driver session: `files` (default shared hosting) atau `database` (opsional; memungkinkan "logout dari semua perangkat" dan audit).
5. **API memakai token opaque**, bukan JWT: 40+ karakter dari `random_bytes`, dikirim `Authorization: Bearer`, disimpan sebagai SHA-256 di `api_tokens` beserta `abilities` (JSON), `last_used_at`, dan `expires_at`. Perbandingan hash memakai `hash_equals()`.
6. Remember-me memakai pola `selector:validator`: selector dicari, validator dibandingkan terhadap hash tersimpan, dan token dirotasi setiap pemakaian.
7. 2FA TOTP (RFC 6238) lewat `spomky-labs/otphp` (opsional, hanya bila fitur 2FA diinstal) + 10 recovery code sekali pakai yang di-hash.
8. Tidak ada penyimpanan token sensitif di `localStorage`; token API hanya untuk klien non-browser atau dikirim lewat header dari kode aplikasi.

## Konsekuensi

**Positif**

- Logout, suspend, dan ganti password benar-benar mencabut akses seketika.
- Tidak ada kriptografi token buatan sendiri; token opaque tidak dapat dipalsukan tanpa akses database.
- Cookie `HttpOnly` tidak dapat dibaca JavaScript, mempersempit dampak XSS.

**Negatif / biaya**

- Session membutuhkan state (file/DB); tidak cocok untuk multi-region tanpa shared storage — di luar cakupan v1 (D11/D12).
- Aplikasi mobile harus mengelola token API sendiri (simpan di keychain/keystore), bukan cookie.
- Driver `database` menambah beban query per request; default tetap `files`.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| JWT untuk web | Tidak dapat dicabut; penyimpanan di browser rentan XSS |
| JWT + refresh token di cookie | Kompleksitas ganda tanpa manfaat bagi target pengguna |
| Basic auth untuk API | Tidak mendukung abilities/expiry; kredensial ikut terkirim setiap request |
| OAuth2 server penuh di inti | Berlebihan untuk v1; dapat menjadi package terpisah nanti |

## Rujukan

- `docs/architecture/blueprint.md` §9, §13.1 (no. 3, 4, 5, 13)
- D10 di `docs/architecture/decisions.md`
