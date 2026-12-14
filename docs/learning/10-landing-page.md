# 10 — Landing page dengan Landing Studio

**Yang dipelajari:** membuat website statis multi-halaman dari section, mengeditnya, lalu
menerbitkannya tanpa database di server.

**Prasyarat:** modul 02. Tidak perlu menguasai PHP untuk modul ini.

## 1. Website statis itu apa

Website statis adalah kumpulan file HTML/CSS. Server hanya mengirim file; tidak ada PHP,
database, atau Node saat pengunjung membuka halaman. Cocok untuk profil sekolah, acara,
dan halaman promosi.

Landing Studio menyimpan sumber kebenaran di satu file `landing/site.json`, lalu membangun
HTML dari file itu.

## 2. Membuat situs

```bash
php smile make:landing "Sekolah Kita" --template=education --base-url=https://sekolah.test
```

Template yang tersedia:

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

`--base-url` dipakai untuk canonical, sitemap, dan robots. Tanpa itu situs tetap dibangun,
tetapi tiga hal tersebut tidak ditulis.

## 3. Mengedit

```bash
php smile landing:preview --edit
```

Buka `http://127.0.0.1:8124/`. Yang bisa dilakukan:

- memilih halaman,
- menambah section dari 17 tipe (hero, features, pricing, faq, contact, footer, ...),
- mengubah urutan, menyembunyikan, menduplikasi, menghapus,
- mengubah varian dan isi (termasuk daftar item),
- mengatur judul, deskripsi, SEO, dan tema (warna, radius, font),
- melihat pratinjau Desktop/Tablet/Mobile.

Perubahan disimpan otomatis ke `landing/site.json` (atau Ctrl-S). Undo/redo dengan
Ctrl-Z / Ctrl-Shift-Z.

Editor hanya menerima koneksi dari komputer sendiri (loopback). Jangan membukanya untuk
jaringan lain dan jangan menjalankannya di server produksi.

## 4. Membangun

```bash
php smile landing:build
php smile landing:build --base-url=https://sekolah.test
```

Hasil di `landing/build/`:

- `index.html` dan `<slug>.html` per halaman,
- `assets/style.css` responsif,
- `404.html`,
- `sitemap.xml` + `robots.txt` (bila `base-url` diisi),
- `.landing-manifest.json` (daftar berkas + hash).

Setiap halaman memuat viewport, title, description, canonical, Open Graph, dan JSON-LD.

## 5. Menerbitkan dan rollback

```bash
php smile landing:publish --output=public/site --message="Rilis awal"
php smile landing:versions
php smile landing:rollback 20261201093000-a1b2c3
```

- Setiap publikasi disimpan sebagai versi di `landing/releases/`.
- Hanya berkas yang tercatat di manifest yang diganti/dihapus; berkas lain tidak disentuh.
- Folder tujuan yang berisi berkas asing ditolak kecuali `--force`.
- Rollback menyalin kembali versi lama dan memperbarui `landing/current.json`.

## 6. Ekspor ke shared hosting

```bash
php smile landing:export --output=landing/export --base-url=https://sekolah.test
```

Unggah **isi** `landing/export/` ke `public_html` lewat File Manager atau FTP. Tidak perlu
PHP, Node, atau database. Bila ingin halaman 404 kustom, arahkan error document ke
`404.html` di panel hosting.

## 7. Yang perlu diperiksa sebelum publikasi

- Semua tautan mengarah ke halaman yang ada.
- Teks tidak memuat data pribadi siswa.
- Gambar punya teks alternatif.
- Kontak/newsletter mengarah ke layanan nyata; form newsletter tidak mengirim email sendiri.
- `base-url` memakai `https://` dan domain yang benar.
- Uji di ponsel: menu, tombol, dan teks tidak terpotong.

## Latihan

1. Buat situs `company` untuk usaha fiktif.
2. Ubah hero, tambah section FAQ dan kontak.
3. Build, lalu buka `landing/build/index.html` di browser.
4. Publikasikan, ubah satu teks, publikasikan lagi, lalu rollback ke versi pertama.
5. Ekspor dan hitung jumlah file di folder hasil.

## Cek pemahaman

1. Mengapa situs hasil build tidak membutuhkan database?
2. Apa fungsi `base-url`?
3. Mengapa publishing tidak boleh menghapus berkas asing?

**Lanjut:** [11 — Keamanan database](11-keamanan-database.md)
