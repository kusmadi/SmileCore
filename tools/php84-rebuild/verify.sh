#!/usr/bin/env bash
# Uji binary PHP 8.4 statis: versi, ekstensi, dan yang terpenting — memaksa
# CURL_HTTP_VERSION_3 tidak boleh abort (exit 134 di ngtcp2_settings.c).
#
# Pemakaian:
#   ./verify.sh                     # uji binary hasil build
#   ./verify.sh /path/ke/php        # uji binary lain (mis. yang terpasang)
#
# Exit 0 hanya kalau semua langkah selesai tanpa abort.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=/dev/null
. "$here/paths.sh"

bin="${1:-$PHP84_REBUILD_OUT}"
if [ ! -x "$bin" ]; then
    echo "binary tidak ditemukan: $bin" >&2
    exit 1
fi

echo "== $bin =="
"$bin" -v | head -1

echo "== ekstensi wajib =="
"$bin" -r '
$need = ["curl","pdo_mysql","mbstring","dom","tokenizer","fileinfo","zip","gd","soap","sockets","phar","redis"];
$have = array_map("strtolower", get_loaded_extensions());
$miss = array_values(array_diff($need, $have));
echo $miss ? "HILANG: " . implode(",", $miss) . "\n" : "lengkap\n";
exit($miss ? 1 : 0);
'

echo "== otool -L (harus hanya dylib sistem) =="
otool -L "$bin" | tail -n +2 | sed 's/^[[:space:]]*//'

echo "== curl: h3 dipaksa, h2, default =="
"$bin" -r '
$url = "https://repo.packagist.org/packages.json";
$features = curl_version()["features"];
printf("HTTP3 feature: %s\n", ($features & CURL_VERSION_HTTP3) ? "ADA (harusnya TIDAK)" : "tidak ada");

$cases = [
    "paksa h3 (CURL_HTTP_VERSION_3)" => CURL_HTTP_VERSION_3,
    "paksa h2 (CURL_HTTP_VERSION_2_0)" => CURL_HTTP_VERSION_2_0,
    "default" => CURL_HTTP_VERSION_NONE,
];
$bad = 0;
foreach ($cases as $label => $ver) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTP_VERSION => $ver]);
    $r = curl_exec($c);
    $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $ver2 = curl_getinfo($c, CURLINFO_HTTP_VERSION);
    printf("%s: err=%d http=%d ver=%d bytes=%d %s\n", $label, curl_errno($c), $code, $ver2,
        is_string($r) ? strlen($r) : 0, curl_error($c));
    // h3 boleh gagal (tidak didukung) selama bukan abort dan bukan crash.
    if ($code !== 200 && $ver !== CURL_HTTP_VERSION_3) { $bad = 1; }
}
exit($bad);
'
echo "== tanpa abort: OK =="
