# SmileCore Learning

Materi belajar SmileCore untuk siswa dan pemula. Ditulis dengan bahasa sederhana,
langkah bertahap, contoh yang bisa dijalankan, dan latihan di setiap modul.

Kurikulum ini adalah bagian PHASE 11 (Educational Mode). Dokumentasi teknis untuk
programmer tetap ada di [`docs/`](../README.md); modul di sini menjelaskan hal yang sama
dari sudut pandang orang yang baru belajar.

> **Status: dibekukan untuk pengembangan baru (ADR-0016/D23).** SmileCore fokus ke
> framework lebih dulu. Tidak ada modul, tutorial aplikasi, atau latihan aplikasi baru sampai
> gate framework lulus. PHASE 12 hanya menambahkan navigasi VitePress ke materi yang sudah
> ada; PHASE 12 tidak menulis kurikulum baru. Selama freeze, halaman ini tidak tampil di
> navbar utama; akses langsung lewat `/learning/` tetap tersedia.

## Sebelum mulai

Yang perlu disiapkan:

- PHP 8.3 atau lebih baru (`php -v`).
- Composer (`composer -V`).
- MySQL 8 atau MariaDB 10.6 (bisa memakai XAMPP/Laragon untuk latihan lokal).
- Editor teks (VS Code, Sublime, atau Notepad++).

Tidak perlu Node.js untuk mengikuti modul inti. Node hanya dipakai di modul frontend
(Svelte/Aurora) dan bersifat opsional.

## Peta kurikulum

| # | Topik blueprint | Modul |
|---|---|---|
| 1 | Apa itu framework? | [01 — Dasar framework](01-dasar-framework.md) |
| 2 | Mengenal SmileCore | [01 — Dasar framework](01-dasar-framework.md) |
| 3 | Instalasi | [02 — Instalasi & struktur folder](02-instalasi-dan-struktur.md) |
| 4 | Struktur folder | [02 — Instalasi & struktur folder](02-instalasi-dan-struktur.md) |
| 5 | Routing | [03 — Routing & controller](03-routing-dan-controller.md) |
| 6 | Controller | [03 — Routing & controller](03-routing-dan-controller.md) |
| 7 | Model | [04 — Database, model, migration](04-database-model-migration.md) |
| 8 | Migration | [04 — Database, model, migration](04-database-model-migration.md) |
| 9 | ORM | [04 — Database, model, migration](04-database-model-migration.md) |
| 10 | Relationship | [05 — Relasi & CRUD dengan Bake](05-relasi-dan-crud-bake.md) |
| 11 | CRUD dengan Bake | [05 — Relasi & CRUD dengan Bake](05-relasi-dan-crud-bake.md) |
| 12 | Authentication | [06 — Autentikasi & otorisasi](06-autentikasi-dan-otorisasi.md) |
| 13 | Authorization | [06 — Autentikasi & otorisasi](06-autentikasi-dan-otorisasi.md) |
| 14 | REST API | [07 — REST API](07-rest-api.md) |
| 15 | Svelte 5 | [08 — Frontend Svelte & Aurora](08-frontend-svelte-aurora.md) |
| 16 | Aurora UI | [08 — Frontend Svelte & Aurora](08-frontend-svelte-aurora.md) |
| 17 | Dashboard | [09 — Dashboard admin](09-dashboard-admin.md) |
| 18 | Landing page | [10 — Landing page](10-landing-page.md) |
| 19 | Database security | [11 — Keamanan database](11-keamanan-database.md) |
| 20 | Deployment | [12 — Deployment](12-deployment.md) |

## Urutan belajar yang disarankan

1. **Minggu 1 — dasar**: modul 01–03. Akhiri dengan halaman web pertama yang punya dua route.
2. **Minggu 2 — data**: modul 04–05. Akhiri dengan CRUD Data Siswa yang jalan.
3. **Minggu 3 — keamanan & API**: modul 06–07. Akhiri dengan login dan endpoint JSON.
4. **Minggu 4 — tampilan & publikasi**: modul 08–12. Pilih satu jalur: dashboard admin,
   landing page, atau frontend Svelte.

## Tutorial praktik

| Tutorial | Yang dibangun | Perkiraan waktu |
|---|---|---|
| [Buku Tamu](tutorials/buku-tamu.md) | Form tamu + simpan ke database, sudah ada di skeleton | 60 menit |
| [Data Siswa](tutorials/data-siswa.md) | CRUD lengkap dengan `bake` + REST API | 90 menit |
| [Company Profile](tutorials/company-profile.md) | Website statis multi-halaman dengan Landing Studio | 45 menit |

## Latihan

[`exercises.md`](exercises.md) berisi latihan per modul, tantangan tambahan, dan rubrik
penilaian sederhana untuk guru.

## Bukti tutorial berjalan

Alur inti kedua tutorial dijalankan otomatis pada database uji oleh
`tests/Integration/TutorialWalkthroughTest.php`: `smile new`, pengaturan `.env`, `migrate`,
`db:seed`/`bake`, lalu request HTTP nyata (CSRF, tambah/cari/ubah/hapus, validasi 422, dan
API). Jalankan dengan:

```bash
SMILE_TEST_DB_PASSWORD=... vendor/bin/phpunit tests/Integration/TutorialWalkthroughTest.php
```

Tanpa database uji, test itu di-skip dengan alasan yang jelas.

## Cara memakai materi ini

- Ketik perintahnya sendiri; jangan hanya menyalin. Kesalahan adalah bagian dari belajar.
- Setiap modul punya bagian **Cek pemahaman**. Jawab dulu sebelum lanjut.
- Jika perintah gagal, baca pesan error dari baris pertama, lalu jalankan `php smile doctor`.
- Semua contoh memakai data fiktif. Jangan memasukkan data siswa asli saat latihan.

## Konvensi dokumen

- Perintah dijalankan dari **dalam folder proyek** (tempat ada file `smile`).
- `php smile ...` adalah shim proyek; dari root monorepo gunakan
  `php packages/cli/bin/smile ...`.
- Kode ditulis lengkap agar bisa disalin, tetapi tetap baca penjelasannya.
