#!/bin/bash
# ---------------------------------------------------------------------------
# autostart-apache.sh — dipanggil LaunchDaemon com.xampp.apache (root) saat boot.
# Apache XAMPP bind port 80 (privileged), jadi master harus root; worker tetap
# User smilecodes (lihat httpd.conf) agar storage/ proyek Laravel bisa ditulis.
# Kalau :80 sudah didengar proses lain (XAMPP manual), wrapper tidak dobel start.
# ---------------------------------------------------------------------------
X=/Applications/XAMPP/xamppfiles
LOG="$X/logs/launchd-apache.log"

if lsof -nP -iTCP:80 -sTCP:LISTEN >/dev/null 2>&1; then
  echo "$(date '+%F %T') port 80 sudah aktif, lewati start" >> "$LOG"
  exit 0
fi

echo "$(date '+%F %T') start httpd -f $X/etc/httpd.conf" >> "$LOG"
rm -f "$X/logs/httpd.pid"
# redirect agar httpd tidak mewarisi pipe pemanggil (launchctl/terminal) dan
# command pemanggil tetap bisa EOF/keluar.
exec "$X/bin/httpd" -f "$X/etc/httpd.conf" -DFOREGROUND </dev/null >> "$LOG" 2>&1
