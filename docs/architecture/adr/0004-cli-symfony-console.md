# ADR-0004 — `symfony/console` untuk CLI, bukan CLI buatan sendiri

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D7, D17
- **Menggantikan:** —

## Konteks

Binary `smile` adalah antarmuka utama pengguna SmileCore (Bake, migrate, auth:install, landing:*). Kualitas CLI menentukan kesan pertama: bantuan yang jelas, saran perintah, tabel, progress, prompt interaktif, warna, dan perilaku `--no-interaction` yang konsisten untuk CI.

Menulis semua itu sendiri berarti mengerjakan ulang parser argumen, formatter tabel, dan deteksi TTY — pekerjaan besar yang bukan pembeda produk.

## Keputusan

1. **`symfony/console` ^7 (MIT)** dipakai sebagai fondasi CLI, hanya di `smilecore/cli` — tidak pernah di-`require` oleh `smilecore/framework` sehingga runtime web tidak terpengaruh.
2. API publik SmileCore adalah **nama, argumen, opsi, dan exit code** perintah, bukan kelas Symfony. Perintah SmileCore dibungkus kelas dasar kita `SmileCore\Cli\Command\Command` agar signature Symfony tidak bocor ke dokumentasi pengguna.
3. Exit code tetap milik kita (`ExitCode`), memetakan pengecualian ke 0/1/2/3/4/5/6/7/8/130 sesuai blueprint §7.2.
4. Perintah hanya didaftarkan bila sudah diimplementasikan dan diuji. Registry menyimpan perintah *planned* dengan flag `hidden`, sehingga `smile list` tidak pernah menampilkan perintah palsu.
5. Output: data ke stdout, diagnostik ke stderr. Setiap perintah mendukung `--json` bila keluarannya berupa data.
6. `--no-interaction`, `--ansi/--no-ansi`, `-v/-vv/-vvv`, `--quiet` diwarisi dari Symfony dan dihormati oleh semua prompt kita.

## Konsekuensi

**Positif**

- Bantuan, saran salah-ketik, tabel, progress, dan prompt interaktif sudah matang dan teruji.
- Tidak ada biaya di runtime web: dependency hanya untuk proses CLI.
- Mudah dites: `CommandTester` dari Symfony dipakai di unit test.

**Negatif / biaya**

- Satu dependency besar (MIT) di jalur CLI; ukuran `vendor/` bertambah untuk pengguna yang menginstal CLI.
- Perubahan mayor Symfony 8 memerlukan penyesuaian; dibatasi dengan kelas dasar kita dan versi `^7`.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| CLI buatan sendiri | Biaya besar untuk kualitas lebih rendah pada hal-hal dasar |
| `minicli/minicli` | Terlalu minimal: tanpa tabel, prompt, atau exit-code handling |
| `laravel/console` | Menarik serta-merta ekosistem Laravel yang ingin kita hindari |

## Rujukan

- `docs/architecture/blueprint.md` §6.2, §7
- D7 di `docs/architecture/decisions.md`
