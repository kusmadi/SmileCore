#!/bin/bash
# ---------------------------------------------------------------------------
# test-boot-launchd.sh — simulasikan boot: bootout kedua daemon (semua proses
# mati, seperti sesudah reboot), tunggu port 80/3306 bebas, lalu bootstrap
# kembali. RunAtLoad harus menyalakan Apache (port 80) + MariaDB (3306).
# Jangan tunggu situs di sini (MySQL bisa butuh ~1-2 menit) — verifikasi di
# shell biasa setelah skrip ini selesai.
# ---------------------------------------------------------------------------
set -u
LA=/Library/LaunchDaemons
LOG=/tmp/xampp-boot-test.log
exec >> "$LOG" 2>&1 < /dev/null
echo "===== $(date '+%F %T') test-boot-launchd ====="

if [ "$(id -u)" != "0" ]; then
  echo "Jalankan dengan hak admin (request_elevation)."
  exit 1
fi

for L in com.xampp.apache com.xampp.mariadb; do
  launchctl bootout "system/$L" 2>/dev/null && echo "bootout $L"
done

for i in $(seq 1 30); do
  a=$(lsof -nP -iTCP:80 -sTCP:LISTEN 2>/dev/null | wc -l | tr -d ' ')
  m=$(lsof -nP -iTCP:3306 -sTCP:LISTEN 2>/dev/null | wc -l | tr -d ' ')
  [ "$a" = "0" ] && [ "$m" = "0" ] && break
  sleep 1
done
echo "port bebas: 80=$(lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1 && echo tidak || echo ya) 3306=$(lsof -nP -iTCP:3306 -sTCP:LISTEN >/dev/null 2>&1 && echo tidak || echo ya)"

for L in com.xampp.apache com.xampp.mariadb; do
  launchctl bootstrap system "$LA/$L.plist" && echo "bootstrap $L"
done
sleep 3
for L in com.xampp.apache com.xampp.mariadb; do
  echo "--- $L"
  launchctl print "system/$L" 2>&1 | grep -E "state =|pid =|runs =" | sed 's/^/   /'
done
