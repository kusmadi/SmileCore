#!/usr/bin/env bash
# Periksa repo hasil `tools/split-packages.sh` sebelum di-push ke GitHub.
#
#   bash tools/check-split-packages.sh [--split=build/split] [--version=1.0.0-rc3]
#
# Skrip hanya membaca repo lokal. Tidak menambah remote dan tidak melakukan push.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

export GIT_PAGER=cat

PACKAGES=(framework cli smile auth ui-generator landing-studio theme-aurora)
SPLIT="$ROOT/build/split"
VERSION="1.0.0-rc3"

for arg in "$@"; do
    case "$arg" in
        --split=*) SPLIT="${arg#--split=}" ;;
        --version=*) VERSION="${arg#--version=}" ;;
        -h|--help) echo "Pemakaian: bash tools/check-split-packages.sh [--split=DIR] [--version=X.Y.Z]"; exit 0 ;;
        *) echo "Opsi tidak dikenal: $arg" >&2; exit 2 ;;
    esac
done

PHP_BIN="${PHP_BIN:-$ROOT/tools/php84}"

if [ ! -x "$PHP_BIN" ]; then
    PHP_BIN="$(command -v php || true)"
fi

if [ -z "$PHP_BIN" ]; then
    echo "PHP tidak ditemukan." >&2
    exit 1
fi

failed=0
checked=0

check_manifest() {
    local pkg="$1"
    local expected_name="$2"
    local expected_type="$3"
    local manifest

    manifest="$(git --git-dir="$repo" show main:composer.json 2>/dev/null || true)"

    if [ -z "$manifest" ]; then
        echo "FAIL  $pkg: composer.json tidak ada di branch main"
        return 1
    fi

    if ! printf '%s' "$manifest" | EXPECTED_NAME="$expected_name" EXPECTED_VERSION="$VERSION" EXPECTED_TYPE="$expected_type" "$PHP_BIN" -r '
        $d = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
        $expectedName = getenv("EXPECTED_NAME");
        $expectedVersion = getenv("EXPECTED_VERSION");
        $expectedType = getenv("EXPECTED_TYPE");
        $errors = [];
        if (($d["name"] ?? "") !== $expectedName) {
            $errors[] = "name " . ($d["name"] ?? "(kosong)");
        }
        if (($d["version"] ?? "") !== $expectedVersion) {
            $errors[] = "version " . ($d["version"] ?? "(kosong)");
        }
        if (($d["license"] ?? "") !== "MIT") {
            $errors[] = "license " . ($d["license"] ?? "(kosong)");
        }
        if (($d["description"] ?? "") === "") {
            $errors[] = "description kosong";
        }
        if (($d["type"] ?? "") !== $expectedType) {
            $errors[] = "type " . ($d["type"] ?? "(kosong)");
        }
        if ($expectedType === "project") {
            if (isset($d["repositories"])) {
                $errors[] = "templat tidak boleh punya blok repositories";
            }
            if (!isset($d["scripts"]["post-create-project-cmd"])) {
                $errors[] = "post-create-project-cmd tidak ada";
            }
        } else {
            if (!isset($d["autoload"]["psr-4"]) || (array) $d["autoload"]["psr-4"] === []) {
                $errors[] = "autoload psr-4 tidak ada";
            }
        }
        foreach (($d["require"] ?? []) as $name => $constraint) {
            if (str_starts_with($name, "smilecore/") && $constraint !== $expectedVersion) {
                $errors[] = "require $name=$constraint (harus $expectedVersion)";
            }
        }
        if ($errors !== []) {
            fwrite(STDERR, implode("; ", $errors) . "\n");
            exit(1);
        }
    '; then
        echo "FAIL  $pkg: composer.json tidak sesuai"
        return 1
    fi

    return 0
}

for pkg in "${PACKAGES[@]}" app; do
    repo="$SPLIT/$pkg.git"
    checked=$((checked + 1))
    problems=()

    if [ ! -d "$repo" ]; then
        echo "FAIL  $pkg: repo tidak ditemukan: $repo"
        failed=$((failed + 1))
        continue
    fi

    if ! git --git-dir="$repo" rev-parse --verify -q refs/heads/main >/dev/null; then
        problems+=("branch main tidak ada")
    fi

    if ! git --git-dir="$repo" rev-parse --verify -q "refs/tags/$VERSION" >/dev/null; then
        problems+=("tag $VERSION tidak ada")
    else
        if [ "$(git --git-dir="$repo" rev-parse "refs/tags/$VERSION^{commit}")" != "$(git --git-dir="$repo" rev-parse refs/heads/main)" ]; then
            problems+=("tag $VERSION tidak menunjuk main")
        fi

        if [ "$(git --git-dir="$repo" cat-file -t "refs/tags/$VERSION")" != "tag" ]; then
            problems+=("tag $VERSION bukan tag anotasi")
        fi
    fi

    if [ -n "$(git --git-dir="$repo" remote 2>/dev/null || true)" ]; then
        problems+=("repo sudah punya remote; skrip ini hanya untuk repo lokal sebelum push")
    fi

    if [ "$(git --git-dir="$repo" cat-file -t main:README.md 2>/dev/null || true)" != "blob" ]; then
        problems+=("README.md tidak ada")
    fi

    if ! check_manifest "$pkg" "smilecore/$pkg" "$([ "$pkg" = "app" ] && echo project || echo library)"; then
        problems+=("manifest tidak valid")
    fi

    if [ "$pkg" = "app" ]; then
        env_example="$(git --git-dir="$repo" show main:.env.example 2>/dev/null || true)"
        if [ -z "$env_example" ]; then
            problems+=(".env.example tidak ada")
        elif printf '%s' "$env_example" | grep -q '{{'; then
            problems+=(".env.example masih berisi placeholder")
        fi

        if printf '%s' "$(git --git-dir="$repo" show main:composer.json)" | grep -q '{{'; then
            problems+=("composer.json masih berisi placeholder")
        fi
    fi

    if [ "${#problems[@]}" -eq 0 ]; then
        echo "OK    $pkg (main + tag $VERSION)"
    else
        echo "FAIL  $pkg: $(IFS=';'; echo "${problems[*]}")"
        failed=$((failed + 1))
    fi
done

if [ "$failed" -gt 0 ]; then
    echo ""
    echo "$failed dari $checked repo gagal preflight. Jalankan ulang tools/split-packages.sh --force bila perlu."
    exit 1
fi

echo ""
echo "Preflight lulus: $checked repo siap di-push ke GitHub. Paket belum diterbitkan."
