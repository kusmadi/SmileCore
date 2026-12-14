#!/bin/bash
# ---------------------------------------------------------------------------
# setup-vhosts.sh — XAMPP permanen di port 80 + VirtualHost per situs.
# Jalankan dengan hak admin:  ./setup-vhosts.sh  (lewat request_elevation)
#
# Yang dilakukan:
#   1. backup config (httpd.conf, httpd-vhosts.conf, /etc/hosts)
#   2. tulis httpd-vhosts.conf (DocumentRoot per situs, bukan htdocs)
#   3. aktifkan Include etc/extra/httpd-vhosts.conf di httpd.conf
#   4. Listen 80 (dari 8080) + User smilecodes (bisa menulis storage Laravel)
#   5. hentikan + disable Apache bawaan macOS (org.apache.httpd) agar port 80 bebas
#   6. tambah entri /etc/hosts untuk domain .test
#   7. restart Apache XAMPP lewat launchd (com.xampp.apache) + verifikasi semua
#      situs lewat port 80
# ---------------------------------------------------------------------------
set -u
X=/Applications/XAMPP/xamppfiles
HERE="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=paths.sh
. "$HERE/paths.sh"
BK="$XAMPP85_CONFIG_BACKUPS/$(date +%Y%m%d-%H%M%S)"

if [ "$(id -u)" != "0" ]; then
  echo "Jalankan dengan hak admin (request_elevation)."
  exit 1
fi

echo "== 1. backup config =="
mkdir -p "$BK"
cp "$X/etc/extra/httpd-vhosts.conf" "$BK/" 2>/dev/null || true
cp "$X/etc/httpd.conf"            "$BK/" 2>/dev/null || true
cp /etc/hosts                     "$BK/hosts" 2>/dev/null || true
echo "backup: $BK"

echo "== 2. tulis httpd-vhosts.conf =="
cp "$HERE/httpd-vhosts.conf" "$X/etc/extra/httpd-vhosts.conf"

echo "== 3. aktifkan Include di httpd.conf =="
if grep -qE "^Include etc/extra/httpd-vhosts.conf" "$X/etc/httpd.conf"; then
  echo "(sudah aktif)"
else
  sed -i '' -E 's|^#Include etc/extra/httpd-vhosts.conf|Include etc/extra/httpd-vhosts.conf|' "$X/etc/httpd.conf"
fi

echo "== 4. port 80 + user pemilik proyek =="
if grep -qE "^Listen 80$" "$X/etc/httpd.conf"; then
  echo "(sudah Listen 80)"
else
  sed -i '' -E 's|^Listen 8080$|Listen 80|' "$X/etc/httpd.conf"
fi
sed -i '' -E 's|^User daemon$|User smilecodes|; s|^Group daemon$|Group staff|' "$X/etc/httpd.conf"
grep -nE "^Listen|^User|^Group|httpd-vhosts.conf" "$X/etc/httpd.conf"

echo "== 5. bebas untuk port 80: hentikan + disable Apache macOS =="
launchctl bootout system/org.apache.httpd 2>/dev/null && echo "Apache macOS dihentikan" || echo "(Apache macOS tidak berjalan)"
launchctl disable system/org.apache.httpd 2>/dev/null && echo "Apache macOS di-disable (tidak start saat boot)" || echo "(disable: cek manual)"
for p in $(ps -axo pid=,comm= | awk '$2 == "/usr/sbin/httpd" {print $1}'); do kill -TERM "$p" 2>/dev/null; done
sleep 2

echo "== 6. entri /etc/hosts =="
for name in jagotka.test supersmk.test sia.test phpmyadmin.test adminer.test; do
  if ! grep -qE "[[:space:]]${name}([[:space:]]|$)" /etc/hosts; then
    echo "127.0.0.1 $name" >> /etc/hosts
    echo "  + $name"
  else
    echo "  = $name"
  fi
done

echo "== 7. validasi + restart Apache XAMPP lewat launchd =="
"$X/bin/httpd" -t 2>&1 | tail -2
# Restart satu jalur dengan autostart: launchd yang memegang port 80.
if launchctl print system/com.xampp.apache >/dev/null 2>&1; then
  launchctl kickstart -k system/com.xampp.apache && echo "  kickstart com.xampp.apache"
elif [ -f /Library/LaunchDaemons/com.xampp.apache.plist ]; then
  launchctl bootstrap system /Library/LaunchDaemons/com.xampp.apache.plist && echo "  bootstrap com.xampp.apache"
else
  echo "  (LaunchDaemon com.xampp.apache belum dipasang → start manual; pasang dengan setup-autostart.sh)"
  for p in $(ps -axo pid=,comm= | awk '$2 == "/Applications/XAMPP/xamppfiles/bin/httpd" {print $1}'); do kill -TERM "$p" 2>/dev/null; done
  rm -f "$X/logs/httpd.pid"
  "$X/bin/httpd" -f "$X/etc/httpd.conf" -k start 2>&1 | tail -2
fi
# tunggu port 80 siap sebelum verifikasi
for i in $(seq 1 10); do
  lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 && break
  sleep 1
done

echo "== 8. verifikasi port 80 =="
for host in jagotka.test supersmk.test sia.test phpmyadmin.test; do
  code=000
  for i in 1 2 3; do
    code=$(curl -s -o /tmp/v-$host.html -m 20 -w "%{http_code}" -H "Host: $host" http://127.0.0.1/)
    case "$code" in 200|302) break;; esac
    sleep 3
  done
  title=$(grep -m1 -o "<title>[^<]*" "/tmp/v-$host.html" 2>/dev/null | sed 's/<title>//')
  echo "  $host -> HTTP $code | ${title:-<tanpa title>}"
done
echo "  localhost (htdocs) -> HTTP $(curl -s -o /dev/null -m 10 -w "%{http_code}" http://127.0.0.1/)"
echo "  PHP: $(curl -s -m 10 http://127.0.0.1/dashboard/phpinfo.php | grep -m1 -o "PHP Version [0-9.]*")"
echo "  MACOS_APACHE_LISTEN_80: $(lsof -nP -iTCP:80 -sTCP:LISTEN 2>/dev/null | grep -c "/usr/sbin/httpd")"
echo "  MariaDB port: $("$X/bin/mysql" -uroot -N -e 'select @@port' 2>/dev/null)"
