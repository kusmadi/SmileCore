#!/bin/bash
# ---------------------------------------------------------------------------
# restart-apache-launchd.sh — pastikan Apache dijalankan oleh com.xampp.apache.
# Hentikan paksa Apache XAMPP manual (root master 95583 dkk), tunggu port 80
# bebas, kickstart daemon, lalu verifikasi. Portable: aman dijalankan berulang.
# ---------------------------------------------------------------------------
set -u
X=/Applications/XAMPP/xamppfiles
LOG=/tmp/xampp-apache-launchd.log
exec >> "$LOG" 2>&1 < /dev/null
echo "===== $(date '+%F %T') restart-apache-launchd ====="

if [ "$(id -u)" != "0" ]; then
  echo "Jalankan dengan hak admin (request_elevation)."
  exit 1
fi

echo "-- hentikan Apache XAMPP manual --"
for p in $(ps -axo pid=,comm= | awk '$2 == "/Applications/XAMPP/xamppfiles/bin/httpd" {print $1}'); do
  kill -TERM "$p" 2>/dev/null && echo "   TERM $p"
done
for i in $(seq 1 15); do
  lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 || break
  sleep 1
done
if lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1; then
  echo "-- masih hidup, KILL --"
  for p in $(ps -axo pid=,comm= | awk '$2 == "/Applications/XAMPP/xamppfiles/bin/httpd" {print $1}'); do
    kill -KILL "$p" 2>/dev/null && echo "   KILL $p"
  done
  for i in $(seq 1 10); do
    lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 || break
    sleep 1
  done
fi
echo "   port 80 bebas: $(lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 && echo tidak || echo ya)"
rm -f "$X/logs/httpd.pid"

echo "-- kickstart com.xampp.apache --"
launchctl kickstart -k "system/com.xampp.apache" && echo "   kickstart ok"
for i in $(seq 1 15); do
  lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 && break
  sleep 1
done

echo "-- status --"
launchctl print "system/com.xampp.apache" 2>&1 | grep -E "state =|pid =|runs =|last exit code" | sed 's/^/   /'
echo "   listener :80 -> $(lsof -nP -iTCP:80 -sTCP:LISTEN 2>/dev/null | awk 'NR>1{print $1"("$3")"}' | sort -u | tr '\n' ' ')"

echo "-- verifikasi situs --"
for host in jagotka.test supersmk.test sia.test phpmyadmin.test; do
  code=000; title=""
  for i in 1 2 3; do
    code=$(curl -s -o "/tmp/ap-$host.html" -m 20 -w "%{http_code}" -H "Host: $host" http://127.0.0.1/)
    case "$code" in 200|302) break;; esac
    sleep 3
  done
  title=$(grep -m1 -o "<title>[^<]*" "/tmp/ap-$host.html" 2>/dev/null | sed 's/<title>//')
  echo "   $host -> HTTP $code | ${title:-<tanpa title>}"
done
echo "   localhost -> HTTP $(curl -s -o /dev/null -m 10 -w "%{http_code}" http://127.0.0.1/)"
echo "   PHP: $(curl -s -m 10 http://127.0.0.1/dashboard/phpinfo.php | grep -m1 -o "PHP Version [0-9.]*")"
