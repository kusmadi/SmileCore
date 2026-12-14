#!/usr/bin/env bash
# Starts the E2E fixture on 127.0.0.1 only. Playwright calls this through webServer.
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
export E2E_ROOT="$(cd "$HERE/../.." && pwd)"
export E2E_PORT="${E2E_PORT:-8123}"

php "$HERE/setup.php"

cd "$HERE/.work/app"
exec php -S "127.0.0.1:${E2E_PORT}" -t public public/router.php
