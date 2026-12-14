# Rencana — Situs dokumentasi VitePress (PHASE 12)

Status: **dilaksanakan (dev-only, 1 Desember 2026).** Menyusul penundaan di
[ADR-0014](../adr/0014-educational-mode.md) (D15/D19/D21). Situs dibangun dan diuji di
lokal/CI; deploy ke hosting belum dijalankan (lihat §Pelaksanaan).

## Tujuan

Menyajikan `docs/` sebagai situs statis yang:

- memakai **VitePress hanya di mesin developer/CI**;
- memiliki navigasi kurikulum 12 modul, 3 tutorial, dan latihan;
- memiliki pencarian lokal tanpa layanan berbayar;
- menggagalkan build bila ada tautan mati;
- menghasilkan HTML/CSS/JS statis yang dapat diunggah ke shared hosting **tanpa Node,
  PHP, atau database di server tujuan**.

## Batasan

- Tidak menambah dependency Node ke `composer.json`, `public/`, atau runtime aplikasi.
- Tidak memakai Algolia, layanan pencarian berbayar, atau kredensial.
- Sumber kebenaran tetap Markdown di `docs/`; tidak ada konten ganda yang dipelihara manual.
- `tests/Integration/LearningModeTest.php` tetap menjadi penjaga cepat tanpa Node.
- Situs adalah dokumentasi, bukan bagian dari aplikasi PHP yang di-deploy ke `public/`.

## Struktur file yang akan ditambahkan

```text
docs/
├── .vitepress/
│   ├── config.mts              # konfigurasi situs + theme
│   ├── sidebar.ts             # data sidebar kurikulum & referensi
│   └── scripts/
│       └── check-links.mjs     # pemeriksa tautan + anchor
├── examples/
│   └── index.md                # halaman jembatan ke contoh di repo
├── architecture/adr/
│   └── index.md                # indeks ADR (menggantikan tautan direktori)
└── package.json                # devDependencies: vitepress (pin), scripts
```

Tambahan di root repo: entri `.gitignore` untuk `docs/node_modules/`,
`docs/.vitepress/cache/`, dan `docs/.vitepress/dist/`.

## 1. Konfigurasi VitePress dev-only

`docs/package.json`:

```json
{
  "name": "@smilecore/docs",
  "private": true,
  "engines": { "node": ">=20" },
  "scripts": {
    "docs:dev": "vitepress dev",
    "docs:build": "vitepress build",
    "docs:check": "node .vitepress/scripts/check-links.mjs && vitepress build"
  },
  "devDependencies": {
    "vitepress": "1.6.4"
  }
}
```

Versi di-pin (bukan `^`) agar build dokumentasi tidak berubah diam-diam. Dependency hanya
di `devDependencies`; tidak ada `postinstall` yang menyentuh `public/` atau `vendor/`.

`docs/.vitepress/config.mts`:

```ts
import { defineConfig } from 'vitepress'
import { architectureSidebar, developerSidebar, learningSidebar } from './sidebar'

const repo = 'https://github.com/ORG/REPO' // ganti dengan remote sebenarnya

export default defineConfig({
  lang: 'id-ID',
  title: 'SmileCore',
  description: 'Panduan developer dan kurikulum siswa SmileCore',
  cleanUrls: false,          // aman untuk shared hosting tanpa rewrite
  lastUpdated: true,
  ignoreDeadLinks: false,    // build WAJIB gagal pada tautan mati

  // README.md tetap menjadi sumber di repo; route situs memakai index.
  rewrites: {
    'README.md': 'index.md',
    'learning/README.md': 'learning/index.md',
    'examples/README.md': 'examples/index.md'
  },

  themeConfig: {
    // Freeze ADR-0016: kurikulum dan contoh bukan menu utama.
    nav: [
      { text: 'Panduan', link: '/landing-studio.html' },
      { text: 'API', link: '/api.html' },
      { text: 'Arsitektur', link: '/architecture/decisions.html' }
    ],

    sidebar: {
      '/learning/': learningSidebar,
      '/architecture/': architectureSidebar,
      '/': developerSidebar
    },

    search: {
      provider: 'local',
      options: { detailedView: true }
    },

    outline: { level: [2, 3] },
    editLink: { pattern: `${repo}/edit/main/docs/:path` },
    docFooter: { prev: 'Sebelumnya', next: 'Berikutnya' },
    darkModeSwitchLabel: 'Tema',
    sidebarMenuLabel: 'Menu',
    returnToTopLabel: 'Kembali ke atas'
  }
})
```

Catatan:
- `cleanUrls: false` dipilih karena target awal adalah shared hosting yang belum tentu
  punya rewrite `.html`. Bila hosting mendukung, aktifkan setelah diuji.
- `rewrites` membuat `/`, `/learning/`, dan `/examples/` bekerja tanpa mengganti nama
  `README.md` (yang tetap nyaman dibaca di GitHub).
- Selama freeze ADR-0016, navbar hanya menampilkan Panduan, API, dan Arsitektur;
  `/learning/` dan `/examples/` tetap dapat diakses langsung tetapi bukan menu utama.
- `ignoreDeadLinks: false` adalah keputusan sadar: jangan dimatikan untuk “membuat build
  lewat”.

## 2. Navigasi kurikulum

`docs/.vitepress/sidebar.ts` menyimpan urutan secara eksplisit agar tidak berubah karena
urutan file di filesystem:

```ts
export const learningSidebar = [
  { text: 'Mulai di sini', link: '/learning/' },
  {
    text: 'Dasar (minggu 1)',
    items: [
      { text: '01 — Dasar framework', link: '/learning/01-dasar-framework' },
      { text: '02 — Instalasi & struktur', link: '/learning/02-instalasi-dan-struktur' },
      { text: '03 — Routing & controller', link: '/learning/03-routing-dan-controller' }
    ]
  },
  {
    text: 'Data & keamanan (minggu 2–3)',
    items: [
      { text: '04 — Database, model, migration', link: '/learning/04-database-model-migration' },
      { text: '05 — Relasi & Bake', link: '/learning/05-relasi-dan-crud-bake' },
      { text: '06 — Autentikasi & otorisasi', link: '/learning/06-autentikasi-dan-otorisasi' },
      { text: '07 — REST API', link: '/learning/07-rest-api' }
    ]
  },
  {
    text: 'Tampilan & publikasi (minggu 4)',
    items: [
      { text: '08 — Svelte & Aurora', link: '/learning/08-frontend-svelte-aurora' },
      { text: '09 — Dashboard admin', link: '/learning/09-dashboard-admin' },
      { text: '10 — Landing page', link: '/learning/10-landing-page' },
      { text: '11 — Keamanan database', link: '/learning/11-keamanan-database' },
      { text: '12 — Deployment', link: '/learning/12-deployment' }
    ]
  },
  {
    text: 'Tutorial',
    items: [
      { text: 'Buku Tamu', link: '/learning/tutorials/buku-tamu' },
      { text: 'Data Siswa', link: '/learning/tutorials/data-siswa' },
      { text: 'Company Profile', link: '/learning/tutorials/company-profile' }
    ]
  },
  { text: 'Latihan & rubrik', link: '/learning/exercises' }
]

export const architectureSidebar = [
  { text: 'Blueprint', link: '/architecture/blueprint' },
  { text: 'Keputusan', link: '/architecture/decisions' },
  { text: 'ADR', link: '/architecture/adr/' }
]

export const developerSidebar = [
  {
    text: 'Panduan developer',
    items: [
      { text: 'Landing Studio', link: '/landing-studio' },
      { text: 'REST API', link: '/api' },
      { text: 'Frontend Aurora', link: '/frontend' },
      { text: 'UI generator', link: '/ui-generator' },
      { text: 'Event, Queue, Notifikasi', link: '/integration' },
      { text: 'Security & Performance', link: '/security' }
    ]
  }
]
```

Halaman referensi developer lain (API, keamanan, frontend, landing, integrasi, UI
generator) memakai `developerSidebar` sebagai fallback `/`; tidak perlu dimasukkan ke
sidebar kurikulum.

Pekerjaan konten agar build bersih:
- tambah `docs/architecture/adr/index.md` berisi daftar ADR (tautan direktori saat ini tidak
  dapat di-resolve build);
- tambah `docs/examples/index.md` sebagai ringkasan contoh + tautan ke file repo memakai
  URL GitHub absolut;
- ubah 4 tautan keluar dari `docs/` (dua di tutorial Data Siswa, dua di `docs/README.md`)
  menjadi `/examples/` agar tidak menunjuk ke luar `srcDir`.

## 3. Pencarian

- `search.provider: 'local'` memakai MiniSearch; indeks dibuat saat build dan dimuat saat
  modal dibuka, sehingga tidak membebani LCP.
- Tidak ada akun, API key, atau biaya.
- Label UI memakai bahasa Indonesia melalui `themeConfig` (placeholder bawaan VitePress
  masih Inggris; tambahkan terjemahan `translations` bila diperlukan).
- Verifikasi: cari “role:assign”, “Landing Studio”, dan “CSRF” di build lokal; hasil harus
  menunjuk halaman yang benar.

## 4. Verifikasi tautan saat build

Dua lapis, keduanya wajib lulus:

1. **VitePress** (`ignoreDeadLinks: false`) memeriksa tautan internal yang menjadi route.
2. **`docs/.vitepress/scripts/check-links.mjs`** memeriksa hal yang tidak dicakup build:
   - tautan relatif ke file yang tidak ada;
   - anchor `#...` yang tidak cocok dengan heading;
   - tautan absolut situs (`/learning/...`) dipetakan ke file `docs/**` (termasuk
     `rewrites`).

Perilaku skrip:

```text
untuk setiap docs/**/*.md:
  ekstrak [teks](target)
  lewati http(s), mailto:, tel:, #anchor-saja
  tentukan file target (relatif atau route absolut + rewrites)
  jika file tidak ada        -> laporkan file:baris, exit 1
  jika ada #anchor           -> cek slug heading, laporkan bila tidak ada
  cetak ringkasan jumlah tautan yang diperiksa
```

Perintah:

```bash
npm --prefix docs install
npm --prefix docs run docs:check   # check-links + vitepress build
```

Uji negatif wajib: tambahkan sementara tautan `[rusak](./tidak-ada.md)`, jalankan
`docs:check`, pastikan exit code 1 dan pesan menyebut file serta baris; lalu hapus.

## 5. Tanpa Node di produksi

- Build menghasilkan `docs/.vitepress/dist/` (HTML, CSS, JS, indeks pencarian).
- Folder itu **tidak** di-commit; CI menyimpan sebagai artifact rilis.
- Deploy: unggah isi `dist/` ke `public_html/docs/` (atau subdomain statis). Server hanya
  menyajikan file; tidak ada `node`, `npm`, VitePress, atau proses build di sana.
- `public/` aplikasi PHP tidak berubah; dokumentasi tidak melewati `index.php`.
- Bukti: `grep -R "vitepress" composer.json packages/*/composer.json` tidak menghasilkan
  apa pun; server tujuan cukup mendukung file statis.

## Urutan pekerjaan (masing-masing ≤ setengah hari)

| # | Pekerjaan | Selesai bila |
|---|---|---|
| 1 | Scaffold `docs/package.json`, config, `rewrites`, `.gitignore` | `npm --prefix docs run docs:build` menghasilkan dist; `/` dan `/learning/` terbuka |
| 2 | Sidebar kurikulum, nav, indeks ADR, halaman jembatan contoh | 12 modul + 3 tutorial + latihan ada di sidebar dan dapat dibuka |
| 3 | Pencarian lokal + label Indonesia | Tiga kata uji menemukan halaman yang benar tanpa jaringan |
| 4 | `check-links.mjs`, perbaiki tautan keluar/direktori, uji negatif | `docs:check` lulus; tautan rusak buatan menggagalkan build |
| 5 | CI artifact + catatan deploy statis + pembaruan README/CHANGELOG | Build CI tersimpan; deploy statis diuji; tidak ada Node di runtime |

## Kriteria penerimaan PHASE 12

- [x] `npm --prefix docs ci && npm --prefix docs run docs:check` lulus dari checkout bersih.
- [x] Build gagal bila tautan internal atau anchor dipatahkan (diuji negatif).
- [x] Sidebar memuat seluruh kurikulum dalam urutan modul 01–12.
- [x] Pencarian lokal mengembalikan hasil untuk istilah Indonesia dan nama perintah.
- [x] `dist/` dapat disajikan server statis tanpa Node/PHP.
- [x] `composer.json` dan `public/` tidak berubah karena situs dokumentasi.
- [x] ADR-0014 diperbarui dari “ditunda” menjadi “dilaksanakan” saat pekerjaan benar-benar
      selesai — bukan sebelumnya.

## Pelaksanaan (1 Desember 2026)

Yang sudah ada di repo:

- `docs/package.json` (VitePress `1.6.4` dipin, `type: module`) dan
  `docs/package-lock.json`.
- `docs/.vitepress/config.mts` + `sidebar.ts`: nav, sidebar kurikulum 12 modul + 3 tutorial
  + latihan, sidebar arsitektur, sidebar developer, pencarian lokal berlabel Indonesia.
- `docs/.vitepress/scripts/check-links.mjs` dan script `docs:check` (checker lalu build).
- `docs/architecture/adr/index.md`, `docs/examples/index.md`, dan tautan keluar `docs/`
  yang diarahkan ke route `/examples/`.
- `.github/workflows/docs.yml` menjalankan `npm ci`, `docs:check`, dan mengunggah
  `docs/.vitepress/dist` sebagai artifact `docs-dist` (retensi 7 hari).
- `.gitignore` mengabaikan `docs/node_modules/`, `docs/.vitepress/cache/`, dan
  `docs/.vitepress/dist/`.

Verifikasi yang sudah dijalankan:

- `npm --prefix docs ci` + `npm --prefix docs run docs:check`: berhasil; checker
  memeriksa 116 tautan di 44 file Markdown, lalu build selesai.
- Uji negatif `[rusak](./tidak-ada.md)` di `docs/examples/index.md`: skrip keluar `1`
  dan menyebut `examples/index.md:37 -> ./tidak-ada.md`; berkas dipulihkan setelahnya.
- `dist/` disajikan `python3 -m http.server`: `/`, `/learning/`,
  `/learning/01-dasar-framework.html`, dan `/examples/` semuanya `200`.
- Pencarian lokal diuji pada indeks hasil build: `role:assign`, `Landing Studio`, dan
  `CSRF` masing-masing mengembalikan halaman yang benar lewat MiniSearch.
- `composer.json` dan `public/` tidak berubah; tidak ada dependency VitePress di keduanya.

Deploy statis (belum dijalankan ke hosting):

1. Unduh artifact `docs-dist` dari CI (atau jalankan `npm --prefix docs run docs:check`).
2. Unggah **isi** `docs/.vitepress/dist/` ke `public_html/docs/` atau subdomain statis.
3. Jangan unggah `docs/node_modules/`, cache, atau source VitePress.
4. Di server tujuan tidak perlu Node/npm/PHP untuk dokumentasi; server hanya menyajikan
   HTML/CSS/JS.
5. Uji `/docs/` (atau subdomain), `/docs/learning/`, satu modul, `/docs/examples/`, dan
   pencarian setelah unggah. Catat URL produksi di README saat sudah dilakukan.

## Risiko dan mitigasi

| Risiko | Mitigasi |
|---|---|
| Versi VitePress berubah dan merusak build | Pin versi; upgrade lewat perubahan terpisah + `docs:check` |
| Tautan ke luar `srcDir` gagal | Halaman jembatan `/examples/` + tautan repo absolut |
| Anchor berubah saat judul diedit | Pemeriksa anchor di `check-links.mjs` |
| Indeks pencarian membesar | Pantau ukuran chunk; saat ini puluhan halaman, masih wajar |
| Shared hosting tidak mendukung clean URL | `cleanUrls: false` sampai rewrite diuji |
| Dokumentasi situs berbeda dari repo | Sumber tunggal `docs/`; build di CI, bukan salinan manual |

## Yang tidak termasuk rencana ini

- Menulis ulang materi atau menerjemahkan ke Inggris.
- Komentar, versi dokumentasi bercabang, atau login pembaca.
- Algolia/TypeSense, analytics, atau layanan eksternal.
- Deploy otomatis ke produksi tanpa persetujuan pemilik.
