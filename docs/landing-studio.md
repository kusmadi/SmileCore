# Landing Studio

Landing Studio membuat website statis responsif dari section, menerbitkannya ke folder
publik, dan menyimpan riwayat versi untuk rollback. Tidak ada Node.js atau database di
server tujuan: hasilnya hanya HTML, CSS, dan aset.

## Alur singkat

```bash
php smile make:landing "Nama Sekolah" --template=education --base-url=https://sekolah.test
php smile landing:preview --edit
php smile landing:publish --output=public/site --message="Rilis awal"
```

`make:landing` menulis `landing/site.json`. Setelah itu semua perubahan dilakukan lewat
editor (`--edit`) atau langsung pada JSON; setiap build memvalidasi ulang dokumen.

## Template

`make:landing --template=` menerima:

| Template | Halaman |
|---|---|
| `saas` | Beranda, Harga, Tentang, Kontak |
| `education` | Beranda, Program, Tentang, Kontak |
| `business` | Beranda, Layanan, Tentang, Kontak |
| `company` | Beranda, Tentang, Bidang Usaha, Kontak |
| `portfolio` | Beranda, Karya, Tentang, Kontak |
| `event` | Beranda, Agenda, Kontak |
| `campaign` | Beranda, Kontak |
| `coming-soon` | Beranda |
| `blank` | Beranda kosong |

Alias: `company-profile`, `product`, `product-campaign`, `event-registration`,
`portfolio-site`.

Setiap halaman punya judul, slug (`''` untuk beranda → `index.html`), flag navigasi, dan
SEO (`title`, `description`, `image`, `noindex`). Template juga menambahkan footer berisi
tautan halaman ke setiap halaman.

## Section

17 tipe section dengan varian layout:

`hero` (centered/split/gradient), `features` (grid/list), `benefits` (split/cards),
`stats` (inline/cards), `logos` (row/grid), `testimonials` (cards/quote),
`pricing` (cards/compact), `comparison` (table), `gallery` (grid/masonry),
`video` (wide/narrow), `team` (grid/compact), `partners` (row/grid), `faq`
(list/two-columns), `contact` (split/centered), `newsletter` (banner/inline),
`cta` (centered/banner), `footer` (columns/simple).

Field tiap tipe didefinisikan di `SectionLibrary::definitions()` dan dipakai bersama oleh
renderer, template, dan panel editor. Section punya `id`, `variant`, `visible`, `content`,
dan `style` (background/teks opsional). Urutan section menentukan urutan render.

```json
{
  "id": "a1b2c3d4",
  "type": "features",
  "variant": "grid",
  "visible": true,
  "content": {
    "title": "Layanan",
    "items": [{ "icon": "bolt", "title": "Cepat", "description": "..." }]
  },
  "style": {}
}
```

## Editor section

```bash
php smile landing:preview --edit            # http://127.0.0.1:8124/
php smile landing:preview --edit --port=8125
```

- Server hanya menerima host loopback (`127.0.0.1`, `localhost`, `::1`).
- Setiap run membuat token acak yang ditanam di halaman editor; API menolak permintaan
  tanpa `X-Landing-Token` yang cocok atau dengan `Sec-Fetch-Site` lintas-origin.
- Panel kiri: daftar section per halaman (pilih, naik/turun, sembunyikan, duplikat, hapus,
  tambah tipe baru) dan pemilih halaman.
- Panel kanan: properti section (varian + field, termasuk repeater), pengaturan halaman,
  SEO, dan tema (warna, radius, font).
- Simpan otomatis 900 ms setelah perubahan, atau Ctrl-S / tombol Simpan. Setiap simpan
  menulis `landing/site.json` lalu membangun ulang `landing/build` dan memuat ulang
  pratinjau.
- Undo/redo (Ctrl-Z / Ctrl-Shift-Z) berlaku untuk perubahan di sesi editor.
- Pratinjau perangkat: Desktop, Tablet (768 px), Mobile (390 px).

Tanpa `--edit`, perintah yang sama menyajikan `landing/build` apa adanya.

## Build

```bash
php smile landing:build
php smile landing:build --output=public/site --base-url=https://contoh.test --force
```

Output:

- `<slug>.html` / `index.html` per halaman
- `assets/style.css` dengan tema dan media query responsif
- `404.html`
- `sitemap.xml` + `robots.txt` (hanya bila `baseUrl` diisi)
- `.landing-manifest.json` (daftar berkas dan hash)

Setiap halaman memuat viewport, title, description, canonical, Open Graph, JSON-LD
(`WebSite`, `WebPage`, `FAQPage` bila ada section FAQ), dan `theme-color`. Bila `baseUrl`
kosong, build tetap berjalan tetapi mencatat bahwa canonical/sitemap/robots tidak ditulis.

## Publikasi, versi, rollback

```bash
php smile landing:publish --output=public/site --message="Rilis awal"
php smile landing:versions
php smile landing:rollback 20261201093000-a1b2c3
```

`landing:publish` membangun ulang situs, menyalin hasil ke
`landing/releases/<YmdHis>-<hex6>/files`, menulis `release.json`, lalu menyalin rilis ke
folder publik dan mencatatnya di `landing/current.json`.

Publishing tidak pernah menghapus berkas yang bukan buatannya: hanya path di
`.landing-manifest.json` sebelumnya yang diganti atau dihapus. Folder tujuan yang sudah
berisi berkas lain tanpa manifest ditolak kecuali `--force` (berkas asing tetap aman).

`landing:rollback <id>` menyalin kembali berkas versi ke folder publikasinya dan
memperbarui `current.json`. ID valid berbentuk `YYYYmmddHHMMSS-xxxxxx` dan bisa dilihat di
`landing:versions`.

## Ekspor ke shared hosting

```bash
php smile landing:export --output=landing/export --base-url=https://contoh.test
```

Unggah isi folder hasil ekspor ke `public_html`. Tidak perlu PHP, Node, atau database;
pastikan `.htaccess`/konfigurasi server mengarahkan 404 ke `404.html` bila diinginkan.

## Keamanan dan batasan

- Output hanya boleh ke folder khusus; proyek root dan `landing/` (selain `landing/build`)
  ditolak. `..` pada path pratinjau editor ditolak.
- Semua konten section di-escape; URL dibatasi ke `http(s)`, `mailto`, `tel`, dan path
  relatif. HTML mentah tidak didukung.
- Newsletter memakai form dengan `action` eksternal; tidak ada backend pengiriman email.
- Editor adalah alat pengembangan lokal: jangan meneruskannya ke jaringan publik atau
  menjalankannya di server produksi.
- Belum ada drag bebas, komponen kustom, atau multi-bahasa per halaman (sesuai D9).

## Exit code CLI

| Kode | Arti |
|---|---|
| 0 | Sukses |
| 2 | Pemakaian salah (argumen/opsi/host/port) |
| 3 | Bukan proyek SmileCore |
| 5 | Data situs/template/section/URL tidak valid |
| 6 | Situs atau versi tidak ditemukan |
| 7 | Konflik: `site.json`/slug/folder tujuan sudah ada |
