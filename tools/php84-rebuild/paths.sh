#!/usr/bin/env bash
# shellcheck shell=bash
# Lokasi artefak build PHP 8.4 statis — di LUAR repo supaya tools/ hanya
# berisi skrip sumber (pola sama dengan tools/xampp-php85/paths.sh).
#
#   spc              ← binary static-php-cli yang diunduh build-php84.sh
#   backup/          ← salinan binary php84 lama saat install.sh dipakai
#
# Default: ~/Library/Application Support/SmileCore/php84-rebuild
# Override: PHP84_REBUILD_STATE=/path/lain ./build-php84.sh
#
# PENTING: working dir build tidak boleh mengandung spasi. "Application
# Support" membuat ./configure libiconv memotong --prefix di spasi
# (prefix='/Users/.../Application'), jadi build berjalan di
# ~/Library/Caches/SmileCore/php84-rebuild.

# php84 adalah direktori milik user (bukan root), jadi tidak butuh sudo.
PHP84_REBUILD_STATE="${PHP84_REBUILD_STATE:-$HOME/Library/Application Support/SmileCore/php84-rebuild}"
PHP84_REBUILD_WORK="${PHP84_REBUILD_WORK:-$HOME/Library/Caches/SmileCore/php84-rebuild}"
PHP84_REBUILD_SPC="$PHP84_REBUILD_STATE/spc"
PHP84_REBUILD_BACKUP="$PHP84_REBUILD_STATE/backup"
PHP84_REBUILD_LOG="$PHP84_REBUILD_STATE/build.log"
PHP84_REBUILD_OUT="$PHP84_REBUILD_WORK/buildroot/bin/php"

# Target pasang (binary XAMPP php84) dan php.ini-nya.
PHP84_TARGET="${PHP84_TARGET:-/Applications/XAMPP/xamppfiles/php84/bin/php}"
PHP84_INI="${PHP84_INI:-/Applications/XAMPP/xamppfiles/php84/etc/php.ini}"

# Versi yang direproduksi: patch sama dengan binary yang dipakai proyek
# (docs/testing.md §4) supaya perubahan hanya "tanpa HTTP/3".
PHP84_REBUILD_PHP_VERSION="8.4.23"
PHP84_REBUILD_SPC_VERSION="3.0.0"
PHP84_REBUILD_SPC_URL="https://dl.static-php.dev/v3/spc-bin/${PHP84_REBUILD_SPC_VERSION}/spc-macos-x86_64"

# Ekstensi = daftar `php -m` binary 8.4.23 + `intl` (wajib menurut README
# proyek; doctor melaporkan WARN bila tidak ada). `sodium` tetap tidak ada
# (tidak dipakai proyek).
PHP84_REBUILD_EXTENSIONS="bcmath,bz2,calendar,ctype,curl,dom,exif,fileinfo,filter,ftp,gd,gmp,iconv,xml,mbstring,mbregex,mysqlnd,openssl,pcntl,pdo,pdo_mysql,pdo_pgsql,pdo_sqlite,pgsql,phar,posix,redis,session,simplexml,soap,sockets,sqlite3,tokenizer,xmlwriter,xmlreader,zlib,zip,intl"

# nghttp2 = HTTP/2 (dipakai Composer). brotli/zstd = Accept-Encoding.
# nghttp3 + ngtcp2 SENGAJA tidak ada: keduanya hanya "suggests" curl, dan
# tanpanya curl tidak punya jalur QUIC (akar abort ngtcp2_settings.c).
PHP84_REBUILD_LIBS="nghttp2,brotli,zstd"
