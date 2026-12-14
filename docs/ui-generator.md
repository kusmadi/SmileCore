# Admin UI generator (PHASE 8)

`smilecore/ui-generator` membuat panel admin Svelte 5 di atas Aurora UI dari CLI.
Tidak ada kode admin yang ditulis tangan untuk setiap proyek, dan tidak ada Node di server
produksi: hasil generator adalah aset statis + route PHP biasa.

```bash
php smile make:admin                       # shell admin + dashboard + profil + pengaturan
php smile make:admin --title="Admin Sekolah" --theme=aurora-dark
php smile make:dashboard                   # halaman + endpoint agregat saja
php smile bake crud Student --ui           # halaman list/form/detail + API admin
```

Semua perintah mendukung `--dry-run` (cetak rencana, tidak menulis) dan `--force`
(timpa berkas hasil generator yang sudah diubah, dengan `.bak.<timestamp>`). Konflik tanpa
`--force` mengembalikan exit code `7` sebelum satu berkas pun ditulis — perilaku yang sama
dengan `bake` karena keduanya memakai `SmileCore\Smile\GenerationPlan`.

## Prasyarat

- `php smile auth:install` sudah dijalankan (`config/auth.php` ada). Tanpa itu perintah
  berhenti dengan exit code `8` dan pesan yang menyebut perintah yang harus dijalankan.
- Node hanya untuk membangun aset admin:

```bash
cd resources/js/admin
npm install
npm run build      # public/assets/admin/{app.js,app.css}
```

`package.json` hasil generate memakai `@smilecore/aurora` lewat path lokal
(`file:../../../vendor/smilecore/theme-aurora`); ganti dengan versi registry saat package
dipublikasikan, atau pakai `--aurora-path` untuk monorepo dengan layout berbeda.

## Yang dihasilkan `make:admin`

| Path | Isi |
|---|---|
| `resources/js/admin/` | aplikasi Vite + Svelte 5 (`src/main.ts`, `api.ts`, `bootstrap.ts`, `navigation.ts`, `routing.ts`, `App.svelte`, `pages/*`) |
| `resources/views/admin.php` | view PHP yang menyuntikkan bootstrap JSON dan menautkan aset |
| `app/Controllers/AdminController.php` | mengirim user, permission, CSRF token, URL login/logout, tema |
| `app/Http/Api/V1/DashboardController.php` | endpoint agregat `/admin/api/dashboard` |
| `config/dashboard.php` | metrik, chart, aktivitas terbaru, tautan cepat (optional: tidak pernah ditimpa) |
| `routes/admin.php` | halaman `/admin` + route dashboard |
| `config/http.php` | menambah `routes/admin.php` ke daftar route (idempoten) |

Panel adalah satu route `/admin` dengan hash routing (`#/`, `#/students`, `#/students/1/edit`),
sehingga tidak ada konfigurasi rewrite tambahan di shared hosting dan tidak ada request HTML
per navigasi. Tema awal `aurora|aurora-dark|aurora-light` dipetakan ke `system|dark|light`;
pengguna tetap dapat menggantinya lewat theme switcher (disimpan di `localStorage`).

Halaman bawaan: dasbor (kartu statistik, chart SVG, aktivitas, tautan cepat), profil,
pengaturan tampilan, notification center, command palette `⌘K`/`Ctrl+K`, dan 404 di dalam shell.

## Yang dihasilkan `bake crud <Model> --ui`

`--ui` menyertakan `--api` secara implisit, karena halaman admin membutuhkan endpoint JSON.

| Path | Isi |
|---|---|
| `resources/js/admin/src/pages/<Model>List.svelte` | DataTable server-side: `q`, `sort`, `dir`, `page`; aksi detail/ubah/hapus; dialog konfirmasi; empty/loading/error |
| `resources/js/admin/src/pages/<Model>Form.svelte` | create + edit dari rute yang sama; kontrol per tipe field; galat 422 per kolom |
| `resources/js/admin/src/pages/<Model>Detail.svelte` | definisi field, tombol ubah/hapus, penanganan 404 |
| `resources/js/admin/src/pages/<Model>.routes.ts` | pola rute hash untuk resource ini |
| `resources/js/admin/src/navigation/<table>.ts` | menu dengan `permission: '<table>.view'` |
| `routes/admin/<table>.php` | 5 route API admin dengan middleware `Authenticate` + `can:<table>.<aksi>`; route opsi relasi dan upload bila dipakai |
| `app/Http/Api/V1/<Model>OptionsController.php` | hanya bila ada `foreignId` ber-`references`: pilihan dropdown relasi (`id` + `name`) |
| `app/Http/Api/V1/<Model>UploadController.php` | hanya bila ada field `file`: endpoint unggah memakai `SmileCore\Storage\Upload` |
| `config/http.php` | menambah route resource (idempoten) |

`App.svelte` **tidak** diedit per resource: `routing.ts` dan `navigation.ts` menggabungkan
berkas `pages/*.routes.ts` dan `navigation/*.ts` dengan `import.meta.glob` milik Vite. Karena
itu menambah resource kedua, ketiga, dan seterusnya tidak menimpa menu/rute resource
sebelumnya, dan tidak ada marker blok yang perlu dijaga.

Pemetaan field → kontrol form:

| Tipe field | Kontrol |
|---|---|
| `string` | `Input` (`type=email` bila nama memuat `email`, `maxlength` bila ada panjang) |
| `text` | `Textarea` |
| `json` | editor JSON: `Textarea` monospace, tombol **Rapikan**, validasi `JSON.parse` sebelum kirim |
| `richText` | editor Markdown: toolbar tebal/miring/judul/daftar/tautan di atas `Textarea` |
| `file` | `FileUpload`; berkas diunggah ke endpoint resource, path-nya disimpan di kolom |
| `foreignId` + `references` | `Select` dari endpoint opsi relasi (bukan input angka) |
| `integer`, `bigInteger`, `foreignId` tanpa `references`, `decimal` | `Input type=number` (`step=1`/`0.01`) |
| `date` | `Input type=date` |
| `dateTime`, `timestamp` | `Input type=datetime-local` |
| `enum` | `Select` dari nilai schema |
| `boolean` | `Switch` |

Primary key tidak ditampilkan sebagai input; ID hanya muncul di halaman detail.

### Relasi asing

`foreignId` yang punya `references` (mis. `'references' => 'class_rooms.id'`) dirender sebagai
dropdown. Generator menulis satu `GET /admin/api/<route>/options/{field}` (permission
`<table>.view`) yang membaca maksimal 200 baris `id` + kolom `name` dari tabel tujuan. Bila
tabel tujuan memakai kolom label lain, ubah `RELATIONS` di `<Model>OptionsController.php`.
Form memuat semua pilihan sekaligus saat halaman dibuka dan menampilkan peringatan bila
gagal dimuat; nilai yang dikirim tetap string dan divalidasi `integer` di server.

### JSON

Field `json` dikirim sebagai objek/array, bukan string. Form mempertahankan teks agar bisa
diedit, menyediakan tombol **Rapikan** untuk pretty-print, dan menolak submit bila
`JSON.parse` gagal sebelum request dikirim. Server tetap otoritatif: aturan validasi `json`
(di service hasil generate) menerima body JSON API maupun teks dari form web, dan menjawab
`<field> harus berisi JSON yang valid.` bila struktur rusak. Kolom `json` juga tampil
sebagai JSON di tabel dan halaman detail, tidak lagi `[object Object]`.

### Upload berkas

Field `file` menyimpan path hasil unggahan. `FileUpload` Aurora mengirim multipart ke
`POST /admin/api/<route>/upload` (permission `<table>.create`) yang memakai
`SmileCore\Storage\Upload`: MIME dideteksi dari isi berkas, nama diacak, dan tipe/ukuran
mengikuti `config/storage.php` (`uploads.mime`, `uploads.max_bytes`). `StorageServiceProvider`
harus terdaftar di aplikasi. Endpoint memakai permission `<table>.create`; pengguna yang
hanya boleh mengubah data tetap memerlukan permission itu untuk mengganti berkas. Halaman detail hanya menampilkan path; menyajikan berkas ke
browser (route download atau disk publik) tetap keputusan aplikasi.

### Rich text

Field `richText` memakai editor Markdown: toolbar menyisipkan `**tebal**`, `_miring_`,
`## judul`, `* daftar`, dan `[teks](tautan)` ke textarea. Nilai disimpan apa adanya sebagai
teks, jadi tidak ada HTML yang di-`{@html}` dan tidak membuka celah XSS. Untuk menampilkan
hasil terformat, render Markdown di aplikasi (mis. saat membaca baris) atau ubah field ke
HTML dengan sanitizer pilihan Anda — generator tidak menebak kebijakan HTML.

## Permission

Generator menulis pengecekan `can('<table>.view|create|update|delete')` di UI (menu, tombol,
aksi baris) dan middleware yang sama di server. UI hanya menyembunyikan tombol; keputusan
akhir tetap di route. Buat permission-nya secara eksplisit:

```bash
php smile make:permission students.view
php smile make:permission students.create
php smile make:permission students.update
php smile make:permission students.delete
php smile role:grant Admin students.view
```

Permission `*` atau role `is_system` tetap berlaku seperti pada PHASE 5.

## Mengapa `/admin/api/*`, bukan `/api/*`

`/api/*` adalah API stateless PHASE 4: token-based, dan karenanya dikecualikan dari CSRF.
Panel admin memakai sesi; kalau ia memakai `/api/*`, cookie sesi akan menjadi jalur CSRF.
Karena itu seluruh endpoint admin berada di `/admin/api/*`, tidak termasuk pengecualian CSRF,
dan `api.ts` mengirim `X-CSRF-TOKEN` pada setiap permintaan tulis. Tidak ada perubahan pada
kontrak `/api/*`.

## Dashboard

`config/dashboard.php` dibaca `DashboardController` dan hanya berisi agregat:

- `metrics`: `table`, `where` opsional (kolom + nilai skalar), `permission`, `icon`.
- `charts`: `table`, `date_column`, `months` (1–24, default 6), `type` `line|bar`.
- `recent`: `table`, `title_column`, `time_column`, `meta_column`, `limit` (1–20), `permission`.
- `quick_actions`: `label`, `href` (hash admin), `icon`, `permission`.

Nama tabel/kolom divalidasi dengan `^[A-Za-z_][A-Za-z0-9_]*$` sebelum masuk SQL; entri yang
tabelnya belum ada dilewati (dasbor tetap tampil), bukan membuat seluruh halaman gagal. Tidak
ada `SELECT *`: hanya `COUNT(*)`, satu query `DATE_FORMAT` per chart, dan beberapa baris
terbaru. Endpoint mengembalikan data sesuai permission pengguna yang login.

## Siklus kerja yang disarankan

```bash
php smile auth:install
php smile make:admin --title="Admin Sekolah"
php smile bake crud Student --ui          # ulangi untuk setiap resource
cd resources/js/admin && npm install && npm run build
php smile serve
```

Setelah mengubah schema atau menjalankan `bake crud` lagi, jalankan `npm run build` ulang.
`npm run check` (svelte-check) tersedia di aplikasi hasil generate.

## Batasan yang diketahui

- Label dropdown relasi memakai kolom `name`; tabel tanpa kolom itu perlu menyesuaikan
  `RELATIONS` di `<Model>OptionsController.php`. Pilihan dibatasi 200 baris pertama dan
  belum ada pencarian relasi di dalam dropdown.
- Editor rich text menyimpan Markdown, bukan HTML ter-sanitasi; rendering Markdown adalah
  tanggung jawab aplikasi.
- Upload belum punya penghapusan berkas otomatis, preview gambar, atau pengelolaan berkas;
  halaman detail menampilkan path saja. Berkas mengikuti aturan `config/storage.php`.
- Belum ada date range atau aksi massal di halaman CRUD hasil generator (DataTable Aurora
  sendiri mendukung pemilihan baris).
- Tidak ada SSR/SEO untuk panel; ini memang area privat (`noindex, nofollow`).
- Uji browser memakai Chromium (Playwright) pada aplikasi sementara; varian browser lain
  belum masuk matriks CI.

## Verifikasi yang dijalankan

- `tests/Integration/UiGeneratorTest.php` (6 test): prasyarat Auth, isi semua berkas admin,
  CRUD + route admin, dropdown relasi + editor JSON + upload + rich text (termasuk eksekusi
  `UploadController` hasil generate ke disk sementara), dashboard tetap config-driven dan
  tidak menimpa config developer, `--dry-run` tidak menulis, konflik → exit `7`, `--force`
  membuat `.bak`, serta lint `php -l` untuk semua berkas PHP hasil generate.
- `tests/Integration/BakeCrudTest.php`: field `json` menerima teks form dan array API,
  menolak JSON rusak dengan 422, dan mengembalikan objek pada resource API.
- Build nyata aplikasi hasil generate (admin + satu resource CRUD) di folder sementara:
  `npm install`, `svelte-check` **0 error / 0 warning**, `vite build` sukses.
- `tests/e2e/` (Playwright, 3 test): aplikasi fixture dibangun lewat CLI nyata di
  `127.0.0.1:8123` dengan database `smilecore_e2e` yang dihapus/dibuat ulang. Cakupan:
  redirect tamu → login sesi, navigasi hash tanpa reload, create/edit/delete dari UI,
  validasi 422 per kolom, 401 API tanpa sesi, daftar/422/create/delete lewat `/admin/api/*`,
  dan API publik `/api/v1`. Dijalankan di CI (`.github/workflows/ci.yml`).
- Seluruh suite PHP: 286 test / 1764 assertion lulus; PHPStan tanpa error; PHP-CS-Fixer
  bersih.
