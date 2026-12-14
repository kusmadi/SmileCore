# Template PHP Aurora

Template server-rendered untuk aplikasi tanpa Node. Semuanya PHP biasa dan memakai kelas
`.sc-*` dari `dist/aurora.css`, jadi cukup publikasikan aset sekali:

```php
use SmileCore\Theme\Aurora\Aurora;

$aurora = Aurora::from();
$aurora->publish(__DIR__ . '/../public');   // public/assets/aurora/*
```

Lalu render satu template:

```php
$title = 'Data Siswa';
$brand = 'DataSiswa';
$nav = [
    ['label' => 'Beranda', 'href' => '/', 'active' => true],
    ['label' => 'Siswa', 'href' => '/students'],
];
$content = $views->render('students.index', $data);

require $aurora->template('layout');
```

`Aurora::template($name)` mengembalikan path absolut dan menolak nama di luar
`[a-z][a-z0-9-]*`, sehingga nama dari input pengguna tidak bisa menunjuk berkas lain.

## Daftar template

| Template | Variabel |
|---|---|
| `layout.php` | `$title`, `$brand`, `$nav`, `$content` (HTML siap tampil), `$user` (opsional), `$assetBase` (default `/assets/aurora`), `$footer` (opsional), `$lang` (default `id`) |
| `auth.php` | `$title`, `$action`, `$email`, `$csrf` (opsional), `$errors` (list string), `$assetBase` |
| `table.php` | `$caption`, `$columns` (list string), `$rows` (list list string; satu sel per kolom), `$empty` |

`layout.php` dan `auth.php` menghasilkan dokumen HTML lengkap; `table.php` adalah potongan
yang ditempel di dalam konten. Semua nilai di-escape dengan `htmlspecialchars`, kecuali
`$content` yang dianggap sudah aman karena dirender oleh view aplikasi.

Di bawah 64rem sidebar disembunyikan dan `layout.php` menampilkan tombol menu di topbar.
Batas ini dipilih agar tabel lebar (10 kolom) tetap muat tanpa memotong tombol aksi.
Tombol itu membuka sidebar sebagai drawer (tutup lewat backdrop atau tombol Escape). Skrip
pembuka drawer hanya 15 baris, inline, dan memakai `csp_nonce()` bila helper itu tersedia;
tanpa nonce, CSP dengan `script-src 'self'` akan memblokirnya. Ganti dengan berkas JS sendiri
bila aplikasi memakai CSP ketat.

## Kartu statistik butuh container

`.sc-stat-grid` bisa dipakai di template PHP, tetapi grid ini mengikuti lebar isi, bukan lebar
jendela, lewat container query. Wadahnya adalah `.sc-page`; `layout.php` sudah membungkus
`$content` dengan kelas itu. Tanpa leluhur ber-`container-type: inline-size`, container query
tidak berlaku dan grid tetap satu kolom.

Halaman yang tidak memakai `layout.php` harus menambah wadahnya sendiri:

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

Template ini tidak memuat JavaScript. Bila butuh komponen interaktif (dialog, chart,
command palette), pakai jalur Svelte di `src/index.ts`.
