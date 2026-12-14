# Latihan dan tantangan

Latihan diurutkan mengikuti modul. Setiap latihan punya **bukti** yang harus dikumpulkan,
bukan hanya “sudah dicoba”.

## Cara memakai

- Kerjakan satu modul, lalu satu latihan. Jangan melompat.
- Simpan bukti di folder `latihan/` (screenshot, potongan log, atau catatan).
- Bila macet lebih dari 20 menit, baca error dari baris pertama dan jalankan
  `php smile doctor`.
- Jangan memakai data siswa asli. Gunakan nama fiktif.

## Modul 01–03 — dasar

1. **Halaman profil** — buat route `/profil` yang menampilkan nama, kelas, dan hobi dari
   array di controller. Bukti: kode + tangkapan halaman.
2. **Route aman** — buat `/nilai/{id}` dengan constraint angka. Uji `/nilai/abc` dan
   tunjukkan 404. Bukti: keluaran `curl -i`.
3. **Route list** — tampilkan daftar route dan jelaskan tiga kolomnya. Bukti: potongan
   `route:list` + penjelasan.

## Modul 04–05 — data

4. **Tabel mata pelajaran** — buat migration `subjects` (`name`, `hours`), model, dan
   seeder tiga baris. Bukti: struktur tabel + isi data.
5. **Validasi** — tolak nama mata pelajaran kurang dari 3 karakter di service. Bukti:
   tangkapan pesan error.
6. **CRUD siswa** — hasilkan `bake crud Student --api`, lalu tambah dua siswa lewat form.
   Bukti: halaman daftar + respons API.
7. **Relasi** — hubungkan siswa ke kelas, tampilkan nama kelas di halaman detail siswa.
   Bukti: kode relasi + halaman detail.

## Modul 06 — keamanan akun

8. **Login** — pasang auth, buat satu akun, lindungi `/students`. Bukti: redirect saat
   belum login dan halaman setelah login.
9. **Permission** — buat role `Guru` dengan `students.view` saja. Bukti: 403 saat mencoba
   `students.delete`, termasuk lewat `curl`.
10. **Registrasi mati** — matikan registrasi dan tunjukkan `/register` menjadi 404.
    Bukti: status HTTP.

## Modul 07 — API

11. **Endpoint baru** — buat `/api/v1/subjects` dengan pagination dan pencarian. Bukti:
    respons JSON dengan `meta`.
12. **Validasi API** — kirim body tanpa `name`, tunjukkan envelope error 422. Bukti:
    respons + `request_id`.
13. **Token** — buat token ability `subjects.read`, uji dengan dan tanpa token. Bukti:
    status 200 dan 401.

## Modul 08–09 — tampilan

14. **Panel admin** — pasang `make:admin`, bangun aset, buka `/admin`. Bukti: tangkapan
    dashboard.
15. **Resource kedua** — tambah `Subject` lewat `--ui`, pastikan menu siswa tidak hilang.
    Bukti: daftar menu.
16. **Aksesibilitas** — jalankan `npm run check`, perbaiki satu peringatan. Bukti: sebelum
    dan sesudah.

## Modul 10 — landing page

17. **Company profile** — ikuti tutorial, publikasikan, lalu rollback. Bukti: dua versi di
    `landing:versions` dan halaman setelah rollback.
18. **SEO** — isi title/description setiap halaman, tunjukkan canonical dan sitemap. Bukti:
    potongan HTML + `sitemap.xml`.

## Modul 11–12 — keamanan & deploy

19. **Audit query** — cari satu query yang menyambung input (boleh contoh buatan), perbaiki,
    dan jelaskan. Bukti: sebelum/sesudah.
20. **Backup** — backup database, hapus satu baris di database latihan, restore. Bukti:
    catatan langkah + data kembali.
21. **Rencana deploy** — tulis 8 langkah deploy proyekmu, termasuk `.env` produksi dan
    migration. Bukti: dokumen satu halaman.

## Mini project (pilih satu)

| Proyek | Yang dipakai | Nilai tambah |
|---|---|---|
| Perpustakaan | CRUD buku + anggota, relasi peminjaman | tanggal kembali, status |
| Inventaris | CRUD barang + kategori | stok minimum, filter |
| Kas Kelas | CRUD transaksi + saldo | laporan bulanan |
| Absensi | siswa + kehadiran harian | rekap per kelas |
| Pendaftaran | form publik + admin | validasi email/telepon |
| Company Profile | Landing Studio | multi-halaman + SEO |

Syarat mini project:

- Memakai minimal satu relasi atau agregasi.
- Semua form divalidasi di server.
- Ada halaman daftar dengan pencarian dan pagination.
- Ada satu endpoint API yang diuji dengan `curl`.
- Tidak ada rahasia di kode.
- Bisa dijalankan dari nol mengikuti README-mu sendiri.

## Rubrik penilaian

| Aspek | 4 | 3 | 2 | 1 |
|---|---|---|---|---|
| Kebenaran | semua fitur berjalan | satu fitur kecil gagal | beberapa gagal | tidak berjalan |
| Keamanan | validasi + permission + escape | satu celah kecil | beberapa celah | input dipercaya mentah |
| Struktur | route/controller/service/model rapi | sedikit tumpang tindih | logika di view | semua di satu file |
| Dokumentasi | README bisa diikuti orang lain | kurang satu langkah | membingungkan | tidak ada |
| Pengujian | bukti untuk setiap fitur | sebagian besar | sedikit | tidak ada |

Nilai akhir = rata-rata aspek. Minimal 3 untuk dinyatakan lulus.

## Tantangan lanjutan

- Tambahkan test otomatis untuk satu service (PHPUnit).
- Tambahkan rate limit pada form publik.
- Tambahkan audit log untuk aksi hapus.
- Buat worker antrean untuk mengirim email notifikasi.
- Ukur waktu respons daftar 1.000 baris sebelum/sesudah index.
