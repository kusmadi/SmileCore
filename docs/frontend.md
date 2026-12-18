# Frontend — SmileCore Aurora UI

Panduan ini menjelaskan lapisan UI first-party (PHASE 7). Backend tetap frontend-independent:
aplikasi minimal berjalan penuh dengan view PHP native, dan Aurora dipakai bila aplikasi
membutuhkan dashboard/admin berbasis Svelte 5.

Keputusan terkait: [ADR-0007](architecture/adr/0007-aurora-distribution.md) (distribusi),
[ADR-0008](architecture/adr/0008-svelte5-first-party.md) (Svelte 5 first-party),
[ADR-0010](architecture/adr/0010-aurora-frontend-baseline.md) (token tunggal, chart/ikon tanpa
dependency runtime).

## 1. Dua jalur pemakaian

| Jalur | Prasyarat server | Yang dipakai |
|---|---|---|
| Prebuilt | PHP saja | `dist/aurora.css`, `dist/tokens.css`, `dist/aurora.js` |
| Library | Node di mesin developer/CI | `src/index.ts`, `src/styles/aurora.css` |

Server produksi tidak pernah menjalankan Node. `dist/` di-commit dan diverifikasi checksum.

```bash
cd packages/theme-aurora
npm install
npm run build      # token → Vite → dist/manifest.json (checksum + anggaran gzip)
npm run check      # svelte-check, TypeScript strict
npm run dev        # demo di 127.0.0.1:5174
```

Pada aplikasi hasil `smile new`, aset disalin sekali:

```php
use SmileCore\Theme\Aurora\Aurora;

$aurora = Aurora::from();
$aurora->publish(__DIR__ . '/../public');   // public/assets/aurora/*
```

`Aurora::publish()` menolak bundle yang tidak cocok dengan manifest, target berisi `..`,
dan base URL absolut. Helper `stylesheets()`/`script()` menghasilkan tag yang siap ditempel
di layout PHP.

## 2. Design token

`packages/theme-aurora/tokens/aurora.tokens.json` adalah satu-satunya sumber nilai. Build
menghasilkan:

- `dist/tokens.css` — variabel `--sc-*`, blok `:root`, `[data-theme='light']`,
  `[data-theme='dark']`, dan fallback `@media (prefers-color-scheme: dark)`.
- `dist/aurora.tokens.json` — token + daftar variabel, untuk konsumsi PHP/JS.
- `src/styles/tokens.css` — salinan yang di-`@import` oleh `aurora.css` saat build.

Kelompok token: warna palet & semantik (27 per mode), tipografi, spacing, radius, kontrol,
sidebar, konten, shadow, motion, dan z-index. Komponen **wajib** memakai `var(--sc-*)`;
PHPUnit menolak warna hardcoded di berkas `.svelte`.

Kontras pasangan utama (`text/bg`, `text-muted/surface`, `accent-contrast/accent`, badge
status pada latar lembutnya) diuji ≥ 4,5:1 pada kedua mode.

## 3. Application shell

`AppShell` menyusun sidebar, navbar, breadcrumb, judul halaman, aksi halaman, konten,
footer opsional, command palette, drawer mobile, dan toast host.

```svelte
<AppShell
  nav={[{ label: 'Utama', items: [
    { label: 'Dasbor', href: '/', icon: 'dashboard', active: true },
    { label: 'Siswa', href: '/siswa', icon: 'users', badge: 5, children: [
      { label: 'Daftar siswa', href: '/siswa' },
      { label: 'Pendaftaran', href: '/siswa/pendaftaran' },
    ] },
    { label: 'Laporan', href: '/laporan', icon: 'file-text', permission: 'reports.view' },
  ] }]}
  activePath="/siswa"
  can={(permission) => user.permissions.includes(permission)}
  pageTitle="Siswa"
  breadcrumbs={[{ label: 'Beranda', href: '/' }, { label: 'Siswa' }]}
  commands={commands}
>
  <!-- konten -->
</AppShell>
```

- Menu berasal dari aplikasi; framework tidak menyimpan konfigurasi menu.
- `permission` + `can()` menyembunyikan item tanpa memutasi data menu.
- Sidebar dapat diciutkan (desktop, tersimpan di state halaman) dan menjadi drawer di
  viewport < 64rem; tombol menu hanya muncul di mobile.
  Kolom terakhir `sc-table--wide` tetap terlihat (`position: sticky` kanan).
- `⌘K` / `Ctrl+K` membuka command palette; `aria-keyshortcuts` diumumkan ke pembaca layar.
- Navbar memuat pencarian global, notification center, theme switcher, dan menu pengguna.

## 4. Komponen

| Kelompok | Komponen |
|---|---|
| Dasar | `Icon`, `Button`, `Input`, `Textarea`, `Select`, `Checkbox`, `Radio`, `Switch`, `FormField`, `FileUpload`, `Badge`, `Avatar`, `Card`, `Divider`, `Tooltip` |
| Navigasi | `Sidebar`, `Navbar`, `Breadcrumb`, `Tabs`, `Pagination`, `Dropdown`, `CommandPalette` |
| Feedback | `Alert`, `ToastHost`, `Dialog`, `Drawer`, `Progress`, `Skeleton`, `EmptyState` |
| Data | `DataTable`, `StatCard`, `Timeline`, `LineChart`, `BarChart`, `DonutChart` |
| Shell | `AppShell`, `ThemeToggle`, `NotificationCenter`, `UserMenu` |

### Kartu statistik butuh container

`.sc-stat-grid` mengikuti lebar isi, bukan lebar jendela, lewat container query. Wadahnya
adalah `.sc-page`; `AppShell` dan `templates/layout.php` sudah membungkus isi halaman dengan
kelas itu. Tanpa leluhur ber-`container-type: inline-size`, container query tidak berlaku
dan grid tetap satu kolom.

Halaman yang tidak memakai shell harus menambah wadahnya sendiri:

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

### Tabel data

`DataTable` mendukung pencarian, pengurutan, pagination, pilihan baris, aksi massal,
visibilitas kolom, ekspor CSV, state kosong, dan state memuat:

```svelte
<DataTable
  columns={[
    { key: 'nama', header: 'Nama', sortable: true },
    { key: 'status', header: 'Status', badge: (row) => row.status === 'Aktif' ? 'success' : 'warning' },
  ]}
  rows={students}
  selectable
  exportFilename="siswa"
  label="Daftar siswa"
>
  {#snippet bulkActions(rows)}<!-- tombol untuk baris terpilih -->{/snippet}
</DataTable>
```

Header yang dapat diurut memakai `aria-sort`; pagination memakai `aria-current`; checkbox
memiliki label aksesibel; ekspor mengikuti hasil filter, bukan seluruh baris.

### Form

`FormField` mengelola label, `required`, hint, dan pesan galat (`role="alert"`). Kontrol
memakai `aria-invalid` dan `aria-describedby`. `Input` menerima tipe native termasuk
`date`, `time`, `search`, `email`, `password`. `FileUpload` memvalidasi ukuran di klien;
validasi otoritatif tetap di server (`SmileCore\Storage\Upload`).

### Chart

`LineChart`, `BarChart`, dan `DonutChart` adalah SVG yang dihitung di komponen (tanpa
library). Setiap chart punya `role="img"` + `aria-label` ringkasan dan `<title>` per titik;
legenda dirender untuk banyak seri. Warna diambil dari token.

## 5. Notifikasi

- `toasts.success/info/warning/error()` — antrean maksimal 5, auto-dismiss (error 8 detik),
  `aria-live="polite"`, tombol tutup berlabel.
- `notifications.set/add/markRead/markAllRead` — sumber data notification center; badge
  menghitung item `read !== true`.
- Toast host sudah dipasang oleh `AppShell`; jangan render `ToastHost` dua kali.

## 6. Mode terang/gelap

`theme` store (`src/lib/theme.svelte.ts`) menyimpan pilihan di `localStorage`
(`smilecore.theme`, `smilecore.accent`), mengikuti `prefers-color-scheme` saat mode
`system`, dan menulis `data-theme` + `color-scheme` pada `<html>`.

- `ThemeToggle` menggilir `light → dark → system`; label menyebut mode aktif dan tujuan
  berikutnya.
- Accent kustom memakai `setAccent(hex|null)`; nilai ditulis sebagai custom property.
- Untuk mencegah kedipan sebelum hydration, letakkan skrip kecil di `<head>` (contoh di
  `packages/theme-aurora/index.html`).
- `prefers-reduced-motion` mematikan animasi/transisi.

## 7. Keamanan & CSP

- Semua aset self-hosted; tidak ada CDN, font eksternal, atau telemetri. `verify-dist.mjs`
  menolak referensi jaringan eksternal di CSS/JS.
- Modul memakai `<script type="module" src>` sehingga CSP cukup `script-src 'self'` untuk
  bundle produksi; nonce hanya dibutuhkan untuk skrip inline (lihat `docs/security.md`).
- `style-src` masih memerlukan `'unsafe-inline'` karena lebar/posisi dinamis ditulis sebagai
  atribut `style`; batasan ini sudah dicatat pada PHASE 6.
- Data sensitif tidak boleh dirender ke HTML; tabel dan chart hanya menampilkan data yang
  memang boleh dilihat pengguna (otorisasi tetap di server).

## 8. Verifikasi

```bash
npm run check      # svelte-check 0 error
npm run build      # dist + manifest
npm run verify     # checksum + anggaran

# dari root monorepo
vendor/bin/phpunit --filter AuroraTest
```

`tests/Unit/Theme/AuroraTest.php` memeriksa: checksum manifest, anggaran gzip, kesamaan
kunci light/dark, kontras WCAG AA, semua `var(--sc-*)` terdefinisi, token CSS sinkron
dengan JSON, setiap komponen diekspor, larangan warna hardcoded, semantik aksesibilitas
(tombol `type`, dialog `aria-modal`, tombol ikon berlabel `aria-label`), demo memakai
permukaan PHASE 7, dan publisher PHP menolak bundle yang diubah.

Hasil build saat ini: CSS 7,7 kB gzip, JS 52,9 kB gzip (anggaran 30 kB / 80 kB).

## 9. Batasan yang belum dikerjakan

- Verifikasi browser otomatis baru mencakup Chromium (Playwright, `tests/e2e/`); Firefox,
  Safari, dan perangkat mobile belum masuk matriks.
- Panel admin (`make:admin`/`make:dashboard`/`bake crud --ui`) adalah SPA tanpa SSR; alur
  login, navigasi hash, CRUD, validasi, dan hapus sudah diuji otomatis di Chromium.
- Theme Manager (`theme:*`) tersedia lewat CLI: tema disimpan di `themes/<nama>/`, tema
  aktif di `themes/.active`, aset dipublikasikan ke `public/themes/<nama>/`, dan
  `theme:customize` menulis variabel CSS `custom.css`. Belum ada gallery tema visual dan
  server preview (`theme:preview` hanya ringkasan). UI auth Svelte dihasilkan oleh
  `auth:install --ui` di `resources/js/auth/` dan memerlukan Node untuk build.
- Client API (`createApiClient`) belum punya cache/refetch otomatis; panggil ulang setelah
  mutasi.
- Chart belum interaktif (tooltip hover, zoom, time-series besar).
- Ikon adalah subset Lucide yang di-inline; bukan seluruh katalog.
- Belum ada date picker, rich text adapter, repeater, multi-step form, atau file manager.
- `dist/` harus dibangun ulang dan di-commit setiap kali `src/` berubah; CI rilis wajib
  menjalankan `npm run verify` sebelum tag.
