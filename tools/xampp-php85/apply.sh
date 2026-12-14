#!/bin/bash
# ---------------------------------------------------------------------------
# apply.sh — pasang PHP 8.5 ke dalam XAMPP dan aktifkan sebagai module Apache.
#
# Pakai:  sudo ./apply.sh
#
# Yang dilakukan:
#   1. Backup module PHP lama + httpd-xampp.conf ke backup-<tanggal-jam>/
#   2. Copy php85/bin/php   -> /Applications/XAMPP/xamppfiles/php85/bin/php
#   3. Copy libphp85.so     -> /Applications/XAMPP/xamppfiles/modules/
#   4. php85/etc/php.ini    -> symlink ke etc/php.ini XAMPP (setelan sama,
#                              tidak dobel)
#   5. httpd-xampp.conf: LoadModule php_module modules/libphp.so
#      diganti jadi            modules/libphp85.so   (module PHP 8.2 tetap
#      disimpan sebagai libphp.so, jadi rollback gampang)
#   6. Restart Apache + cek phpinfo & phpMyAdmin
# ---------------------------------------------------------------------------
set -euo pipefail

X="/Applications/XAMPP/xamppfiles"
DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=paths.sh
. "$DIR/paths.sh"
BACKUP="$XAMPP85_STATE/backup-$(date +%Y%m%d-%H%M%S)"
CONF="$X/etc/extra/httpd-xampp.conf"

if [ "$(id -u)" != "0" ]; then
  echo "Jalankan dengan sudo:  sudo ./apply.sh"
  exit 1
fi

echo "== 1/6 cek file paket =="
for f in "$DIR/php85/bin/php" "$DIR/libphp85.so"; do
  [ -f "$f" ] || { echo "ERROR: tidak ada $f"; exit 1; }
done

echo "== 2/6 backup kondisi sekarang -> $BACKUP =="
mkdir -p "$BACKUP"
cp "$X/modules/libphp.so"       "$BACKUP/libphp-8.2.so"
cp "$CONF"                      "$BACKUP/httpd-xampp.conf"

echo "== 3/6 pasang PHP 8.5 =="
mkdir -p "$X/php85/bin" "$X/php85/etc"
install -m 755 "$DIR/php85/bin/php"  "$X/php85/bin/php"
install -m 755 "$DIR/libphp85.so"   "$X/modules/libphp85.so"

# php.ini: pakai setelan XAMPP yang sudah ada (satu file untuk kedua versi)
if [ -e "$X/php85/etc/php.ini" ] || [ -L "$X/php85/etc/php.ini" ]; then
  rm -f "$X/php85/etc/php.ini"
fi
ln -s "$X/etc/php.ini" "$X/php85/etc/php.ini"

echo "== 4/6 arahkan Apache ke module PHP 8.5 =="
if grep -q "libphp85\.so" "$CONF"; then
  echo "(sudah memakai libphp85.so)"
else
  sed -i '' -E 's|LoadModule php_module[[:space:]]+modules/libphp\.so|LoadModule php_module        modules/libphp85.so|' "$CONF"
fi
grep -n "LoadModule php_module" "$CONF"

echo "== 5/6 restart Apache =="
"$X/xampp" restart Apache >/dev/null 2>&1 || "$X/bin/apachectl" -k restart >/dev/null 2>&1 || true
sleep 3

echo "== 6/6 verifikasi =="
"$X/php85/bin/php" -v | head -1
echo "--- phpinfo via Apache ---"
curl -s http://localhost/dashboard/phpinfo.php | grep -m1 -o "PHP Version [0-9.]*" || echo "phpinfo: TIDAK terbaca"
echo "--- phpMyAdmin ---"
curl -s -o /dev/null -w "HTTP %{http_code}\n" http://localhost/phpmyadmin/ || true
echo "--- MariaDB ---"
"$X/bin/mysqladmin" -u root ping 2>/dev/null || echo "MariaDB: cek manual"

echo
echo "SELESAI. Kalau ada masalah: jalankan ./rollback.sh (sudo)."
echo "Backup kondisi lama: $BACKUP"
