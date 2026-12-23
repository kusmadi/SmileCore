# Dokumentasi SmileCore

Dokumentasi dibagi dua jalur yang dibangun dari sumber Markdown yang sama (D15, D19).

## Ruang lingkup produk

SmileCore adalah **super web framework** (posisinya seperti Laravel, tetapi lebih advanced),
bukan aplikasi web, CMS, app builder, atau layanan SaaS. Framework menyediakan HTTP, routing, database/ORM, auth, keamanan, CLI,
generator, dan UI toolkit; aplikasi bisnis tetap ditulis di kode aplikasi (`App\...`).
Contoh dan skeleton di repo adalah bahan belajar/uji, bukan produk yang dikirim.

Batas ini ditetapkan di [ADR-0015](architecture/adr/0015-framework-not-application.md) (D22);
urutan “framework dulu, contoh web kemudian” ditetapkan di
[ADR-0016](architecture/adr/0016-framework-first.md) (D23). Contoh web dan kurikulum
pengembangan baru ditunda sampai gate framework lulus; contoh yang ada hanya untuk test dan
dokumentasi. Selama freeze, navigasi utama situs hanya berisi Panduan, API, dan Arsitektur;
halaman [belajar](learning/README.md) dan [contoh](examples/index.md) tetap dapat diakses
lewat URL langsung. Hasil audit ada di
[laporan audit](architecture/audits/2026-12-01-framework-scope.md).

## Situs dokumentasi (dev-only)

Situs VitePress dibangun dari Markdown ini dan hanya membutuhkan Node di mesin
developer/CI, bukan di server produksi:

```bash
npm --prefix docs ci
npm --prefix docs run docs:dev     # pratinjau lokal
npm --prefix docs run docs:check   # periksa tautan + anchor, lalu build
```

Hasil build ada di `docs/.vitepress/dist/` dan dapat diunggah sebagai file statis.
ADR-0014 mencatat batasannya; deploy hosting belum dijalankan.

## Developer documentation

Untuk programmer yang memasang, memperluas, dan mengoperasikan SmileCore.

| Dokumen | Isi |
|---|---|
| [CLI (`smile`)](cli.md) | Command, flag global, exit code, generator, config cache |
| [Bake](bake.md) | Mode generator, definisi field, alur plan/write, proteksi file |
| [Auth & RBAC](auth.md) | Session, throttle, reset password, role/permission, token API |
| [Landing Studio](landing-studio.md) | Section, template, editor, build, publikasi, rollback |
| [REST API & OpenAPI](api.md) | Versi API, envelope, `ListQuery`, token, OpenAPI |
| [API PHP publik](api-php.md) | Daftar kelas/interface publik, stabilitas, kebijakan BC |
| [Frontend Aurora](frontend.md) | Token, shell, komponen Svelte 5, build aset |
| [Theme Aurora (paket)](theme-aurora.md) | Distribusi aset, publish dari PHP, token, build/verifikasi |
| [UI generator](ui-generator.md) | `make:admin`, `bake --ui`, dashboard, permission |
| [Event, Queue, Notifikasi](integration.md) | Event, driver queue, channel notifikasi, webhook |
| [Security & Performance](security.md) | Middleware, CSP/CORS, rate limit, upload, audit, benchmark |
| [Testing](testing.md) | Suite PHPUnit, database test, OpenAPI, dokumentasi, Aurora, E2E, CI |
| [Deployment](deployment.md) | Shared hosting, `.env`, permission, cron, backup, checklist |
| [Uji VPS (Nginx + PHP-FPM)](vps-test.md) | Verifikasi VPS nyata: FPM, HTTPS, cron, backup, benchmark |
| [Rilis & publikasi](release.md) | Arsip paket, checksum, publikasi Packagist, `create-project` |
| [Blueprint](architecture/blueprint.md) | Arsitektur dan aturan pengembangan |
| [Keputusan](architecture/decisions.md) | Register D1–D23 |
| [ADR](architecture/adr/) | Catatan keputusan per topik |
| [Rencana situs dokumentasi](architecture/plans/vitepress-docs-site.md) | Rencana PHASE 12 untuk VitePress dev-only (dilaksanakan 1 Desember 2026; deploy hosting belum dijalankan) |

Panduan paket juga tersedia di `packages/*/README.md` (mis. `packages/framework`,
`packages/cli`, `packages/smile`, `packages/auth`, `packages/landing-studio`,
`packages/theme-aurora`).

## Student documentation

Untuk siswa dan pemula: bahasa sederhana, langkah bertahap, latihan, dan mini project.

- [Kurikulum dan peta belajar](learning/README.md)
- [Tutorial Buku Tamu](learning/tutorials/buku-tamu.md)
- [Tutorial Data Siswa](learning/tutorials/data-siswa.md)
- [Tutorial Company Profile](learning/tutorials/company-profile.md)
- [Latihan dan rubrik](learning/exercises.md)

## Contoh aplikasi

- `examples/DataSiswa` — CRUD + API hasil `bake`, lengkap dengan schema, migration,
  seeder, dan README yang bisa diikuti.
- Skeleton `smile new` — aplikasi Buku Tamu yang dipakai di tutorial pertama.

Indeks contoh: [halaman contoh](examples/index.md).

## Konvensi

- Semua contoh perintah dijalankan dari folder proyek (tempat ada `smile`).
- Dari root monorepo, gunakan `php packages/cli/bin/smile ...`.
- Dokumen berbahasa Indonesia; nama kelas, perintah, dan kode tetap bahasa aslinya.
- Setiap fitur yang didokumentasikan punya test otomatis di `tests/`.
