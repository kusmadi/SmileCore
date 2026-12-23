# Addendum DAST ZAP baseline (23 Desember 2026)

Addendum ini melengkapi [audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md)
dan menggantikan catatan "ZAP baseline belum" pada butir keamanan lanjutan. Laporan audit
1–2 Desember 2026 tidak diubah.

## Lingkup

- Target: aplikasi contoh `examples/DataSiswa` di `http://127.0.0.1:8000/` memakai
  `php smile serve` (PHP 8.4.23 XAMPP, database lokal).
- Alat: OWASP ZAP 2.17.1 baseline scan (`zap-baseline.py`, spider 2 menit, passive scan).
  Karena Docker tidak tersedia, ZAP dijalankan sebagai proses Java lokal dengan penyesuaian
  sementara di `/tmp` (script dari tag `v2.17.1`, host loopback, tanpa mengubah kode proyek).
- Sifat: scan pasif tanpa login, bukan pentest dan bukan uji beban. Fitur admin/terautentikasi
  tetap dicakup test E2E terpisah.

## Hasil

Perintah yang dipakai:

```bash
tools/dast-local.sh --port=8000 --tool=zap \
  --zap-bin=/tmp/zap/scripts/zap-baseline.py --out=/tmp/zap/report
```

| Run | Hasil | Catatan |
|---|---|---|
| Sebelum perbaikan | 1 High, 1 Medium, 3 Low, 2 Info (exit 2) | Menemukan `X-Content-Type-Options` hilang pada aset CSS statis |
| Sesudah perbaikan header statis | 1 High, 1 Medium, 1 Low, 2 Info (exit 2) | Temuan header aset statis hilang |
| Sesudah penghapusan `X-Powered-By` | 0 High, 1 Medium, 0 Low, 2 Info (exit 2) | Temuan versi PHP dan `X-Powered-By` hilang |

Triage temuan run terakhir:

| Temuan | Risiko | Status | Catatan |
|---|---|---|---|
| PHP Version with Known Vulnerabilities | High | Ditutup di header | PHP lokal 8.4.23 mengirim `X-Powered-By: PHP/8.4.23`; database ZAP mencatat CVE untuk versi itu. `ResponseEmitter` dan router `smile serve` kini menghapus header tersebut, jadi run 3 tidak lagi mendeteksinya. Versi PHP server tetap harus memakai rilis patch terbaru dan `expose_php = Off` (lihat [Deployment](../../deployment.md)). |
| CSP: `style-src unsafe-inline` | Medium | Trade-off terdokumentasi | Disengaja untuk style inline; script tetap memakai nonce. Lihat [Keamanan §2](../../security.md). Bisa dihapus lewat `csp.directives.style-src` bila aplikasi tidak memakai style inline. |
| Server Leaks Information via `X-Powered-By` | Low | Ditutup | Header dihapus di `ResponseEmitter` dan router `smile serve`; run 3 tidak lagi menemukannya. |
| `X-Content-Type-Options` Header Missing pada `/assets/aurora/aurora.css` | Low | **Diperbaiki** | Router `smile serve` kini mengirim `X-Content-Type-Options: nosniff` untuk berkas statis; contoh Nginx di [Deployment](../../deployment.md) dan [Uji VPS](../../vps-test.md) ditambah blok aset statis dengan header yang sama. Run ulang tidak lagi menemukan temuan ini. |
| Session Management Response Identified | Info | Informasi | Cookie `smile_session` dikenali ZAP; atribut `Secure`, `HttpOnly`, `SameSite=Lax` sudah diperiksa di test dan live. |
| User Controllable HTML Element Attribute (Potential XSS) | Info | Hotspot, bukan temuan | Parameter `dir`/`sort` muncul di hidden input `/students`; view contoh memakai `$this->e()` untuk meng-escape nilai. |
| Timestamp Disclosure - Unix | Low | Data contoh | Timestamp pada data contoh API; tidak sensitif dan tidak muncul di run ulang. |

## Tindak lanjut setelah run

- `ResponseEmitter` dan router `smile serve` memanggil `header_remove('X-Powered-By')`
  sebelum mengirim respons, sehingga header versi PHP tidak bocor meskipun
  `expose_php = On` (diuji di `tests/Unit/Http/ResponseEmitterTest.php` dan
  `VersionServeCommandTest`; cek `curl -sI` pada respons dinamis dan aset statis tidak lagi
  menampilkan `X-Powered-By`). Run ZAP ulang mengonfirmasi hasil 0 High dan 0 Low.

## Batas

- Baseline belum memeriksa jalur terautentikasi (admin, API token) dan belum berjalan di
  balik TLS/Nginx VPS.
- Header versi PHP sudah ditutup di aplikasi. Versi PHP server tetap harus memakai rilis
  patch terbaru dan `expose_php = Off`; langkah verifikasinya ada di
  [Uji VPS](../../vps-test.md).
- Pentest eksternal independen belum dilakukan; keputusan menjalankan atau menerima risiko
  secara tertulis tetap terbuka.

## Berkas terkait

- [Audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md)
- [Addendum bukti rc3](2026-12-23-rc3-evidence-addendum.md)
- [Keamanan](../../security.md), [Deployment](../../deployment.md),
  [Uji VPS](../../vps-test.md)
