#!/usr/bin/env bash
# DAST lokal untuk aplikasi contoh SmileCore (DataSiswa).
# Target selalu http://127.0.0.1:<port>; host lain tidak didukung.
# Hanya menjalankan pemeriksaan pasif/non-intrusif terhadap aset proyek.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT/examples/DataSiswa"
HOST="127.0.0.1"
PORT="8000"
TOOL="auto"
START_SERVER="1"
OUT=""
ZAP_BIN="${ZAP_BIN:-}"
NUCLEI_BIN="${NUCLEI_BIN:-}"
NUCLEI_TEMPLATES="${NUCLEI_TEMPLATES:-$HOME/nuclei-templates}"
PHP_BIN="${PHP_BIN:-}"
SERVER_PID=""

usage() {
    cat <<'EOF'
Pemakaian: tools/dast-local.sh [opsi]

Opsi:
  --port=PORT          Port server lokal (default 8000).
  --tool=auto|zap|nuclei|both
                       Alat yang dipakai (default auto: semua yang tersedia).
  --no-server          Jangan mulai server; pakai aplikasi yang sudah berjalan
                       di http://127.0.0.1:PORT.
  --out=DIR            Folder laporan (default build/dast/<waktu>).
  --zap-bin=PATH       Path zap-baseline.py (atau set ZAP_BIN).
  --nuclei-bin=PATH    Path binary nuclei (atau set NUCLEI_BIN).
  --help               Tampilkan bantuan ini.

Target dikunci ke 127.0.0.1. Skrip menolak URL/host lain.
Contoh:
  tools/dast-local.sh
  tools/dast-local.sh --port=8080 --tool=zap
  tools/dast-local.sh --no-server --tool=both
EOF
}

while [ "$#" -gt 0 ]; do
    case "$1" in
        --port=*) PORT="${1#*=}" ;;
        --port)
            [ "$#" -ge 2 ] || { echo "Nilai --port tidak ada." >&2; exit 2; }
            PORT="$2"
            shift
            ;;
        --tool=*) TOOL="${1#*=}" ;;
        --tool)
            [ "$#" -ge 2 ] || { echo "Nilai --tool tidak ada." >&2; exit 2; }
            TOOL="$2"
            shift
            ;;
        --out=*) OUT="${1#*=}" ;;
        --out)
            [ "$#" -ge 2 ] || { echo "Nilai --out tidak ada." >&2; exit 2; }
            OUT="$2"
            shift
            ;;
        --zap-bin=*) ZAP_BIN="${1#*=}" ;;
        --nuclei-bin=*) NUCLEI_BIN="${1#*=}" ;;
        --no-server) START_SERVER="0" ;;
        --help|-h) usage; exit 0 ;;
        *) echo "Opsi tidak dikenal: $1" >&2; usage >&2; exit 2 ;;
    esac
    shift
done

case "$PORT" in
    ''|*[!0-9]*) echo "Port harus angka 1-65535." >&2; exit 2 ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo "Port harus angka 1-65535." >&2
    exit 2
fi

case "$TOOL" in
    auto|zap|nuclei|both) ;;
    *) echo "Nilai --tool tidak valid: $TOOL (auto|zap|nuclei|both)." >&2; exit 2 ;;
esac

if [ -z "$OUT" ]; then
    OUT="$ROOT/build/dast/$(date +%Y%m%d-%H%M%S)"
fi
mkdir -p "$OUT"
OUT="$(cd "$OUT" && pwd)"

BASE="http://$HOST:$PORT"

find_zap() {
    if [ -n "$ZAP_BIN" ]; then
        if [ -f "$ZAP_BIN" ]; then
            printf '%s\n' "$ZAP_BIN"
            return 0
        fi
        echo "ZAP_BIN tidak ditemukan: $ZAP_BIN" >&2
        return 1
    fi
    for candidate in \
        "/Applications/ZAP.app/Contents/Resources/zap-baseline.py" \
        "/Applications/ZAP.app/Contents/Java/zap-baseline.py" \
        "$HOME/ZAP/zap-baseline.py"; do
        if [ -f "$candidate" ]; then
            printf '%s\n' "$candidate"
            return 0
        fi
    done
    if command -v zap-baseline.py >/dev/null 2>&1; then
        command -v zap-baseline.py
        return 0
    fi
    return 1
}

find_nuclei() {
    if [ -n "$NUCLEI_BIN" ]; then
        if [ -x "$NUCLEI_BIN" ]; then
            printf '%s\n' "$NUCLEI_BIN"
            return 0
        fi
        echo "NUCLEI_BIN tidak bisa dijalankan: $NUCLEI_BIN" >&2
        return 1
    fi
    for candidate in \
        "$HOME/go/bin/nuclei" \
        "/opt/homebrew/bin/nuclei" \
        "/usr/local/bin/nuclei"; do
        if [ -x "$candidate" ]; then
            printf '%s\n' "$candidate"
            return 0
        fi
    done
    if command -v nuclei >/dev/null 2>&1; then
        command -v nuclei
        return 0
    fi
    return 1
}

ZAP_PATH="$(find_zap || true)"
NUCLEI_PATH="$(find_nuclei || true)"

RUN_ZAP="0"
RUN_NUCLEI="0"
case "$TOOL" in
    auto)
        [ -n "$ZAP_PATH" ] && RUN_ZAP="1"
        [ -n "$NUCLEI_PATH" ] && RUN_NUCLEI="1"
        if [ "$RUN_ZAP" = "0" ] && [ "$RUN_NUCLEI" = "0" ]; then
            echo "OWASP ZAP dan Nuclei tidak ditemukan." >&2
            echo "Pasang salah satu:" >&2
            echo "  ZAP:    siapkan zap-baseline.py (mis. dari image Docker ghcr.io/zaproxy/zaproxy:stable)" >&2
            echo "  Nuclei: brew install nuclei && nuclei -update-templates" >&2
            echo "Atau sebut path lewat --zap-bin=... / --nuclei-bin=..." >&2
            exit 2
        fi
        ;;
    zap)
        [ -n "$ZAP_PATH" ] || { echo "OWASP ZAP (zap-baseline.py) tidak ditemukan. Siapkan zap-baseline.py (mis. dari image Docker ZAP) lalu sebut lewat --zap-bin." >&2; exit 2; }
        RUN_ZAP="1"
        ;;
    nuclei)
        [ -n "$NUCLEI_PATH" ] || { echo "Nuclei tidak ditemukan. Pasang: brew install nuclei && nuclei -update-templates" >&2; exit 2; }
        RUN_NUCLEI="1"
        ;;
    both)
        [ -n "$ZAP_PATH" ] || { echo "OWASP ZAP (zap-baseline.py) tidak ditemukan. Siapkan zap-baseline.py (mis. dari image Docker ZAP) lalu sebut lewat --zap-bin." >&2; exit 2; }
        [ -n "$NUCLEI_PATH" ] || { echo "Nuclei tidak ditemukan. Pasang: brew install nuclei && nuclei -update-templates" >&2; exit 2; }
        RUN_ZAP="1"
        RUN_NUCLEI="1"
        ;;
esac

cleanup() {
    if [ -n "$SERVER_PID" ]; then
        # Server dimulai dalam grup proses sendiri; matikan seluruh grup (termasuk
        # worker php -S) agar tidak ada proses yang tertinggal.
        kill -TERM "-$SERVER_PID" 2>/dev/null || true
        kill -TERM "$SERVER_PID" 2>/dev/null || true
        for _ in $(seq 1 20); do
            kill -0 "$SERVER_PID" 2>/dev/null || break
            sleep 0.1
        done
        kill -KILL "-$SERVER_PID" 2>/dev/null || true
        kill -KILL "$SERVER_PID" 2>/dev/null || true
        wait "$SERVER_PID" 2>/dev/null || true
        for leftover in $(lsof -tiTCP:"$PORT" -sTCP:LISTEN 2>/dev/null || true); do
            kill -TERM "$leftover" 2>/dev/null || true
        done
        SERVER_PID=""
    fi
}
trap cleanup EXIT INT TERM

SUMMARY="$OUT/summary.txt"
{
    echo "DAST lokal SmileCore"
    echo "Waktu    : $(date -u +%Y-%m-%dT%H:%M:%SZ)"
    echo "Target   : $BASE"
    echo "Laporan  : $OUT"
} > "$SUMMARY"

if [ "$START_SERVER" = "1" ]; then
    if [ ! -d "$APP_DIR" ]; then
        echo "Aplikasi contoh tidak ditemukan: $APP_DIR" >&2
        exit 2
    fi
    if curl -s -o /dev/null --max-time 1 "$BASE/" 2>/dev/null; then
        echo "Port $PORT sudah dipakai di $HOST." >&2
        echo "Hentikan proses itu, pilih --port lain, atau pakai --no-server." >&2
        exit 2
    fi
    if [ -z "$PHP_BIN" ]; then
        if [ -x "$ROOT/tools/php84" ]; then
            PHP_BIN="$ROOT/tools/php84"
        else
            PHP_BIN="php"
        fi
    fi
    echo "Menjalankan aplikasi contoh di $BASE ..."
    cd "$APP_DIR"
    if command -v perl >/dev/null 2>&1; then
        PHP_CLI_SERVER_WORKERS=4 perl -e 'setpgrp(0, 0); exec @ARGV' \
            "$PHP_BIN" smile serve --host="$HOST" --port="$PORT" > "$OUT/server.log" 2>&1 &
    else
        PHP_CLI_SERVER_WORKERS=4 "$PHP_BIN" smile serve --host="$HOST" --port="$PORT" > "$OUT/server.log" 2>&1 &
    fi
    SERVER_PID="$!"
    READY="0"
    for _ in $(seq 1 40); do
        if curl -fsS -o /dev/null --max-time 2 "$BASE/"; then
            READY="1"
            break
        fi
        if ! kill -0 "$SERVER_PID" 2>/dev/null; then
            echo "Server contoh berhenti saat mulai. Log: $OUT/server.log" >&2
            tail -20 "$OUT/server.log" >&2 || true
            exit 2
        fi
        sleep 0.5
    done
    if [ "$READY" != "1" ]; then
        echo "Server contoh tidak siap dalam 20 detik. Log: $OUT/server.log" >&2
        exit 2
    fi
    echo "Server siap." >> "$SUMMARY"
else
    if ! curl -fsS -o /dev/null --max-time 2 "$BASE/"; then
        echo "Tidak ada aplikasi yang merespons di $BASE." >&2
        exit 2
    fi
    echo "Server   : sudah berjalan (--no-server)" >> "$SUMMARY"
fi

FAILED="0"

if [ "$RUN_ZAP" = "1" ]; then
    echo "Menjalankan OWASP ZAP baseline scan ..."
    if [ -x "$ZAP_PATH" ]; then
        ZAP_CMD=("$ZAP_PATH")
    else
        ZAP_CMD=("python3" "$ZAP_PATH")
    fi
    # Batasi spider ZAP ke target loopback ini saja.
    ZAP_OPTIONS="-config spider.excludeRegEx=(?i)^(?!https?://127[.]0[.]0[.]1:${PORT}(/|\$)).*"
    set +e
    "${ZAP_CMD[@]}" -t "$BASE/" -m 2 \
        -J "$OUT/zap.json" -w "$OUT/zap.md" -r "$OUT/zap.html" \
        -z "$ZAP_OPTIONS" > "$OUT/zap-stdout.log" 2>&1
    ZAP_RC="$?"
    set -e
    {
        echo "ZAP      : selesai (exit $ZAP_RC); laporan zap.html, zap.md, zap.json"
    } >> "$SUMMARY"
    if [ "$ZAP_RC" -gt 2 ]; then
        echo "ZAP gagal dijalankan (exit $ZAP_RC). Lihat $OUT/zap-stdout.log" >&2
        FAILED="1"
    fi
fi

if [ "$RUN_NUCLEI" = "1" ]; then
    echo "Menjalankan Nuclei (template non-intrusif) ..."
    NUCLEI_ARGS=(-u "$BASE/" -no-interactsh -disable-update-check
        -etags "fuzz,intrusive,brute-force,oast"
        -rate-limit 20 -concurrency 10 -timeout 5 -retries 0
        -jsonl -o "$OUT/nuclei.jsonl")
    TEMPLATE_COUNT="0"
    if [ -d "$NUCLEI_TEMPLATES" ]; then
        for group in technologies misconfiguration exposures miscellaneous ssl takeovers; do
            if [ -d "$NUCLEI_TEMPLATES/http/$group" ]; then
                NUCLEI_ARGS+=(-t "$NUCLEI_TEMPLATES/http/$group")
                TEMPLATE_COUNT=$((TEMPLATE_COUNT + 1))
            fi
        done
    fi
    if [ "$TEMPLATE_COUNT" -eq 0 ]; then
        echo "Template Nuclei tidak ditemukan di $NUCLEI_TEMPLATES." >&2
        echo "Jalankan: nuclei -update-templates" >&2
        exit 2
    fi
    set +e
    "$NUCLEI_PATH" "${NUCLEI_ARGS[@]}" > "$OUT/nuclei.txt" 2> "$OUT/nuclei-stderr.log"
    NUCLEI_RC="$?"
    set -e
    {
        echo "Nuclei   : selesai (exit $NUCLEI_RC); laporan nuclei.txt, nuclei.jsonl"
    } >> "$SUMMARY"
    if [ "$NUCLEI_RC" -ne 0 ]; then
        echo "Nuclei gagal dijalankan (exit $NUCLEI_RC). Lihat $OUT/nuclei-stderr.log" >&2
        FAILED="1"
    fi
fi

if command -v python3 >/dev/null 2>&1; then
    python3 - "$OUT" >> "$SUMMARY" 2>/dev/null <<'PY' || true
import json, os, sys
out = sys.argv[1]
zap_json = os.path.join(out, "zap.json")
if os.path.isfile(zap_json):
    try:
        data = json.load(open(zap_json))
        counts = {"High": 0, "Medium": 0, "Low": 0, "Info": 0}
        names = {"3": "High", "2": "Medium", "1": "Low", "0": "Info"}
        for site in data.get("site", []):
            for alert in site.get("alerts", []):
                key = names.get(str(alert.get("riskcode")), "Info")
                counts[key] += 1
        print("ZAP      : %d High, %d Medium, %d Low, %d Info" % (
            counts["High"], counts["Medium"], counts["Low"], counts["Info"]))
    except Exception:
        pass
nuc_jsonl = os.path.join(out, "nuclei.jsonl")
if os.path.isfile(nuc_jsonl):
    counts = {}
    for line in open(nuc_jsonl):
        line = line.strip()
        if not line:
            continue
        try:
            item = json.loads(line)
            sev = str(item.get("info", {}).get("severity", "unknown")).lower()
            counts[sev] = counts.get(sev, 0) + 1
        except Exception:
            pass
    total = sum(counts.values())
    detail = ", ".join("%s=%d" % (k, counts[k]) for k in sorted(counts)) or "tidak ada temuan"
    print("Nuclei   : %d temuan (%s)" % (total, detail))
PY
fi

echo
echo "=== Ringkasan ==="
cat "$SUMMARY"
echo
echo "Laporan ada di: $OUT"
if [ "$FAILED" = "1" ]; then
    exit 1
fi
