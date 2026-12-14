# ADR-0001 — Baseline PHP 8.3 (diuji 8.3–8.6)

- **Status:** Digantikan oleh [ADR-0017](0017-php-baseline-8.5.md)
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D1, D16, D18
- **Menggantikan:** —
- **Digantikan oleh:** [ADR-0017 — Baseline PHP 8.5](0017-php-baseline-8.5.md) (6 Des 2026)

## Konteks

SmileCore menargetkan shared hosting Indonesia sebagai kelas target utama. Panel hosting umum (cPanel, DirectAdmin) masih banyak menyediakan PHP 8.3, sementara PHP 8.2 mencapai EOL 31 Desember 2026 dan PHP 8.6 baru dirilis 19 November 2026.

Kita perlu satu versi minimum yang (a) masih menerima patch keamanan cukup lama, (b) tersedia di hosting nyata, dan (c) cukup modern agar tidak menulis kode warisan.

## Keputusan

1. `composer.json` semua package menetapkan `"php": ">=8.3"`.
2. Versi kanonis untuk pengembangan dan job CI utama: **PHP 8.5**.
3. Matriks uji CI: **8.3, 8.4, 8.5, 8.6** — 8.6 diuji sebagai *forward compatibility*, bukan target minimum.
4. Fitur bahasa yang boleh dipakai: `readonly` class, typed class constants, enum, `json_validate()`, first-class callable, constructor promotion, named arguments, `never`, intersection types.
5. Dilarang di `packages/*/src`: sintaks khusus 8.4+ — property hooks, asymmetric visibility, `new Foo()->bar()` tanpa tanda kurung. Penegakan lewat PHPStan + review, bukan hanya dokumentasi.

## Konsekuensi

**Positif**

- Dukungan keamanan PHP 8.3 berlaku sampai 31 Desember 2027, sehingga rilis 1.0 punya masa hidup aman.
- Kode tetap dapat dijalankan di hosting yang belum menyediakan 8.4/8.5.
- CI 4 versi mendeteksi regresi kompatibilitas lebih awal.

**Negatif / biaya**

- Tidak bisa memakai property hooks (8.4) yang memperpendek boilerplate ORM; ditunda sampai baseline naik di 2.0.
- Empat job CI PHP × tiga database berbiaya waktu; matriks dipangkas ke kombinasi representatif (detail di workflow).

**Aturan naik baseline:** hanya di rilis MAJOR, dengan ADR baru, `UPGRADING.md`, dan `smile upgrade:check` yang mendeteksi pola tidak kompatibel.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| PHP 8.4 minimum | Memutus hosting yang belum menyediakan 8.4; keuntungan fitur tidak sepadan |
| PHP 8.2 minimum | EOL 31 Des 2026 — kurang dari dua bulan dari tanggal keputusan |
| PHP 8.5 minimum | Terlalu agresif untuk target shared hosting |

## Rujukan

- `docs/architecture/blueprint.md` §5.1
- php.net/supported-versions.php (per 28 Nov 2026)
- D1, D16, D18 di `docs/architecture/decisions.md`
