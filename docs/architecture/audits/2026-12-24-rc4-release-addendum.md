# Addendum rilis `1.0.0-rc4` (24 Desember 2026)

Addendum ini mencatat rilis kandidat keempat setelah perbaikan header keamanan pasca
`1.0.0-rc3`. Laporan audit 1–2 Desember 2026 dan addendum 23 Desember 2026 tidak diubah.

## Isi rilis

Perbedaan dari `1.0.0-rc3` (lihat `CHANGELOG.md` di akar repo):

- `ResponseEmitter` dan router `smile serve` menghapus header `X-Powered-By` sebelum
  mengirim respons, untuk respons dinamis maupun aset statis.
- Router `smile serve` mengirim `X-Content-Type-Options: nosniff` untuk aset statis;
  contoh Nginx di [Deployment](../../deployment.md) dan [Uji VPS](../../vps-test.md)
  menambah blok aset statis dengan header yang sama dan saran `expose_php = Off`.
- Prosedur [Uji VPS](../../vps-test.md) ditambahkan; kontrak API publik (`docs/api-php.md`)
  mencakup config key lewat helper package dan path output stub.
- Tidak ada perubahan API publik, config, skema database, atau migration.
  `UPGRADING.md` di akar repo memuat catatan `1.0.0-rc3` → `1.0.0-rc4`.

## Publikasi

- Monorepo commit `49bb6b9` membawa tag anotasi `1.0.0-rc4`.
- Delapan repo split di-push dengan `main` dan tag `1.0.0-rc4`:

| Paket | Commit split |
|---|---|
| framework | `e8b64d2` |
| cli | `2d94c35` |
| smile | `bceeb92` |
| auth | `adaaa97` |
| ui-generator | `ceba85d` |
| landing-studio | `3aed340` |
| theme-aurora | `532c560` |
| app | `e94f5e5` |

- `bash tools/check-packagist.sh --version=1.0.0-rc4` melaporkan `OK` untuk kedelapan
  paket. Versi `1.0.0-rc`, `1.0.0-rc2`, dan `1.0.0-rc3` tidak diubah dan tetap ada di
  Packagist.
- Push `main` repo `app` memakai `--force` karena templat `smilecore/app` dibangun ulang
  sebagai riwayat baru; tag versi lama tetap utuh dan tidak dipindah.

## Bukti verifikasi

| Pemeriksaan | Hasil |
|---|---|
| Gate lokal (`make check`) | PHPUnit `563 tests, 7039 assertions, 4 skipped`; PHPStan `[OK] No errors`; PHP-CS-Fixer `0 of 365 files`. Empat skip hanya test queue di MariaDB 10.4 lokal. |
| OpenAPI | `bash tools/check-openapi.sh` sinkron (`public/openapi.json`, `docs/openapi.json`). |
| Tautan dokumen | `node docs/.vitepress/scripts/check-links.mjs` lulus (243 tautan, 0 anchor, 69 file). |
| `create-project` bersih | `composer create-project smilecore/app ... 1.0.0-rc4 --stability=RC` dengan `COMPOSER_HOME` baru lulus; `php smile version` → `SmileCore 1.0.0-rc4`; `route:list` 5 route; `doctor` `10 OK, 0 WARN, 0 FAIL`; `.env` mode `0600`, `APP_NAME="rc4 demo"`, `APP_KEY` 64 karakter; `composer audit` tanpa advisory. |
| Database dan server | Database sementara `smilecore_rc4_test`: `migrate` menjalankan 5 migration, `migrate:status` semua `ran`; `php smile serve` menjawab `GET /` → 200 dengan CSP, `X-Request-ID`, `X-Content-Type-Options: nosniff`, tanpa `X-Powered-By`; aset statis 404 juga membawa `nosniff` tanpa `X-Powered-By`. Database sementara dihapus setelah uji. |
| Arsip rilis | `php tools/build-release.php` menghasilkan 7 arsip `1.0.0-rc4`; `shasum -a 256 -c SHA256SUMS` OK. |
| CI pada tag | CI run `52`, Docs run `50`, dan Clean create-project run `6` sukses pada commit `49bb6b9` (tag `1.0.0-rc4`). CI run `53` (`b5734f3`), CI run `54` dan Docs run `52` (`8bc1060`) juga sukses. |

## Batas

Addendum ini menutup bukti rilis paket, bukan gate `1.0.0` final. Yang masih terbuka tetap:
uji VPS nyata, uji ulang shared hosting dengan kode `1.0.0-rc4`, bukti email produksi, dan
keputusan pentest eksternal (lihat
[audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md)).

## Berkas terkait

- [Audit kesiapan gate ADR-0016](2026-12-23-gate-adr-0016-readiness.md)
- [Addendum ZAP baseline](2026-12-23-zap-baseline-addendum.md)
- [Addendum bukti rc3](2026-12-23-rc3-evidence-addendum.md)
- [Panduan rilis](../../release.md), `CHANGELOG.md` di akar repo
