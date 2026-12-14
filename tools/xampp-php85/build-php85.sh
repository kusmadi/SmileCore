#!/bin/bash
# ---------------------------------------------------------------------------
# build-php85.sh — build PHP 8.5 dari source memakai library bawaan XAMPP
#                     (tanpa brew, tanpa PHP di luar XAMPP)
#
# Pakai:  ./build-php85.sh
#
# Hasil:  /tmp/php-build/php-<versi>/  (source + objek + Makefile)
#         lalu jalankan ./package.sh untuk membuat folder dist/
#
# Catatan penting (semua ini WAJIB, sudah ditangani script):
#   * .pc di XAMPP berisi placeholder @@XAMPP_COMMON_ROOTDIR@@ -> disalin ke
#     /tmp/php-pkgconfig dan placeholder-nya diganti path asli.
#   * --with-iconv harus menunjuk SDK (XAMPP tidak punya iconv).
#   * PHP 8.5 butuh libcurl >= 7.61; XAMPP cuma 7.53 -> link ke stub
#     /usr/lib/libcurl.4.dylib milik macOS (8.7).
#   * u_sprintf ada di libicuio XAMPP, bukan libicuuc -> -licuio ditambahkan.
#   * header curl lama XAMPP menutupi header baru -> folder header sistem
#     diletakkan paling depan di INCLUDES Makefile.
#   * build untuk Apache wajib memakai -bundle_loader httpd XAMPP (apxs).
# ---------------------------------------------------------------------------
set -euo pipefail

VER="${PHP_VER:-8.5.13}"
X="/Applications/XAMPP/xamppfiles"
SDK="$(xcrun --show-sdk-path)"
BUILD="/tmp/php-build"
SRC="$BUILD/php-$VER"

mkdir -p "$BUILD" /tmp/php-pkgconfig

echo "== 1/6 unduh source PHP $VER =="
if [ ! -d "$SRC" ]; then
  curl -fL -o "$BUILD/php-$VER.tar.gz" "https://www.php.net/distributions/php-$VER.tar.gz"
  tar -xzf "$BUILD/php-$VER.tar.gz" -C "$BUILD"
fi

echo "== 2/6 perbaiki .pc XAMPP (placeholder) =="
cp "$X"/lib/pkgconfig/*.pc /tmp/php-pkgconfig/
sed -i '' "s|@@XAMPP_COMMON_ROOTDIR@@|$X|g" /tmp/php-pkgconfig/*.pc

echo "== 3/6 configure =="
cd "$SRC"
export PATH="/usr/bin:/bin:/usr/sbin:/sbin:$X/bin"
export PKG_CONFIG_PATH=/tmp/php-pkgconfig
export PKG_CONFIG_LIBDIR=/tmp/php-pkgconfig
export LIBXML_CFLAGS="-I$SDK/usr/include/libxml2"
export LIBXML_LIBS="-L$SDK/usr/lib -lxml2"
export CURL_CFLAGS="-I$SDK/usr/include"
export CURL_LIBS="$SDK/usr/lib/libcurl.4.dylib"
export OPENSSL_CFLAGS="-I$X/include"
export OPENSSL_LIBS="-L$X/lib -lssl -lcrypto"
export SQLITE_CFLAGS="-I$X/include"
export SQLITE_LIBS="-L$X/lib -lsqlite3"
export ICU_CFLAGS="-I$X/include"
export ICU_LIBS="-L$X/lib -licuio -licui18n -licuuc -licudata"
export ZIP_CFLAGS="-I$X/include"
export ZIP_LIBS="-L$X/lib -lzip"
export ONIG_CFLAGS="-I$X/include"
export ONIG_LIBS="-L$X/lib -lonig"

./configure --prefix=$X/php85 --with-apxs2=$X/bin/apxs \
  --with-config-file-path=$X/php85/etc \
  --with-curl --with-openssl=$X --with-iconv=$SDK/usr \
  --with-libxml-dir=$SDK/usr --with-zlib \
  --enable-mbstring --with-onig=$X --with-zip=$X \
  --enable-intl --with-icu-dir=$X \
  --with-mysqli=mysqlnd --with-pdo-mysql=mysqlnd \
  --enable-sockets --enable-soap --enable-xml --enable-dom \
  --enable-simplexml --enable-xmlreader --enable-xmlwriter \
  --enable-fileinfo --enable-phar --enable-ctype --enable-tokenizer \
  --enable-filter --enable-session --enable-json --enable-hash \
  --enable-opcache --disable-cgi \
  --enable-bcmath --enable-calendar --enable-exif --enable-ftp \
  --with-bz2=$X --with-ldap=$X \
  --enable-pcntl --enable-shmop --enable-sysvsem --enable-sysvshm --enable-sysvmsg \
  --enable-gd --with-jpeg --with-freetype --with-webp \
  > "$BUILD/configure.log" 2>&1 || { tail -20 "$BUILD/configure.log"; exit 1; }

echo "== 4/6 header curl baru menimpa yang lama =="
rm -rf /tmp/php-curl-include && mkdir -p /tmp/php-curl-include
cp -R "$SDK/usr/include/curl" /tmp/php-curl-include/
perl -pi -e 's|^INCLUDES = |INCLUDES = -I/tmp/php-curl-include |' Makefile

echo "== 5/6 make -j$(sysctl -n hw.ncpu) (bisa 1-2 jam di mesin lama) =="
make -j"$(sysctl -n hw.ncpu)" > "$BUILD/make.log" 2>&1 || { tail -20 "$BUILD/make.log"; exit 1; }

echo "== 6/6 selesai =="
"$SRC/sapi/cli/php" -v | head -1
echo "Lanjut:  $PWD/../../package.sh   (dari folder tools/xampp-php85)"
