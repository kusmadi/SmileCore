# Tutorial — Company Profile

Kamu akan membuat website company profile statis: beranda, tentang, bidang usaha, dan
kontak. Tidak perlu database.

**Waktu:** sekitar 45 menit. **Level:** pemula.

## 1. Siapkan proyek

```bash
php packages/cli/bin/smile new profil-perusahaan
cd profil-perusahaan
```

Database tidak wajib untuk tutorial ini, tetapi `smile new` tetap membuat `.env`. Kamu
boleh mengabaikan `DB_*` selama tidak menjalankan perintah database.

## 2. Buat situs

```bash
php smile make:landing "CV Cahaya Nusantara" \
  --template=company \
  --base-url=https://cahaya-nusantara.test
```

Hasilnya `landing/site.json` dengan empat halaman: Beranda, Tentang, Bidang Usaha, Kontak.

## 3. Edit lewat editor

```bash
php smile landing:preview --edit
```

Buka `http://127.0.0.1:8124/`.

Lakukan berurutan:

1. **Beranda** — ubah hero: judul, subjudul, tombol.
2. Tambah section **features** untuk tiga layanan.
3. Tambah section **stats** (jumlah proyek, tahun pengalaman).
4. **Tentang** — ubah teks profil dan tambah **team**.
5. **Bidang Usaha** — ganti isi kartu.
6. **Kontak** — isi alamat, email, telepon.
7. Atur tema: warna utama, radius, font.
8. Isi SEO tiap halaman (title + description).
9. Pratinjau Mobile (390 px), pastikan tombol tidak terpotong.

Perubahan tersimpan otomatis. Tutup editor, jalankan lagi, dan pastikan isinya tetap ada.

## 4. Build

```bash
php smile landing:build --base-url=https://cahaya-nusantara.test
```

Buka `landing/build/index.html` langsung di browser. Periksa:

- navigasi antar halaman,
- tampilan di ponsel,
- tautan kontak (`mailto:`/`tel:`),
- `404.html`,
- `sitemap.xml` dan `robots.txt`.

## 5. Publikasikan

```bash
php smile landing:publish --output=public/site --message="Rilis awal"
php smile landing:versions
```

Buka `http://127.0.0.1:8000/site/` (jalankan `php smile serve` bila belum). Lakukan satu
perubahan teks, publikasikan lagi, lalu lihat daftar versi.

## 6. Rollback

```bash
php smile landing:rollback <id-versi-pertama>
```

Muat ulang halaman dan pastikan teks kembali ke versi pertama. Rollback tidak menghapus
versi lain; ia hanya mengaktifkan versi lama.

## 7. Ekspor ke hosting

```bash
php smile landing:export --output=landing/export --base-url=https://cahaya-nusantara.test
```

Unggah isi `landing/export/` ke `public_html`. Tidak ada PHP atau database yang perlu
disiapkan.

## 8. Daftar periksa

- [ ] Semua halaman bisa dibuka dari menu.
- [ ] Tidak ada teks “Lorem ipsum” atau data contoh yang tertinggal.
- [ ] Email/telepon benar.
- [ ] Gambar punya teks alternatif.
- [ ] `base-url` memakai domain final dan `https://`.
- [ ] Tampilan mobile rapi.
- [ ] Sitemap memuat semua halaman.
- [ ] Rollback berhasil diuji.

## 9. Tantangan

1. Buat halaman kelima “Karier” dan tambahkan ke navigasi.
2. Tambahkan section FAQ dan periksa JSON-LD `FAQPage` di HTML.
3. Buat dua tema warna berbeda untuk dua versi rilis, lalu bandingkan.
4. Jelaskan mengapa hasil build tidak membutuhkan database.

## Selesai?

Kamu sudah membuat, menerbitkan, dan mengembalikan versi sebuah website statis. Lanjut ke
[latihan](../exercises.md) untuk proyek berikutnya.
