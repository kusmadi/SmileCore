#!/bin/bash
# ---------------------------------------------------------------------------
# rollback.sh — kembalikan XAMPP ke PHP 8.2 (module lama).
#
# Pakai:  sudo ./rollback.sh
#   (tanpa argumen: pakai backup terbaru di folder ini)
#   sudo ./rollback.sh backup-20261204-093000   (pilih backup tertentu)
# ---------------------------------------------------------------------------
set -euo pipefail

X="/Applications/XAMPP/xamppfiles"
DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=paths.sh
. "$DIR/paths.sh"
CONF="$X/etc/extra/httpd-xampp.conf"

if [ "$(id -u)" != "0" ]; then
  echo "Jalankan dengan sudo:  sudo ./rollback.sh"
  exit 1
fi

if [ "${1:-}" != "" ]; then
  BACKUP="$1"
else
  # backup hasil apply.sh ada di XAMPP85_STATE; paket dist/ juga bisa dipakai
  BACKUP="$(ls -d "$XAMPP85_STATE"/backup-* 2>/dev/null | sort | tail -1)"
  [ -n "$BACKUP" ] || BACKUP="$(ls -d "$XAMPP85_DIST"/backup-* 2>/dev/null | sort | tail -1)"
fi

[ -n "${BACKUP:-}" ] && [ -f "$BACKUP/libphp-8.2.so" ] || {
  echo "ERROR: backup PHP 8.2 tidak ditemukan di $XAMPP85_STATE/backup-*"
  exit 1
}

echo "== restore dari: $BACKUP =="
cp "$BACKUP/libphp-8.2.so" "$X/modules/libphp.so"
cp "$BACKUP/httpd-xampp.conf" "$CONF"

"$X/xampp" restart Apache >/dev/null 2>&1 || true
sleep 3

curl -s http://localhost/dashboard/phpinfo.php | grep -m1 -o "PHP Version [0-9.]*" || echo "phpinfo: TIDAK terbaca"
echo "Rollback selesai."
