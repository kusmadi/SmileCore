#!/usr/bin/env bash
# Siapkan repositori Git lokal untuk publikasi Packagist.
#
#   bash tools/split-packages.sh [--output=build/split] [--version=1.0.0-rc2] [--force]
#
# Skrip menjalankan `git subtree split` untuk tujuh paket `smilecore/*`, membangun
# templat `smilecore/app` lewat `tools/build-app-template.php`, lalu membuat repo bare
# di direktori output dengan branch `main` dan tag versi. Skrip TIDAK menambah remote,
# TIDAK melakukan push ke jaringan, dan TIDAK mempublikasikan apa pun ke Packagist.
#
# Riwayat paket diambil dari commit HEAD saja. File yang terlacak di folder paket ikut
# (termasuk `packages/theme-aurora/demo/`); `vendor/`, `node_modules/`, dan cache tidak
# ikut karena tidak dilacak Git.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

PACKAGES=(framework cli smile auth ui-generator landing-studio theme-aurora)
VERSION=""
OUTPUT="$ROOT/build/split"
FORCE=0

usage() {
    echo "Pemakaian: bash tools/split-packages.sh [--output=DIR] [--version=X.Y.Z] [--force]"
}

for arg in "$@"; do
    case "$arg" in
        --output=*) OUTPUT="${arg#--output=}" ;;
        --version=*) VERSION="${arg#--version=}" ;;
        --force) FORCE=1 ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Opsi tidak dikenal: $arg" >&2; usage >&2; exit 2 ;;
    esac
done

if [ -z "$VERSION" ]; then
    VERSION="$(git describe --tags --exact-match HEAD 2>/dev/null || true)"
fi

if [ -z "$VERSION" ]; then
    echo "Versi tidak diketahui. Beri --version=1.0.0-rc2 atau jalankan dari commit bertag." >&2
    exit 1
fi

if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    echo "Jalankan skrip di dalam repositori Git SmileCore." >&2
    exit 1
fi

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo "Ada perubahan terlacak yang belum di-commit. Commit atau stash dulu agar split memakai HEAD yang benar." >&2
    exit 1
fi

subtree_help="$(git subtree 2>&1 || true)"

if ! grep -q 'git subtree split' <<<"$subtree_help"; then
    echo "Git dengan perintah 'git subtree' diperlukan." >&2
    exit 1
fi

GIT_NAME="$(git config user.name || true)"
GIT_EMAIL="$(git config user.email || true)"

if [ -z "$GIT_NAME" ] || [ -z "$GIT_EMAIL" ]; then
    echo "Atur git config user.name dan user.email dulu." >&2
    exit 1
fi

for pkg in "${PACKAGES[@]}"; do
    manifest="packages/$pkg/composer.json"

    if [ ! -f "$manifest" ]; then
        echo "Manifest tidak ditemukan: $manifest" >&2
        exit 1
    fi

    if ! grep -Eq '"name"[[:space:]]*:[[:space:]]*"smilecore/'"$pkg"'"' "$manifest"; then
        echo "Nama paket di $manifest bukan smilecore/$pkg." >&2
        exit 1
    fi

    if ! grep -Eq '"version"[[:space:]]*:[[:space:]]*"'"$VERSION"'"' "$manifest"; then
        echo "Versi di $manifest tidak sama dengan $VERSION." >&2
        exit 1
    fi
done

case "$OUTPUT" in
    ""|"/"|"$ROOT") echo "Direktori output tidak aman: $OUTPUT" >&2; exit 1 ;;
esac

if [ -e "$OUTPUT" ]; then
    if [ "$FORCE" -eq 1 ]; then
        rm -rf "$OUTPUT"
    elif [ -n "$(ls -A "$OUTPUT" 2>/dev/null || true)" ]; then
        echo "Direktori output sudah berisi: $OUTPUT. Pakai --force untuk menimpanya." >&2
        exit 1
    fi
fi

mkdir -p "$OUTPUT"

for pkg in "${PACKAGES[@]}"; do
    commit="$(git subtree split --prefix="packages/$pkg" | tail -n 1)"

    if [ -z "$commit" ]; then
        echo "git subtree split gagal untuk packages/$pkg." >&2
        exit 1
    fi

    repo="$OUTPUT/$pkg.git"
    git init --bare -q "$repo"
    # Push hanya ke repo bare lokal di direktori output, bukan remote.
    git push -q "$repo" "$commit:refs/heads/main"
    git --git-dir="$repo" symbolic-ref HEAD refs/heads/main
    git --git-dir="$repo" -c user.name="$GIT_NAME" -c user.email="$GIT_EMAIL" \
        tag -a "$VERSION" -m "SmileCore $pkg $VERSION" main
    echo "OK  $pkg -> $repo (commit ${commit:0:7})"
done

PHP_BIN="${PHP_BIN:-$ROOT/tools/php84}"
work="$OUTPUT/.app-work"
"$PHP_BIN" "$ROOT/tools/build-app-template.php" --output="$work" --version="$VERSION"
git -C "$work" init -q -b main
git -C "$work" add -A
git -C "$work" -c user.name="$GIT_NAME" -c user.email="$GIT_EMAIL" \
    commit -q -m "SmileCore app $VERSION"
git -C "$work" -c user.name="$GIT_NAME" -c user.email="$GIT_EMAIL" \
    tag -a "$VERSION" -m "SmileCore app $VERSION"
git clone --bare -q "$work" "$OUTPUT/app.git"
# Clone bare menambahkan remote origin ke direktori kerja sementara; hapus agar siap di-push manual.
git --git-dir="$OUTPUT/app.git" remote remove origin
rm -rf "$work"
echo "OK  app      -> $OUTPUT/app.git"

cat <<EOF

Selesai. Semua repo ada di $OUTPUT dan belum punya remote.

Langkah manual berikutnya (belum dijalankan):
  1. Buat 8 repositori kosong di GitHub, mis. satu per paket dan satu untuk app.
  2. Dari tiap repo bare, tambah remote lalu push branch dan tag:
       git --git-dir="$OUTPUT/framework.git" remote add origin <URL-repo-framework>
       git --git-dir="$OUTPUT/framework.git" push --mirror origin
     Ulangi untuk: ${PACKAGES[*]} dan app.
  3. Submit tiap repositori ke Packagist. Publikasikan paket smilecore/* dulu,
     templat smilecore/app terakhir.
  4. Setelah Packagist membaca tag $VERSION, uji di mesin bersih:
       composer create-project smilecore/app demo-app $VERSION
EOF
