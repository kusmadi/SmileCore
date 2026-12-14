# ADR-0013 — Landing Studio section-based, output statis

Status: **diterima** (PHASE 10, 1 Desember 2026) — melaksanakan D9.

## Konteks

Blueprint §50–58 meminta developer membuat website landing/marketing dengan editor visual,
multi-halaman, SEO, dan publikasi. Target hosting termasuk shared hosting tanpa Node.js.

Pilihan yang dipertimbangkan:

1. **Drag-and-drop bebas** dengan pohon elemen arbitrer (seperti page builder komersial).
2. **Section-based**: daftar tipe section tetap dengan field dan varian layout.
3. **Integrasi CMS/headless eksternal**.

## Keputusan

Memakai **section-based** sesuai D9:

- `landing/site.json` adalah sumber kebenaran tunggal dan divalidasi setiap load/save.
- 17 tipe section, masing-masing dengan varian layout dan metadata field. Metadata yang
  sama menjadi schema panel editor, sehingga tipe baru otomatis tersedia di CLI, renderer,
  dan editor.
- Renderer menghasilkan HTML/CSS statis; tidak ada runtime PHP/Node di server tujuan.
- Editor dijalankan lokal lewat `landing:preview --edit`, hanya loopback, dengan token
  per-run, bukan panel admin publik.
- Publikasi bersifat aman: hanya berkas yang tercatat di manifest yang diganti/dihapus,
  dan setiap publikasi disimpan sebagai rilis untuk rollback.

## Konsekuensi

Positif:

- Output deterministik dan bisa di-audit sebagai berkas HTML/CSS biasa.
- Tidak ada attack surface CMS di hosting produksi.
- Schema field tunggal mencegah drift antara template, renderer, dan editor.
- Riwayat versi dan rollback tanpa database.

Negatif:

- Developer tidak bisa menyusun layout arbitrer; perubahan di luar section butuh edit CSS
  atau tipe section baru.
- HTML mentah, komponen kustom, dan drag bebas tidak didukung di v1.
- Editor hanya untuk pengembangan lokal; kolaborasi real-time tidak tersedia.

## Alternatif yang ditolak

- **Drag bebas**: kompleksitas model, validasi, dan aksesibilitas jauh lebih besar, dan
  output mudah rusak tanpa manfaat yang sepadan untuk v1.
- **Headless CMS eksternal**: menambah layanan dan biaya, serta bertentangan dengan target
  shared hosting tanpa dependensi.
