#!/usr/bin/env bash
# shellcheck shell=bash
# Lokasi artefak hasil mesin untuk kit XAMPP PHP 8.5 — sengaja DI LUAR repo
# supaya tools/ hanya berisi skrip sumber.
#
#   dist/            ← hasil build (package.sh menulis, apply.sh membaca)
#   backup-*/        ← backup PHP 8.2 + httpd-xampp.conf (apply.sh)
#   config-backups/  ← salinan httpd.conf / httpd-vhosts.conf / hosts (setup-vhosts.sh)
#
# Default: ~/Library/Application Support/SmileCore/xampp-php85
# Override: XAMPP85_STATE=/path/lain ./apply.sh
#
# Beberapa skrip memakai sudo, jadi HOME diambil dari SUDO_USER agar artefak
# tetap berada di home pemilik proyek, bukan /var/root.

_xampp85_sudo_home=""
if [ -n "${SUDO_USER:-}" ] && [ "${SUDO_USER}" != "root" ]; then
    _xampp85_sudo_home="$(dscl . -read "/Users/${SUDO_USER}" NFSHomeDirectory 2>/dev/null | awk '{print $2}')"
fi

XAMPP85_HOME="${_xampp85_sudo_home:-$HOME}"
XAMPP85_STATE="${XAMPP85_STATE:-$XAMPP85_HOME/Library/Application Support/SmileCore/xampp-php85}"
XAMPP85_DIST="$XAMPP85_STATE/dist"
XAMPP85_CONFIG_BACKUPS="$XAMPP85_STATE/config-backups"

unset _xampp85_sudo_home _xampp85_sudo_home_placeholder 2>/dev/null || true
