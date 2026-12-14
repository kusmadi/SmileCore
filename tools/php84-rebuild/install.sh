#!/usr/bin/env bash
# Pasang binary hasil build ke XAMPP php84, dengan backup + verifikasi.
#
# Aman diulang: setiap pasang menyimpan salinan binary lama di
# $PHP84_REBUILD_STATE/backup/php-<versi-lama>-<timestamp>.
# php84 dimiliki user (bukan root), jadi tidak perlu sudo.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=/dev/null
. "$here/paths.sh"

new="$PHP84_REBUILD_OUT"
[ -x "$new" ] || { echo "belum ada hasil build: $new (jalankan build-php84.sh)" >&2; exit 1; }

echo "== uji binary baru sebelum dipasang =="
"$here/verify.sh" "$new"

mkdir -p "$PHP84_REBUILD_BACKUP"
stamp="$(date +%Y%m%d-%H%M%S)"
old_version="$("$PHP84_TARGET" -r 'echo PHP_VERSION;' 2>/dev/null || echo unknown)"
backup="$PHP84_REBUILD_BACKUP/php-${old_version}-${stamp}"
cp -p "$PHP84_TARGET" "$backup"
echo "backup: $backup"

install -m 0755 "$new" "$PHP84_TARGET"
echo "terpasang: $PHP84_TARGET"

echo "== verifikasi binary terpasang =="
"$here/verify.sh" "$PHP84_TARGET"

cat <<EOF

Selesai. php.ini TIDAK diubah: $PHP84_INI
Rollback:
  cp -p "$backup" "$PHP84_TARGET"
EOF
