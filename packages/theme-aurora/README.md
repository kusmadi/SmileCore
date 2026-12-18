# SmileCore Aurora UI

Design system first-party SmileCore: token `--sc-*`, application shell (sidebar, navbar,
breadcrumb, command palette, notification center, theme switcher), 39 komponen Svelte 5,
tabel data, form, chart SVG, toast, dan mode terang/gelap.

Dua jalur pemakaian (ADR-0007):

| Jalur | Untuk siapa | Yang dipakai |
|---|---|---|
| **Prebuilt** | PHP/shared hosting tanpa Node | `dist/aurora.css`, `dist/tokens.css`, `dist/aurora.js` + `smilecore/theme-aurora` (publisher PHP) |
| **Library** | Developer Svelte yang mengubah/menambah UI | `src/index.ts` + `src/styles/aurora.css` lewat Vite/Tailwind |

Keduanya berasal dari sumber yang sama; tidak ada komponen yang disalin ke proyek aplikasi.

## Instalasi

```bash
# PHP: aset siap pakai (tanpa Node di server)
composer require smilecore/theme-aurora

# Frontend: hanya di mesin developer
npm install --save-dev @smilecore/aurora svelte
```

## Pakai dari PHP

```php
use SmileCore\Theme\Aurora\Aurora;

$aurora = Aurora::from();                 // package theme-aurora
$written = $aurora->publish(__DIR__ . '/../public');  // public/assets/aurora/*

// Di layout:
echo $aurora->stylesheets();              // <link rel="stylesheet" href="/assets/aurora/aurora.css">
echo $aurora->script();                   // <script type="module" src="/assets/aurora/aurora.js">
```

`publish()` memverifikasi setiap berkas terhadap `dist/manifest.json` (SHA-256) sebelum
menyalin; bundle yang basi/diubah ditolak dengan `ThemeException`. Tersedia juga
`verify()`, `manifest()`, `tokens()`, `version()`, dan `distPath()`. Base URL aset wajib
berupa path relatif — URL absolut/CDN ditolak karena CSP `default-src 'self'`.

Komponen prebuilt diekspor sebagai ESM. Halaman PHP dapat memasang satu komponen:

```html
<div id="app"></div>
<script type="module">
  import { mount } from '/assets/aurora/aurora.js';
  import DataTable from '/assets/aurora/aurora.js'; // semua ekspor ada di modul yang sama
</script>
```

Untuk pemakaian nyata, aplikasi Svelte membangun bundle kecilnya sendiri (jalur library di
bawah) dan hanya CSS/token Aurora yang dipakai langsung dari `dist/`.

## Pakai dari Svelte

```svelte
<script lang="ts">
  import { AppShell, StatCard, DataTable, toasts } from '@smilecore/aurora';
  import '@smilecore/aurora/aurora.css';

  const nav = [{ label: 'Utama', items: [
    { label: 'Dasbor', href: '/', icon: 'dashboard' },
    { label: 'Siswa', href: '/siswa', icon: 'users', permission: 'students.view' },
  ] }];

  const columns = [
    { key: 'nama', header: 'Nama', sortable: true },
    { key: 'status', header: 'Status', badge: (row) => row.status === 'Aktif' ? 'success' : 'danger' },
  ];
</script>

<AppShell {nav} activePath="/" pageTitle="Dasbor"
  can={(permission) => user.permissions.includes(permission)}
  commands={[{ id: 'add', label: 'Tambah siswa', group: 'Aksi', onSelect: () => toasts.success('Siap') }]}>
  <StatCard label="Siswa aktif" value={1248} delta={4.2} icon="users" />
  <DataTable {columns} rows={students} selectable exportFilename="siswa" />
</AppShell>
```

Menu dikonfigurasi aplikasi (`NavGroup[]`), bukan di-hardcode di framework. Item dengan
`permission` disembunyikan bila callback `can()` mengembalikan `false`; `children` membuat
submenu bersarang, `badge` menampilkan hitungan, dan `activePath` menentukan `aria-current`.

### Kartu statistik butuh container

`.sc-stat-grid` mengikuti lebar isi, bukan lebar jendela, lewat container query. Wadahnya
adalah `.sc-page`; `AppShell` sudah membungkus isi halaman dengan kelas itu. Tanpa leluhur
ber-`container-type: inline-size`, container query tidak berlaku dan grid tetap satu kolom.

Halaman yang tidak memakai `AppShell` harus menambah wadahnya sendiri:

```html
<div class="sc-page">
  <div class="sc-stat-grid">…</div>
</div>
```

Bila tata letaknya lain, beri `container-type: inline-size` pada elemen pembungkusnya:

```css
.sc-my-page {
  container-type: inline-size;
}
```

### Tema

```ts
import { theme } from '@smilecore/aurora';

theme.start();              // baca localStorage + ikuti prefers-color-scheme
theme.setMode('dark');      // 'light' | 'dark' | 'system'
theme.toggle();
theme.setAccent('#7C5CFF'); // null mengembalikan accent token
```

`ThemeToggle` di navbar memakai store yang sama. Untuk mencegah kedipan sebelum hydration,
pasang skrip kecil di `<head>` (lihat `index.html` demo) yang menulis
`document.documentElement.dataset.theme`.

### Notifikasi

```ts
import { toasts, notifications } from '@smilecore/aurora';

toasts.success('Tersimpan', 'Perubahan dikirim.');   // ToastHost dirender oleh AppShell
notifications.set([{ id: '1', title: 'Pendaftar baru', time: new Date().toISOString(), tone: 'info' }]);
```

`ToastHost` sudah termasuk di `AppShell`; `aria-live="polite"` dan tombol tutup berlabel.
`NotificationCenter` menampilkan badge belum dibaca, tandai dibaca, dan tautan tujuan.

## Isi package

```text
tokens/aurora.tokens.json   satu sumber token (warna, tipografi, spacing, radius, shadow, motion, z)
scripts/build-tokens.mjs    JSON → dist/tokens.css + dist/aurora.tokens.json (+ salinan src/styles)
scripts/verify-dist.mjs     checksum, anggaran gzip, larangan aset eksternal
src/lib/components/         primitif, feedback, data, form, chart SVG
src/lib/shell/              AppShell, Sidebar, Navbar, ThemeToggle, NotificationCenter, UserMenu
src/lib/theme.svelte.ts     store tema (runes)
src/lib/notifications.svelte.ts  toast + notification store
src/styles/aurora.css       gaya komponen berbasis token (tanpa preflight)
src/Aurora.php              publisher aset + helper tag untuk PHP
demo/                       aplikasi demo yang memakai seluruh permukaan PHASE 7
dist/                       aset prebuilt yang di-commit (satu tag = satu rilis)
```

Komponen: Icon, Button, Input, Textarea, Select, Checkbox, Radio, Switch, FormField,
FileUpload, Badge, Avatar, Card, Divider, Tooltip, Alert, ToastHost, Dialog, Drawer,
Progress, Skeleton, EmptyState, Tabs, Breadcrumb, Pagination, Dropdown, CommandPalette,
DataTable, StatCard, Timeline, LineChart, BarChart, DonutChart, AppShell, Sidebar, Navbar,
ThemeToggle, NotificationCenter, UserMenu.

## Build & verifikasi

```bash
npm install
npm run tokens        # bangkitkan ulang CSS/JSON token
npm run dev           # demo di http://127.0.0.1:5174
npm run check         # svelte-check (TypeScript strict)
npm run build         # token → Vite → manifest checksum + anggaran
npm run verify        # check + build + verifikasi artefak
```

Anggaran saat ini (diukur, bukan klaim): CSS **7,7 kB gzip** (aurora + tokens), JS
**51,6 kB gzip**. Manifest mencatat ukuran dan SHA-256 setiap berkas; `npm run build` gagal
bila melewati `budget` di `scripts/verify-dist.mjs`.

Tes PHPUnit sisi PHP ada di `tests/Unit/Theme/AuroraTest.php`: kontras WCAG AA kedua mode,
token yang dipakai harus terdefinisi, checksum manifest, ekspor komponen, larangan warna
hardcoded, semantik aksesibilitas, dan publisher menolak bundle yang diubah.

## Batasan yang disengaja

- Chart dibuat sebagai SVG sendiri (line, bar, donut) tanpa library chart; belum ada
  zoom, tooltip interaktif, atau time-series besar. Alasan ada di ADR-0010.
- Ikon memakai subset Lucide (ISC) yang di-inline, bukan seluruh paket; tambah path baru di
  `Icon.svelte` bila perlu.
- Belum ada date picker, rich text, repeater, atau multi-step form; gunakan `input[type=date]`
  native dan komponen form lain yang tersedia.
- Tailwind dipakai untuk tata letak demo/aplikasi; `dist/aurora.css` sengaja tanpa preflight
  agar aman ditempel ke halaman PHP mana pun.
- Theme Manager tersedia lewat CLI (`theme:list`, `theme:install`, `theme:use`, `theme:update`,
  `theme:remove`, `theme:customize`, `theme:preview`); belum ada gallery tema visual dan
  verifikasi Playwright lintas browser; verifikasi browser saat ini manual pada demo.
- `dist/` di-commit sesuai ADR-0007; jalankan `npm run build` sebelum rilis dan commit hasilnya.
