#!/usr/bin/env bash
# Periksa apakah paket smilecore/* dan smilecore/app sudah terbaca Packagist
# dengan versi tertentu. Jalankan SETELAH publikasi. Skrip tidak menerbitkan apa pun.
#
#   bash tools/check-packagist.sh [--version=1.0.0-rc4]

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

PACKAGES=(framework auth smile landing-studio theme-aurora ui-generator cli app)
VERSION="1.0.0-rc4"

for arg in "$@"; do
    case "$arg" in
        --version=*) VERSION="${arg#--version=}" ;;
        -h|--help) echo "Pemakaian: bash tools/check-packagist.sh [--version=X.Y.Z]"; exit 0 ;;
        *) echo "Opsi tidak dikenal: $arg" >&2; exit 2 ;;
    esac
done

PHP_BIN="${PHP_BIN:-$ROOT/tools/php84}"

if [ ! -x "$PHP_BIN" ]; then
    PHP_BIN="$(command -v php || true)"
fi

if [ -z "$PHP_BIN" ] || ! command -v curl >/dev/null 2>&1; then
    echo "PHP dan curl diperlukan." >&2
    exit 1
fi

failed=0

for pkg in "${PACKAGES[@]}"; do
    name="smilecore/$pkg"
    url="https://repo.packagist.org/p2/$name.json"

    if ! body="$(curl -fsSL --max-time 20 "$url" 2>/dev/null)"; then
        echo "BELUM $name: tidak ada di Packagist atau API gagal"
        failed=$((failed + 1))
        continue
    fi

    if printf '%s' "$body" | PACKAGE="$name" EXPECTED_VERSION="$VERSION" "$PHP_BIN" -r '
        $d = json_decode(stream_get_contents(STDIN), true);
        $name = getenv("PACKAGE");
        $version = getenv("EXPECTED_VERSION");
        $versions = [];
        foreach (($d["packages"][$name] ?? []) as $release) {
            if (isset($release["version"]) && is_string($release["version"])) {
                $versions[] = $release["version"];
            }
        }
        if (in_array($version, $versions, true)) {
            exit(0);
        }
        fwrite(STDERR, "versi " . $version . " tidak ditemukan (ada: " . implode(", ", $versions) . ")\n");
        exit(1);
    '; then
        echo "OK    $name@$VERSION"
    else
        echo "FAIL  $name: $VERSION belum terbaca Packagist"
        failed=$((failed + 1))
    fi
done

echo ""

if [ "$failed" -gt 0 ]; then
    echo "$failed paket belum siap. Tunggu Packagist membaca tag/webhook, lalu ulangi pemeriksaan."
    exit 1
fi

cat <<EOF
Semua paket terbaca di Packagist untuk versi $VERSION.
Lanjutkan uji mesin bersih dengan COMPOSER_HOME baru:
  export COMPOSER_HOME=\$(mktemp -d)
  composer create-project smilecore/app demo-app $VERSION --stability=RC --no-interaction
  cd demo-app
  php smile version
  php smile doctor
  php smile route:list
EOF
