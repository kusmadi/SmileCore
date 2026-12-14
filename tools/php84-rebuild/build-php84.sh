#!/usr/bin/env bash
# Build PHP 8.4.23 statis untuk XAMPP php84 TANPA dukungan QUIC/HTTP-3.
#
# Kenapa tanpa HTTP-3: binary 8.4.23 yang dipakai sebelumnya dibangun dengan
# nghttp3+ngtcp2 dan abort (SIGABRT di ngtcp2_settings.c) begitu ada pemanggil
# yang memaksa CURL_HTTP_VERSION_3. Di static-php-cli, nghttp3/ngtcp2 hanya
# "suggests" milik curl, jadi build tanpa --with-suggests otomatis tidak
# menyertakannya. nghttp2 tetap diminta eksplisit agar HTTP/2 (dipakai
# Composer) tidak ikut hilang.
#
# Hasil: buildroot/bin/php. Tidak menyentuh XAMPP sampai install.sh dijalankan.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=/dev/null
. "$here/paths.sh"

mkdir -p "$PHP84_REBUILD_STATE" "$PHP84_REBUILD_WORK"

if [ ! -x "$PHP84_REBUILD_SPC" ]; then
    echo "== unduh static-php-cli $PHP84_REBUILD_SPC_VERSION =="
    curl -fSL -o "$PHP84_REBUILD_SPC" "$PHP84_REBUILD_SPC_URL"
    chmod +x "$PHP84_REBUILD_SPC"
fi

echo "== spc: $("$PHP84_REBUILD_SPC" --version) =="
echo "== PHP $PHP84_REBUILD_PHP_VERSION, libs: $PHP84_REBUILD_LIBS (tanpa nghttp3/ngtcp2) =="

cd "$PHP84_REBUILD_WORK"

# Log disimpan di direktori state (bukan stdout runner) supaya bisa dipantau
# kapan saja: $PHP84_REBUILD_LOG
set -o pipefail
# --dl-prefer-binary: pakai artefak library prebuilt bila tersedia; hanya
# sumber yang tidak punya artefak yang dikompilasi. Di mesin 4 core yang
# sedang sibuk, kompilasi semua dependency bisa berjam-jam.
exec "$PHP84_REBUILD_SPC" build:php "$PHP84_REBUILD_EXTENSIONS" \
    --build-cli \
    --dl-with-php="$PHP84_REBUILD_PHP_VERSION" \
    --dl-prefer-binary \
    --with-packages="$PHP84_REBUILD_LIBS" \
    --with-config-file-path=/usr/local/etc/php \
    --with-config-file-scan-dir=/usr/local/etc/php/conf.d \
    2>&1 | tee -a "$PHP84_REBUILD_LOG"
