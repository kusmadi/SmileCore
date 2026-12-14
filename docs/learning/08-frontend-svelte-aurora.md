# 08 — Frontend Svelte 5 dan Aurora UI

**Yang dipelajari:** kapan memakai view PHP, kapan memakai Svelte, dan cara memasang
Aurora UI tanpa mewajibkan Node.js di server.

**Prasyarat:** modul 03, 06. Node.js 20+ hanya untuk membangun aset di komputer sendiri.

## 1. Dua jalur, satu backend

| Jalur | Server produksi | Cocok untuk |
|---|---|---|
| View PHP native | PHP saja | website sekolah, form, halaman sederhana |
| Svelte 5 + Aurora | PHP saja (aset sudah dibangun) | dashboard admin, tabel interaktif |

Node **tidak** berjalan di server. Kamu membangun aset (`npm run build`) di komputer/CI,
lalu mengunggah hasilnya. Shared hosting hanya menyajikan file statis.

## 2. Memakai Aurora sebagai CSS/JS siap pakai

Untuk halaman PHP yang ingin tampil Aurora tanpa Svelte:

```php
use SmileCore\Theme\Aurora\Aurora;

$aurora = Aurora::from();
$aurora->publish(__DIR__ . '/../public');   // public/assets/aurora/*
```

Lalu di layout:

```php
<?= $aurora->stylesheets() ?>
...
<?= $aurora->script() ?>
```

`publish()` memeriksa checksum manifest, menolak target yang memuat `..`, dan menolak base
URL absolut. Hasilnya `aurora.css`, `tokens.css`, `aurora.js`.

Gunakan token, bukan warna langsung:

```html
<div style="background: var(--sc-surface); color: var(--sc-text); padding: var(--sc-space-4)">
  Kartu memakai token
</div>
```

Token membuat mode terang/gelap bekerja tanpa menulis ulang CSS.

## 3. Komponen Svelte 5

Aurora memakai Svelte 5 (runes `$state`, `$derived`, `$props`). Contoh `DataTable`:

```svelte
<script lang="ts">
  import { DataTable } from '@smilecore/aurora';

  let rows = $state([{ id: 1, nama: 'Budi', status: 'Aktif' }]);
</script>

<DataTable
  columns={[
    { key: 'nama', header: 'Nama', sortable: true },
    { key: 'status', header: 'Status', badge: (row) => row.status === 'Aktif' ? 'success' : 'warning' },
  ]}
  {rows}
  searchable
  pageSize={10}
/>
```

Aturan penting:

- Jangan memakai `{@html}` untuk data pengguna; XSS.
- Sembunyikan tombol berdasarkan permission **dan** periksa lagi di server.
- Aksesibilitas: beri label pada input, jangan hanya ikon, dan pastikan fokus terlihat.
- Hormati `prefers-reduced-motion`.

## 4. Memasang panel admin

Cara tercepat melihat Aurora + Svelte berjalan:

```bash
php smile auth:install
php smile make:admin --title="Admin Sekolah"
php smile bake crud Student --ui
cd resources/js/admin && npm install && npm run build
php smile serve
```

Buka `/admin`. Panel memakai hash routing (`#/students`), sehingga tidak perlu aturan
rewrite tambahan di shared hosting.

## 5. Membangun dan memeriksa

```bash
cd resources/js/admin
npm install
npm run build
npm run check      # svelte-check
```

Setelah mengubah schema atau menjalankan `bake --ui` lagi, jalankan `npm run build` ulang.
Bila lupa, halaman admin memakai JavaScript lama.

## 6. Batasan yang perlu diketahui siswa

- Node diperlukan untuk **membangun**, bukan untuk menjalankan server.
- Panel admin memakai `/admin/api/*` (sesi + CSRF), bukan `/api/*` (token).
- Aurora bukan framework CSS umum; ia berbagi token dengan halaman PHP.
- Jangan menambahkan dependency npm tanpa memahami lisensi dan ukurannya.

## Latihan

1. Pasang `make:admin` dan buka `/admin` setelah `npm run build`.
2. Ubah judul panel lewat `--title` dan bangun ulang.
3. Tambahkan satu resource dengan `bake crud Subject --ui`, lalu buka menunya.
4. Ganti tema awal ke `aurora-dark` dan amati perubahan tanpa mengubah CSS komponen.
5. Jalankan `npm run check` dan perbaiki satu peringatan aksesibilitas.

## Cek pemahaman

1. Mengapa server produksi tidak membutuhkan Node?
2. Mengapa tombol yang disembunyikan tetap harus dicek di server?
3. Apa fungsi design token?

**Lanjut:** [09 — Dashboard admin](09-dashboard-admin.md)
