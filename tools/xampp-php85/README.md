# XAMPP PHP 8.5 — paket drop-in (copy → jalankan)

Upgrade PHP di dalam XAMPP **tanpa brew**, **tanpa PHP di luar XAMPP**. Semua
library yang dipakai PHP 8.5 adalah library bawaan XAMPP sendiri + library
sistem macOS (libcurl/libxml2/libz/libsqlite3). PHP 8.2 lama **tidak dihapus**,
hanya diganti module Apache-nya, jadi bisa dibalik kapan saja.

---

## 1. Isi folder

```
tools/xampp-php85/
├── README.md          ← file ini
├── build-php85.sh     ← build PHP 8.5 dari source (kalau dist/ belum ada)
├── package.sh         ← susun folder dist/ dari hasil build
├── paths.sh           ← lokasi artefak hasil mesin (di luar repo), dipakai skrip lain
├── apply.sh           ← PASANG + aktifkan PHP 8.5 di XAMPP (sudo)
├── rollback.sh        ← kembalikan ke PHP 8.2 (sudo)
├── setup-vhosts.sh    ← jadikan XAMPP di port 80 + vhost per situs (sudo)
├── verify.sh          ← cek PHP 8.5 + vhost + port 80 + MariaDB 3306
├── setup-autostart.sh      ← pasang LaunchDaemon: XAMPP start saat boot (sudo)
├── autostart-apache.sh     ← wrapper Apache untuk LaunchDaemon com.xampp.apache
├── autostart-mariadb.sh    ← wrapper MariaDB untuk LaunchDaemon com.xampp.mariadb
├── com.xampp.apache.plist  ← LaunchDaemon Apache (port 80, root)
├── com.xampp.mariadb.plist ← LaunchDaemon MariaDB (port 3306, turun ke _mysql)
├── restart-apache-launchd.sh ← pindahkan Apache manual → dipegang launchd (sudo)
└── test-boot-launchd.sh     ← uji boot: bootout + bootstrap kedua daemon (sudo)
```

Artefak hasil mesin **tidak** disimpan di repo. Semua skrip membaca `paths.sh`
(`XAMPP85_STATE`, default `~/Library/Application Support/SmileCore/xampp-php85`):

```
~/Library/Application Support/SmileCore/xampp-php85/
├── dist/              ← hasil siap pakai (package.sh): php85/bin/php, libphp85.so, php.ini
├── backup-*/          ← backup PHP 8.2 + httpd-xampp.conf (apply.sh)
└── config-backups/    ← salinan httpd.conf / httpd-vhosts.conf / hosts (setup-vhosts.sh)
```

Override lokasinya dengan `XAMPP85_STATE=/path/lain ./package.sh` (berlaku juga
untuk `apply.sh`, `rollback.sh`, dan `setup-vhosts.sh`).

---

## 2. Cara pakai paling cepat (kalau `dist/` sudah ada)

```bash
cd "$HOME/Library/Application Support/SmileCore/xampp-php85/dist"
sudo ./apply.sh
```

`apply.sh` akan:

1. Backup `modules/libphp.so` (PHP 8.2) + `etc/extra/httpd-xampp.conf`
   ke `~/Library/Application Support/SmileCore/xampp-php85/backup-TANGGAL-JAM/`
   (di luar repo).
2. Copy `php85/bin/php` → `/Applications/XAMPP/xamppfiles/php85/bin/php`.
3. Copy `libphp85.so` → `/Applications/XAMPP/xamppfiles/modules/libphp85.so`.
4. Bikin `php85/etc/php.ini` → symlink ke `etc/php.ini` XAMPP (satu setelan
   untuk dua versi, tidak dobel).
5. Ganti baris di `httpd-xampp.conf`:
   `LoadModule php_module modules/libphp.so` →
   `LoadModule php_module modules/libphp85.so`.
6. Restart Apache, lalu cek: `php -v`, `phpinfo.php`, phpMyAdmin, MariaDB.

Kalau berhasil, `phpinfo.php` menampilkan **PHP Version 8.5.x**.

### Sudah diterapkan di mesin ini (hasil verifikasi)

- `httpd-xampp.conf` sekarang: `LoadModule php_module modules/libphp85.so`
- **phpinfo: PHP Version 8.5.13** (Apache 2.4.56 + PHP 8.5.13)
- **phpMyAdmin: HTTP 200**
- CLI: `8.5.13` dengan `gd bcmath intl zip mysqli opcache zlib ldap …` aktif
- Backup PHP 8.2 + conf (dipakai `rollback.sh`):
  `~/Library/Application Support/SmileCore/xampp-php85/dist/backup-20261205-055356/`
  (satu-satunya salinan; duplikatnya di `/Volumes/DATA/BACKUPS/` dan sisa build `/tmp/php-build`
  sudah dihapus 5 Des 2026)
- Backup config sebelum vhost/`User` diubah:
  `~/Library/Application Support/SmileCore/xampp-php85/config-backups/`
  (`httpd.conf`, `httpd-vhosts.conf`, `hosts`)

### Port 80: Apache XAMPP, Apache macOS dihentikan

Sejak 5 Des 2026 Apache XAMPP memakai **port 80**; Apache bawaan macOS
(`org.apache.httpd`) dihentikan **dan** di-disable supaya port 80 tidak direbut
saat boot:

```bash
# jalankan semua sekaligus (hak admin)
sudo ./setup-vhosts.sh

# cek
./verify.sh
curl -s http://localhost/dashboard/phpinfo.php | grep -o "PHP Version [0-9.]*"
```

`setup-vhosts.sh` melakukan `launchctl bootout system/org.apache.httpd` +
`launchctl disable system/org.apache.httpd`, lalu `httpd.conf` XAMPP di-set
`Listen 80`, vhost per situs dipasang, dan Apache XAMPP di-restart.
Kalau nanti mau Apache macOS hidup lagi:
`sudo launchctl enable system/org.apache.httpd` lalu `sudo launchctl bootstrap system /System/Library/LaunchDaemons/org.apache.httpd.plist`
(sebelum itu XAMPP harus pindah port / dihentikan dulu).

### Autostart saat boot (launchd)

Agar **port 80 tetap aktif setelah reboot**, Apache XAMPP dan MariaDB dijalankan
olehh **dua LaunchDaemon** (bukan LaunchAgent: port 80 butuh root, dan daemon
berjalan saat boot sebelum login):

| Label | Proses | Port | Wrapper |
|---|---|---|---|
| `com.xampp.apache` | `httpd -DFOREGROUND` (master root, worker `smilecodes`) | 80 | `autostart-apache.sh` |
| `com.xampp.mariadb` | `mysqld_safe` (turun ke `_mysql` lewat `my.cnf`) | 3306 | `autostart-mariadb.sh` |

Pasang sekali (hak admin, otomatis verifikasi):

```bash
sudo ./setup-autostart.sh
```

Skrip itu memasang plist ke `/Library/LaunchDaemons/com.xampp.*.plist`,
menghentikan Apache/MariaDB XAMPP yang dijalankan manual, lalu
`launchctl bootstrap system` kedua daemon.

Cek / operasikan:

```bash
launchctl print system/com.xampp.apache | grep -E "state|pid"
launchctl print system/com.xampp.mariadb | grep -E "state|pid"
launchctl kickstart -k system/com.xampp.apache   # restart (admin)
launchctl kickstart -k system/com.xampp.mariadb  # restart (admin)
sudo ./test-boot-launchd.sh                       # uji boot supaya yakin
```

Catatan penting:

- Skrip wrapper ada di volume `DATA`. Karena volume itu bisa belum ter-mount saat
  boot, plist menunggu dulu (cek tiap 5 detik, maksimal 60 menit) sampai skrip
  ada, baru menjalankannya. Bila tetap tidak ada, kejadian dicatat ke log sistem
  (`logger -t com.xampp.apache`) lalu daemon keluar dengan kode 1.
- Wrapper **tidak dobel start**: kalau `:80`/`:3306` sudah didengar proses lain
  (mis. XAMPP Application Manager), wrapper hanya mencatat dan keluar 0.
  Karena itu, kalau XAMPP di-start manual dari Application Manager, port tetap
  dipegang proses manual itu; setelah reboot launchd yang menyalakan.
- Jangan pakai tombol Stop Apache/MySQL di XAMPP Application Manager untuk
  berhenti permanen: proses akan hidup lagi hanya lewat `launchctl kickstart`
  atau reboot (tidak ada KeepAlive, jadi tidak langsung respawn).
- `launchctl bootout system/<label>` = matikan, `launchctl bootstrap system` =
  nyalakan lagi (yang dipakai saat boot).
- Log: `/Applications/XAMPP/xamppfiles/logs/launchd-apache.log`,
  `logs/launchd-mariadb.log`, `var/mysql/launchd-mariadb.err.log`.
- `--log-error` MariaDB **wajib** di dalam `var/mysql/` (milik `_mysql`);
  di `logs/` (milik `root:daemon`) helper kena `Errcode: 13 Permission denied`.
- Wrapper me-redirect stdout/stderr sendiri agar pemanggil (launchctl/terminal)
  tidak ikut menahan pipe dan command pemasangan tidak menggantung.
- Plist menunjuk path absolut proyek
  (`/Volumes/DATA/PROJECTS/SmileCodes/SmileCore/tools/xampp-php85/…`).
  Kalau folder proyek dipindah/di-rename, jalankan ulang
  `sudo ./setup-autostart.sh` agar path di plist ikut baru.
- Port 80 dipegang worker `smilecodes` (master `httpd` root, sesuai `httpd.conf`);
  MariaDB `mysqld_safe` root lalu `mysqld` turun ke `_mysql`. TCP 3306
  terverifikasi lewat `mysql -h127.0.0.1`.

### Balik ke PHP 8.2

```bash
sudo ./rollback.sh
```

---

## 3. Kalau `dist/` belum ada (build sendiri, sekali saja)

Butuh Xcode Command Line Tools (`xcode-select --install`) dan jaringan.

```bash
cd tools/xampp-php85
./build-php85.sh      # unduh source + configure + make (1-2 jam di mesin lama)
./package.sh          # hasil → $XAMPP85_STATE/dist
cd "$XAMPP85_STATE/dist" && sudo ./apply.sh
```

`build-php85.sh` sudah otomatis menangani semua jebakan yang bikin build gagal:

| Masalah | Penyebab | Penanganan |
|---|---|---|
| `Package 'openssl' not found` | `.pc` XAMPP berisi placeholder `@@XAMPP_COMMON_ROOTDIR@@` | disalin ke `/tmp/php-pkgconfig`, placeholder diganti |
| `Please specify the install prefix of iconv` | XAMPP tidak punya iconv | `--with-iconv=<SDK>/usr` |
| `libcurl >= 7.61.0 were not met` | XAMPP membawa curl 7.53.1 | link ke `/usr/lib/libcurl.4.dylib` (macOS 8.7) |
| `Undefined _u_sprintf_66` | di XAMPP ada di `libicuio`, bukan `libicuuc` | tambah `-licuio` |
| `use of undeclared identifier 'CURL_...'` | `curl.h` lama XAMPP menutupi yang baru | header sistem ditaruh paling depan di `INCLUDES` |
| module tidak bisa load di Apache | beda `-bundle_loader` | build lewat `apxs` XAMPP |

---

## 4. Verifikasi setelah apply

```bash
# CLI
/Applications/XAMPP/xamppfiles/php85/bin/php -v

# Apache (phpinfo)
curl -s http://localhost/dashboard/phpinfo.php | grep -o "PHP Version [0-9.]*"

# phpMyAdmin
curl -s -o /dev/null -w "%{http_code}\n" http://localhost/phpmyadmin/

# MariaDB
/Applications/XAMPP/xamppfiles/bin/mysqladmin -u root ping
```

Yang diharapkan: `PHP 8.5.x`, HTTP 200, dan `mysqld is alive`.

---

## 5. Yang perlu diketahui

- Paket ini **spesifik mesin ini**: macOS Intel (x86_64), XAMPP di
  `/Applications/XAMPP/xamppfiles`. Library di-link dengan path absolut ke
  XAMPP + library sistem macOS. Kalau XAMPP dipindah/di-update, build ulang.
- Module PHP 8.2 tetap disimpan sebagai `modules/libphp.so` (tidak ditimpa),
  jadi `rollback.sh` hanya mengganti satu baris config.
- `php85/etc/php.ini` adalah symlink ke `etc/php.ini` XAMPP. Kalau mau setelan
  terpisah untuk PHP 8.5: hapus symlink itu, salin `etc/php.ini` jadi file
  biasa, lalu edit.
- Ekstensi yang dibangun: bcmath, bz2, calendar, ctype, curl, date, dom, exif,
  fileinfo, filter, ftp, gd (jpeg+freetype+webp), hash, iconv, intl, json,
  ldap, libxml, mbstring, mysqli, mysqlnd, openssl, pcntl, pcre, PDO,
  pdo_mysql, pdo_sqlite, Phar, posix, random, session, shmop, SimpleXML, soap,
  sockets, SPL, sqlite3, sysvsem, sysvshm, sysvmsg, tokenizer, uri, xml,
  xmlreader, xmlwriter, zip, zlib, opcache.
  (Tidak dibangun: imap — sudah dihapus dari PHP 8.4; xsl/tidy/pgsql — library
  tidak tersedia di XAMPP; gettext — butuh libintl dari luar XAMPP.)
- Kalau Apache gagal start setelah apply: cek `logs/error_log`, lalu
  `sudo ./rollback.sh` untuk kembali ke PHP 8.2.

---

## 6. Build ulang manual (setara build-php85.sh)

Semua perintah ada di `build-php85.sh`; ringkasnya:

```bash
X=/Applications/XAMPP/xamppfiles
SDK=$(xcrun --show-sdk-path)
cp "$X"/lib/pkgconfig/*.pc /tmp/php-pkgconfig/
sed -i '' "s|@@XAMPP_COMMON_ROOTDIR@@|$X|g" /tmp/php-pkgconfig/*.pc
# lalu configure dengan env:
#   PKG_CONFIG_PATH=/tmp/php-pkgconfig
#   CURL_LIBS=$SDK/usr/lib/libcurl.4.dylib
#   ICU_LIBS="-L$X/lib -licuio -licui18n -licuuc -licudata"
#   --with-iconv=$SDK/usr ... (lihat script)
```

## Apache XAMPP di port 80 + vhost per situs (5 Des 2026)

Keputusan: **XAMPP memakai port 80** dan **MariaDB di 3306** (default XAMPP).
Supaya port 80 bebas, Apache bawaan macOS (`org.apache.httpd`) dihentikan dan
di-disable; XAMPP tetap jalan sebagai `smilecodes` agar bisa menulis `storage/`
proyek Laravel.

### Setelan yang dipakai
| Item | Nilai |
|---|---|
| `Listen` | `80` (httpd.conf baris 52) |
| `User` / `Group` | `smilecodes` / `staff` (baris 173-174) |
| `Include etc/extra/httpd-vhosts.conf` | aktif (baris 488) |
| Vhost | `localhost`→htdocs, `jagotka.test`→`JagoTKA/backend/public`, `supersmk.test`→`supersmk/public`, `sia.test`→`sia/public`, `phpmyadmin.test`→`/Volumes/DATA/PROJECTS/Web/phpmyadmin` |
| `/etc/hosts` | `127.0.0.1 jagotka.test supersmk.test sia.test phpmyadmin.test` |
| Apache macOS | `org.apache.httpd` **dihentikan + di-disable** (`launchctl bootout` + `launchctl disable`) |
| Database | MariaDB XAMPP `3306`, `root` tanpa password; `DB_PASSWORD` di `.env` ketiga proyek dikosongkan (backup `.env.bak-*` di tiap proyek) |

### Kenapa `User smilecodes`
Situs Laravel ada di `/Volumes/DATA/PROJECTS/...` milik user `smilecodes`. Kalau Apache jalan
sebagai `daemon`, Laravel tidak bisa menulis `storage/framework/views`; PHP 8.5 memunculkan
warning `tempnam(): file created in the system's temporary directory` dari
`Illuminate/Filesystem/Filesystem.php:222` saat kompilasi Blade, dan Laravel mengubah warning
itu menjadi `ErrorException` → **500**. Menjalankan Apache sebagai pemilik folder menyelesaikan
ini tanpa mengubah permission/chown folder proyek.

### Troubleshooting yang sudah terbukti
- **Semua URL balas 302 `/dashboard/`** → instance Apache masih memuat config lama (tanpa
  `Include httpd-vhosts.conf`). Restart lewat launchd (sama dengan `setup-vhosts.sh`):
  `sudo launchctl kickstart -k system/com.xampp.apache`.
  Kalau daemon belum terpasang: `sudo ./setup-autostart.sh` lalu ulangi kickstart.
  Hindari kill proses manual; jangan pakai `pkill -f` dengan pola path config: pola itu
  juga cocok dengan shell yang menjalankan perintah sehingga shell-nya ikut terbunuh.
- **500 `SQLSTATE[HY000] [1045] Access denied for user 'root'`** → `.env` mengirim password
  padahal MariaDB XAMPP `root` tanpa password. Isi `DB_PASSWORD=` (kosong).
- **500 `tempnam(): ...`** → Apache bukan user pemilik folder proyek (lihat di atas).
- **phpMyAdmin** tidak perlu user/password config khusus; `phpmyadmin.test` memakai folder
  `/Volumes/DATA/PROJECTS/Web/phpmyadmin`.

### Verifikasi terakhir (5 Des 2026, port 80)
```
jagotka.test      -> 200  JagoTKA — Latihan & Simulasi TKA
supersmk.test     -> 200  SMK Negeri 5 Berau
sia.test          -> 302 /admin -> /login -> 200 "Masuk | SIA"
phpmyadmin.test   -> 200  phpMyAdmin
localhost         -> 302  (htdocs/dashboard XAMPP, normal)
PHP (phpinfo)     -> PHP Version 8.5.13
Listener :80      -> httpd XAMPP, user smilecodes (hanya XAMPP)
org.apache.httpd  -> tidak ada state (unloaded + disabled)
MariaDB           -> 10.4.28-MariaDB port 3306
com.xampp.apache -> running (pid 18803), :80 dipegang httpd XAMPP
com.xampp.mariadb -> running (pid 18806), :3306 dipegang mysqld
```
`httpd -t` → `Syntax OK`.

Uji boot (5 Des 2026 08:42, `test-boot-launchd.sh`): `bootout` kedua daemon
(port 80/3306 kosong) → `bootstrap` kembali → keduanya `running`, lalu
`jagotka.test 200`, `supersmk.test 200`, `sia.test 302 → /login 200`,
`phpmyadmin.test 200`, phpinfo 8.5.13, MariaDB 3306, listener `/usr/sbin/httpd`
(macOS) = 0. Jadi setelah reboot launchd menyalakan XAMPP tanpa campur tangan.

Catatan: `supersmk.test` balas `000` pada tes pertama tepat setelah restart (Blade
kompilasi + startup), lalu `200` pada tes berikutnya — bukan error config.

### Menambah situs baru
1. Tambah blok `<VirtualHost *:80>` di `httpd-vhosts.conf` (contoh ada di file itu).
2. Tambah `127.0.0.1 namasitus.test` ke `/etc/hosts`.
3. Muat ulang Apache XAMPP: `/Applications/XAMPP/xamppfiles/bin/httpd -k graceful`
   (dengan hak admin).
4. Tes: `curl -H "Host: namasitus.test" http://127.0.0.1/`.
