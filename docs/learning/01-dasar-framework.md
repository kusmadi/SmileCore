# 01 — Dasar framework dan mengenal SmileCore

**Yang dipelajari:** apa itu framework, masalah yang dipecahkannya, dan bagian-bagian
SmileCore.

**Prasyarat:** tidak ada.

## 1. Program biasa vs framework

Bayangkan kamu membuat aplikasi daftar tugas. Tanpa framework, kamu menulis sendiri:

- cara membaca alamat URL,
- cara mengambil data dari form,
- cara menghubungkan ke database,
- cara mencegah orang lain mengirim data berbahaya,
- cara menampilkan halaman error.

Framework menyediakan bagian-bagian itu sehingga kamu fokus pada aturan aplikasimu:
“tugas disimpan, ditampilkan, dan bisa dicentang”.

Framework bukan “sihir”. Ia tetap kode PHP yang bisa kamu baca dan ubah. Yang penting,
framework memberi **struktur**: semua orang di tim tahu di mana route, controller, model,
dan tampilan berada.

## 2. Istilah yang akan sering muncul

| Istilah | Arti sederhana |
|---|---|
| Request | Permintaan dari browser, mis. “buka /tamu” |
| Response | Balasan server: HTML, JSON, atau redirect |
| Route | Aturan “URL ini dijalankan oleh kode itu” |
| Controller | Fungsi yang menangani satu permintaan |
| Model | Wakil tabel database di dalam kode PHP |
| Migration | Resep membuat/mengubah tabel database |
| View | Template HTML yang menampilkan data |
| Middleware | Pemeriksaan yang berjalan sebelum controller (login, CSRF, batas ukuran) |
| ORM | Alat yang mengubah baris tabel menjadi objek PHP |

## 3. Mengenal SmileCore

SmileCore adalah advanced web framework PHP untuk HTTP, admin UI, API, dan landing page.
Framework menyediakan fondasi dan generator; aplikasi bisnis tetap ditulis di kode aplikasi
(`App\...`), bukan di package inti. Prinsip desainnya:

- **PHP native di server.** Tidak wajib Node.js saat produksi.
- **Aman secara bawaan.** Semua output di-escape, form dilindungi CSRF, query memakai
  parameter terikat.
- **Ramah shared hosting.** Cukup unggah folder `public/` dan atur `.htaccess`.
- **Generator yang jujur.** `smile new`, `bake`, `make:admin`, dan `make:landing`
  menghasilkan kode yang benar-benar berjalan, bukan contoh palsu.

Bagian besar SmileCore:

| Bagian | Fungsi |
|---|---|
| Framework | Kernel, router, database, ORM, view, session, cache, security |
| CLI (`smile`) | Membuat proyek, generator, migration, menjalankan server |
| Bake | Generator CRUD/API dari schema atau tabel database |
| Auth | Login, logout, reset password, role & permission |
| Aurora UI | Komponen Svelte 5 untuk tampilan modern |
| UI Generator | Panel admin + dashboard + CRUD Svelte |
| Landing Studio | Website statis dari section, dengan editor dan publikasi |
| Learning | Materi yang sedang kamu baca |

## 4. Alur satu permintaan

```text
Browser
  │  GET /tamu
  ▼
public/index.php  →  bootstrap/app.php  →  Kernel
                                            │
                        middleware (request id, keamanan, session, CSRF)
                                            ▼
                                          Router  →  GuestbookController@index
                                            ▼
                                    Service  →  Model  →  MySQL
                                            ▼
                                          View  →  HTML  →  Browser
```

Semua permintaan masuk lewat satu pintu (`public/index.php`). Itulah sebabnya pengaturan
keamanan dapat dipasang sekali untuk seluruh aplikasi.

## 5. Yang tidak perlu kamu takutkan

- **File banyak.** Sebagian besar adalah konfigurasi; kamu hanya menyentuh beberapa.
- **Istilah asing.** Setiap modul memperkenalkan istilah baru sedikit demi sedikit.
- **Error.** Error adalah petunjuk. Baca baris pertama, lihat file dan nomor barisnya.

## Cek pemahaman

1. Apa perbedaan route dan controller?
2. Mengapa output harus di-escape? Apa akibatnya jika tidak?
3. Di file mana semua request masuk pertama kali?

## Latihan

Tulis di buku catatanmu (atau file teks) tiga halaman yang ingin kamu buat dengan
SmileCore, dan data apa yang perlu disimpan untuk masing-masing. Contoh: “absensi —
menyimpan tanggal, siswa, dan status hadir”.

**Lanjut:** [02 — Instalasi & struktur folder](02-instalasi-dan-struktur.md)
