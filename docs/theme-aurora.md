# Theme Aurora (paket)

`smilecore/theme-aurora` adalah distribusi design system Aurora untuk aplikasi SmileCore:
token `--sc-*`, application shell, dan komponen Svelte 5 yang sudah dibangun. Halaman ini
membahas **pemasangan dan distribusi paket**; dokumentasi komponen, shell, aksesibilitas,
dan pola UI ada di [Frontend Aurora](frontend.md).

Tidak ada Node di server produksi. Aset prebuilt di-commit dan diverifikasi checksum;
Node hanya dibutuhkan di mesin developer/CI saat mengubah sumber.

## Dua jalur pemakaian

| Jalur | Untuk siapa | Yang dipakai |
|---|---|---|
| **Prebuilt** | PHP/shared hosting tanpa Node | `dist/aurora.css`, `dist/tokens.css`, `dist/aurora.js` + publisher PHP |
| **Library** | Developer Svelte yang mengubah/menambah UI | `src/index.ts` + `src/styles/aurora.css` lewat Vite/Tailwind |

Keduanya berasal dari sumber yang sama; tidak ada komponen yang disalin ke proyek
aplikasi.

```bash
# PHP: aset siap pakai
composer require smilecore/theme-aurora

# Frontend: hanya di mesin developer
npm install --save-dev @smilecore/aurora svelte
```

## Memakai aset dari PHP

```php
use SmileCore\Theme\Aurora\Aurora;

$aurora = Aurora::from();                              // package theme-aurora
$written = $aurora->publish(__DIR__ . '/../public');   // public/assets/aurora/*

// Di layout:
echo $aurora->stylesheets();   // <link rel="stylesheet" href="/assets/aurora/aurora.css">
echo $aurora->script();        // <script type="module" src="/assets/aurora/aurora.js">
```

`publish()` memverifikasi setiap berkas terhadap `dist/manifest.json` (SHA-256) sebelum
menyalin; bundle yang basi atau diubah ditolak dengan `ThemeException`. Tersedia juga
`verify()`, `manifest()`, `tokens()`, `version()`, dan `distPath()`.

Base URL aset memakai path relatif; URL berskema (`http://`/`https://`) ditolak karena
CSP `default-src 'self'` dan semua aset harus self-hosted.

Komponen prebuilt diekspor sebagai ESM dari modul yang sama. Untuk pemakaian nyata,
aplikasi Svelte biasanya membangun bundle kecilnya sendiri (jalur library) dan hanya
CSS/token Aurora yang dipakai langsung dari `dist/`:

```html
<script type="module">
  import { mount } from '/assets/aurora/aurora.js';
  import DataTable from '/assets/aurora/aurora.js';
</script>
```

## Template PHP siap pakai

Paket membawa template server-rendered di `templates/`, untuk aplikasi yang tidak memakai
Svelte sama sekali:

| Template | Variabel utama |
|---|---|
| `layout.php` | `$title`, `$brand`, `$nav`, `$content` (HTML siap tampil), `$user`, `$assetBase`, `$footer`, `$lang` |
| `auth.php` | `$title`, `$action`, `$email`, `$csrf`, `$errors`, `$assetBase` |
| `table.php` | `$caption`, `$columns`, `$rows` (satu sel per kolom; sel lebih/kurang dipotong/diisi kosong), `$empty` |

`Aurora::template('layout')` mengembalikan path absolut dan menolak nama di luar
`[a-z][a-z0-9-]*`, jadi nama dari input tidak bisa menunjuk berkas lain.

```php
$aurora = Aurora::from();
$aurora->publish(__DIR__ . '/../public');

$title = 'Data Siswa';
$brand = 'DataSiswa';
$nav = [['label' => 'Beranda', 'href' => '/', 'active' => true]];
$content = $views->render('students.index', $data);

require $aurora->template('layout');
```

Semua nilai di-escape template; hanya `$content` yang dianggap HTML aman karena berasal dari
view aplikasi.

`layout.php` sudah responsif: di bawah 64rem sidebar menjadi drawer dengan tombol menu di
topbar, ditutup lewat backdrop atau Escape. Skrip pembukanya inline dan memakai nonce CSP
(`csp_nonce()`), jadi CSP `script-src 'self'` tetap berlaku. Contoh lengkap ada di `examples/DataSiswa`: layout aplikasinya hanya mengisi
variabel lalu `require $aurora->template('layout')`, sedangkan daftar siswa memakai kelas
`.sc-table`, `.sc-card`, dan `.sc-field` dari `dist/aurora.css` tanpa CSS tambahan.

## Memakai dari Svelte

```svelte
<script lang="ts">
  import { AppShell, StatCard, DataTable } from '@smilecore/aurora';
  import '@smilecore/aurora/aurora.css';

  const columns = [
    { key: 'nama', header: 'Nama', sortable: true },
    { key: 'status', header: 'Status', badge: (row) => row.status === 'Aktif' ? 'success' : 'danger' },
  ];
</script>

<AppShell {nav} activePath="/" pageTitle="Dasbor">
  <StatCard label="Siswa aktif" value={1248} delta={4.2} icon="users" />
  <DataTable {columns} rows={students} selectable exportFilename="siswa" />
</AppShell>
```

### Kartu statistik butuh container

`.sc-stat-grid` mengikuti lebar isi, bukan lebar jendela, lewat container query. Wadahnya
adalah `.sc-page`, dan kedua shell (Svelte `AppShell` dan `templates/layout.php`) sudah
membungkus isi halaman dengan kelas itu. Tanpa leluhur ber-`container-type: inline-size`,
container query tidak berlaku dan grid tetap satu kolom.

Halaman yang tidak memakai `.sc-page` harus menambah wadahnya sendiri:

```html
<div class="sc-page">
  <div class="sc-stat-grid">…</div>
</div>
```

Bila tata letak halaman lain, beri `container-type: inline-size` pada elemen pembungkusnya:

```css
.sc-my-page {
  container-type: inline-size;
}
```

Daftar lengkap komponen dan contoh propertinya ada di
[Frontend Aurora](frontend.md) dan README paket.

## Token

`tokens/aurora.tokens.json` adalah satu-satunya sumber nilai warna, tipografi, spacing,
radius, shadow, motion, dan z-index. Build menghasilkan:

- `dist/tokens.css` — variabel `--sc-*`, blok `:root`, `[data-theme='light']`,
  `[data-theme='dark']`, dan fallback `@media (prefers-color-scheme: dark)`;
- `dist/aurora.tokens.json` — token + daftar variabel untuk PHP/JS;
- `src/styles/tokens.css` — salinan yang di-`@import` oleh `aurora.css`.

Komponen wajib memakai `var(--sc-*)`; PHPUnit menolak warna hardcoded di berkas `.svelte`.
Kontras pasangan utama diuji ≥ 4,5:1 pada mode terang dan gelap.

Theme store menulis `data-theme` + `color-scheme` pada `<html>`, menyimpan pilihan di
`localStorage`, dan mengikuti `prefers-color-scheme` pada mode `system`. `ThemeToggle`
menggilir `light → dark → system`. Stylesheet juga menyetel `color-scheme` di `:root`:
`light` secara bawaan dan `dark` saat `prefers-color-scheme: dark` (kecuali
`[data-theme='light']`). Karena itu scrollbar dan kontrol bawaan browser ikut gelap,
bahkan di halaman PHP tanpa JavaScript. Untuk mencegah kedipan sebelum hydration, pasang skrip
kecil di `<head>` (contoh di `packages/theme-aurora/index.html`).

## Build dan verifikasi

```bash
cd packages/theme-aurora
npm install
npm run tokens     # JSON → CSS/JSON token
npm run dev        # demo di http://127.0.0.1:5174
npm run check      # svelte-check (TypeScript strict)
npm run build      # token → Vite → manifest checksum + anggaran
npm run verify     # check + build + verifikasi artefak
```

`npm run build` gagal bila ukuran melewati anggaran gzip di `scripts/verify-dist.mjs`
(CSS 30 kB, JS 80 kB); ukuran terukur dicetak setiap build. Manifest mencatat ukuran dan
SHA-256 setiap berkas. Skrip verifikasi juga menolak referensi jaringan eksternal di
CSS/JS.

Dari root monorepo:

```bash
vendor/bin/phpunit tests/Unit/Theme/AuroraTest.php
```

Test itu memeriksa checksum manifest, anggaran, kesamaan kunci light/dark, kontras WCAG AA,
semua `var(--sc-*)` terdefinisi, token CSS sinkron dengan JSON, ekspor komponen, larangan
warna hardcoded, semantik aksesibilitas, dan publisher yang menolak bundle diubah.

## Batasan yang disengaja

- Chart adalah SVG sendiri (line, bar, donut) tanpa library: belum ada zoom, tooltip
  interaktif, atau time-series besar.
- Ikon memakai subset Lucide (ISC) yang di-inline, bukan seluruh paket.
- Belum ada date picker, rich text, repeater, atau multi-step form.
- `dist/aurora.css` sengaja tanpa preflight agar aman ditempel ke halaman PHP mana pun.
- Theme Manager tersedia lewat CLI (`theme:list`, `theme:install`, `theme:use`, dan command
  `theme:*` lain; lihat [frontend.md](frontend.md)). Belum ada verifikasi browser otomatis;
  demo masih diuji manual.
- `dist/` di-commit; jalankan `npm run build` dan commit hasilnya setiap kali `src/`
  berubah, serta `npm run verify` sebelum tag rilis.

## Referensi

- [Frontend Aurora](frontend.md) — shell, komponen, form, chart, aksesibilitas, CSP.
- [UI generator](ui-generator.md) — `make:admin`, `bake --ui`, dashboard.
- [API PHP publik](api-php.md) — signature `Aurora` dan `ThemeException`.
