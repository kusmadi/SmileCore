#!/bin/bash
# ---------------------------------------------------------------------------
# setup-autostart.sh — XAMPP (Apache port 80 + MariaDB 3306) otomatis saat boot.
# Jalankan dengan hak admin:  setup-autostart.sh  (lewat request_elevation)
#
# Yang dilakukan:
#   1. pasang plist ke /Library/LaunchDaemons (root:wheel, 644)
#   2. hentikan Apache/MariaDB XAMPP yang sekarang manual (agar dipegang launchd)
#   3. launchctl bootout + bootstrap kedua daemon
#   4. tunggu port 80 & 3306, lalu verifikasi 4 situs + PHP + MariaDB
# ---------------------------------------------------------------------------
set -u
X=/Applications/XAMPP/xamppfiles
HERE="$(cd "$(dirname "$0")" && pwd)"
LA=/Library/LaunchDaemons
RUNLOG=/tmp/xampp-autostart.log

# Semua output ke file + stdin dari /dev/null: jangan mewarisi pipe pemanggil
# (kalau pipe ditahan proses anak, pemanggil elevation bisa timeout).
exec >> "$RUNLOG" 2>&1 < /dev/null
echo "===== $(date '+%F %T') setup-autostart ====="

if [ "$(id -u)" != "0" ]; then
  echo "Jalankan dengan hak admin (request_elevation)."
  exit 1
fi

echo "== 1. pasang plist =="
for L in com.xampp.apache com.xampp.mariadb; do
  install -m 644 -o root -g wheel "$HERE/$L.plist" "$LA/$L.plist"
  echo "  $LA/$L.plist"
done
chmod 755 "$HERE/autostart-apache.sh" "$HERE/autostart-mariadb.sh"

echo "== 2. lepas proses XAMPP manual =="
for p in $(ps -axo pid=,comm= | awk '$2 == "/Applications/XAMPP/xamppfiles/bin/httpd" {print $1}'); do
  kill -TERM "$p" 2>/dev/null
done
"$X/bin/mysqladmin" -uroot shutdown >/dev/null 2>&1 && echo "  MariaDB shutdown (mysqladmin)"
for p in $(ps -axo pid=,args= | grep "mysqld_safe --datadir=/Applications" | grep -v grep | awk '{print $1}'); do
  kill -TERM "$p" 2>/dev/null
done
for i in 1 2 3 4 5 6 7 8 9 10; do
  a=$(lsof -nP -iTCP:80   -sTCP:LISTEN 2>/dev/null | wc -l | tr -d ' ')
  m=$(lsof -nP -iTCP:3306 -sTCP:LISTEN 2>/dev/null | wc -l | tr -d ' ')
  [ "$a" = "0" ] && [ "$m" = "0" ] && break
  sleep 1
done
echo "  port bebas: 80=$(lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 && echo terpakai || echo ya) 3306=$(lsof -nP -iTCP:3306 -sTCP:LISTEN >/dev/null 2>&1 && echo terpakai || echo ya)"

echo "== 3. muat daemon =="
for L in com.xampp.apache com.xampp.mariadb; do
  launchctl bootout "system/$L" 2>/dev/null
  launchctl bootstrap system "$LA/$L.plist" && echo "  bootstrap $L"
done
sleep 3
# bila job sudah terdaftar tetapi belum jalan (port sempat terpakai), kickstart
for L in com.xampp.apache com.xampp.mariadb; do
  if ! launchctl print "system/$L" 2>/dev/null | grep -q "state = running"; then
    launchctl kickstart "system/$L" 2>/dev/null && echo "  kickstart $L"
  fi
done

echo "== 4. tunggu port =="
for i in 1 2 3 4 5 6 7 8 9 10; do
  a=$(lsof -nP -iTCP:80   -sTCP:LISTEN 2>/dev/null | wc -l | tr -d ' ')
  m=$(lsof -nP -iTCP:3306 -sTCP:LISTEN 2>/dev/null | wc -l | tr -d ' ')
  [ "$a" != "0" ] && [ "$m" != "0" ] && break
  sleep 1
done

echo "== 5. status launchd =="
for L in com.xampp.apache com.xampp.mariadb; do
  echo "  --- $L ---"
  launchctl print "system/$L" 2>&1 | grep -E "state|pid|program =|runs =|last exit" | sed 's/^/    /'
done

echo "== 6. verifikasi situs (dengan retry untuk kompilasi Blade) =="
for host in jagotka.test supersmk.test sia.test phpmyadmin.test; do
  code=000; title=""
  for i in 1 2 3; do
    code=$(curl -s -o "/tmp/auto-$host.html" -m 20 -w "%{http_code}" -H "Host: $host" http://127.0.0.1/)
    [ "$code" = "200" ] || [ "$code" = "302" ] && break
    sleep 3
  done
  title=$(grep -m1 -o "<title>[^<]*" "/tmp/auto-$host.html" 2>/dev/null | sed 's/<title>//')
  echo "  $host -> HTTP $code | ${title:-<tanpa title>}"
done
echo "  localhost (htdocs) -> HTTP $(curl -s -o /dev/null -m 10 -w "%{http_code}" http://127.0.0.1/)"
echo "  sia /login -> HTTP $(curl -s -o /dev/null -m 15 -w "%{http_code}" -H "Host: sia.test" http://127.0.0.1/login)"
echo "  PHP: $(curl -s -m 10 http://127.0.0.1/dashboard/phpinfo.php | grep -m1 -o "PHP Version [0-9.]*")"
echo "  MariaDB: $("$X/bin/mysql" -uroot -N -e 'select concat(@@version, " port ", @@port)' 2>/dev/null)"
echo "  Apache macOS :80 listen: $(lsof -nP -iTCP:80 -sTCP:LISTEN 2>/dev/null | awk 'NR>1{print $1}' | sort -u | tr '\n' ' ')"
