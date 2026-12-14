#!/bin/bash
# ---------------------------------------------------------------------------
# autostart-mariadb.sh — dipanggil LaunchDaemon com.xampp.mariadb (root) saat boot.
# mysqld_safe membaca etc/my.cnf (user=mysql, port=3306, socket var/mysql) lalu
# menurunkan mysqld ke user _mysql — sama seperti tombol Start MySQL di XAMPP.
# ---------------------------------------------------------------------------
X=/Applications/XAMPP/xamppfiles
LOG="$X/logs/launchd-mariadb.log"

if lsof -nP -iTCP:3306 -sTCP:LISTEN >/dev/null 2>&1; then
  echo "$(date '+%F %T') port 3306 sudah aktif, lewati start" >> "$LOG"
  exit 0
fi

echo "$(date '+%F %T') start mysqld_safe" >> "$LOG"
# log-error harus di dalam var/mysql (milik _mysql) — logs/ milik root:daemon,
# sehingga helper yang turun ke _mysql kena "Permission denied" (Errcode 13).
exec "$X/bin/mysqld_safe" \
  --datadir="$X/var/mysql" \
  --socket="$X/var/mysql/mysql.sock" \
  --port=3306 \
  --log-error="$X/var/mysql/launchd-mariadb.err.log" \
  </dev/null >> "$LOG" 2>&1
