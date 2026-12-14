#!/bin/bash
# Assemble "dist/" from a finished PHP 8.5 build (run after `make` finishes).
# dist/ ditulis ke luar repo — lihat paths.sh.
set -euo pipefail

SRC="${1:-/tmp/php-build/php-8.5.13}"
HERE="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=paths.sh
. "$HERE/paths.sh"
DIST="$XAMPP85_DIST"
mkdir -p "$DIST"

[ -x "$SRC/sapi/cli/php" ] || { echo "ERROR: $SRC/sapi/cli/php not found (build not finished?)"; exit 1; }
[ -f "$SRC/libs/libphp.bundle" ] || { echo "ERROR: $SRC/libs/libphp.bundle not found"; exit 1; }

rm -rf "$DIST"
mkdir -p "$DIST/php85/bin" "$DIST/php85/etc"

cp "$SRC/sapi/cli/php"           "$DIST/php85/bin/php"
chmod 755                        "$DIST/php85/bin/php"

cp "$SRC/libs/libphp.bundle"      "$DIST/libphp85.so"
chmod 755                        "$DIST/libphp85.so"

# Base php.ini (XAMPP-style defaults, tuned for the built module set)
if [ -f "$HERE/php.ini" ]; then
  cp "$HERE/php.ini" "$DIST/php85/etc/php.ini"
elif [ -f "$SRC/php.ini-production" ]; then
  cp "$SRC/php.ini-production" "$DIST/php85/etc/php.ini"
fi

cp "$HERE/apply.sh" "$HERE/rollback.sh" "$HERE/verify.sh" "$HERE/paths.sh" "$HERE/README.md" "$DIST/" 2>/dev/null || true

echo "=== dist ready ==="
find "$DIST" -maxdepth 3 -type f -exec ls -lh {} \; | awk '{print $5, $9}'
echo
echo "Version: $("$DIST/php85/bin/php" -n -v | head -1)"
