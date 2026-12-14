# ADR-0011 — Admin UI generator: SPA ter-hash di `/admin`, API admin terpisah, berkas per resource

- **Status:** Diterima
- **Tanggal:** 2026-11-30
- **Keputusan terkait:** D4, D6, D8, D14, D16
- **Menggantikan:** —

## Konteks

PHASE 8 harus memenuhi acceptance "developer dapat membuat admin interface melalui CLI"
(blueprint §43–§48), tanpa menambah dependency runtime, tetap ramah shared hosting, dan tanpa
melemahkan model keamanan PHASE 4–6. Tiga keputusan tidak dapat ditunda:

1. Bagaimana panel admin di-serve: multi-page server-rendered, SPA dengan router history, atau
   SPA dengan hash routing?
2. Endpoint mana yang dipakai panel: `/api/*` yang sudah ada, atau jalur terpisah?
3. Bagaimana beberapa resource CRUD berbagi satu shell tanpa saling menimpa saat generator
   dijalankan berulang?

## Keputusan

1. **SPA hash routing pada satu route `/admin`.** `#/students/1/edit` tidak pernah dikirim ke
   server, sehingga tidak perlu aturan rewrite/fallback tambahan (penting untuk shared hosting
   dan Apache tanpa `mod_rewrite` khusus). Konsekuensinya URL admin memakai `#`, dan panel
   tidak di-SSR — dapat diterima karena area privat `noindex, nofollow`.
2. **API admin di `/admin/api/*`.** `/api/*` adalah API stateless berbasis token dan
   dikecualikan dari CSRF; memakai jalur itu untuk panel berbasis sesi akan membuka CSRF.
   Route admin memakai `Authenticate` + `can:<resource>.<action>`, dan klien mengirim
   `X-CSRF-TOKEN`. Kontrak `/api/*` tidak berubah.
3. **Berkas per resource + agregasi Vite, bukan blok marker bersama.** `bake crud --ui`
   menulis `pages/<Model>.routes.ts` dan `navigation/<table>.ts`; `routing.ts`/`navigation.ts`
   menggabungkannya dengan `import.meta.glob`. Tidak ada `App.svelte` atau `routes/admin.php`
   yang perlu di-merge per resource, sehingga menjalankan generator untuk resource baru tidak
   menimpa menu/rute sebelumnya dan tidak memerlukan format komentar marker di markup Svelte.
4. **Generator memakai `GenerationPlan` milik `smilecore/bake`.** Semua jaminan yang sudah
   diuji untuk `bake` berlaku: rencana ditulis lebih dulu, `--dry-run` tidak menyentuh disk,
   konflik menghentikan seluruh penulisan dengan exit `7`, `--force` membuat `.bak.<timestamp>`,
   dan `bake.lock` mencatat hash hasil generator.
5. **Aset admin dibangun dengan nama berkas tetap** (`app.js`, `app.css`, `chunk-[name].js`)
   ke `public/assets/admin`, sehingga view PHP menautkannya tanpa membaca manifest Vite dan
   tanpa langkah build saat deploy — build dilakukan developer, bukan server.
6. **Dashboard config-driven dan fail-soft.** `config/dashboard.php` hanya berisi agregat
   (COUNT, tren bulanan, beberapa baris terbaru); entri divalidasi, difilter permission, dan
   entri yang tabelnya hilang dilewati agar satu skema usang tidak mematikan seluruh dasbor.

## Konsekuensi

**Positif**

- Satu perintah menghasilkan panel yang dapat langsung dibangun dan dipakai; tidak ada
  scaffolding yang harus ditulis tangan per proyek.
- Tidak ada dependency runtime baru di framework; aplikasi hasil generate memakai Svelte 5 +
  Vite hanya saat build.
- Tidak ada jalur CSRF baru, dan otorisasi tetap ditegakkan di server meskipun UI menyembunyikan
  tombol.
- Penambahan resource bersifat aditif: tidak ada penggabungan teks yang dapat merusak berkas
  developer.

**Negatif / kompromi**

- URL memakai hash dan panel tidak SEO-friendly/SSR — sesuai sifat area privat.
- Aplikasi hasil generate membutuhkan Node saat build; tanpa build, view menampilkan petunjuk
  yang jelas alih-alih halaman rusak.
- Relasi, upload, dan editor kaya sudah di-generate (dropdown relasi, editor JSON, upload
  lewat `Upload`, editor Markdown), tetapi label relasi memakai kolom `name`, pilihan
  dibatasi 200 baris, dan rich text disimpan sebagai Markdown, bukan HTML ter-sanitasi.
- `--force` tetap dapat menimpa kustomisasi developer (dengan backup); `config/dashboard.php`
  dikecualikan dan tidak pernah ditimpa.

## Alternatif yang ditolak

- **History routing + fallback PHP:** membutuhkan rewrite/fallback yang tidak seragam di
  shared hosting dan menambah permukaan error 404.
- **Memakai `/api/*` untuk panel:** melanggar pengecualian CSRF yang sengaja dibuat untuk API
  token.
- **Merge blok `@bake` di `App.svelte`/`routes/admin.php`:** rapuh untuk markup Svelte dan
  membuat urutan generate menentukan hasil; agregasi per berkas lebih sederhana dan idempoten.
- **Server-rendered admin (PHP view per halaman):** menduplikasi logika tabel/form di dua
  tempat dan tidak memakai Aurora Shell yang sudah menjadi baseline PHASE 7.
