#!/usr/bin/env bash

set -euo pipefail

ROOT=$(cd "$(dirname "$0")/.." && pwd)
MODE=${1:---check}
TMP=$(mktemp -d "${TMPDIR:-/tmp}/smilecore-openapi.XXXXXX")

cleanup() {
    rm -rf "$TMP"
}

trap cleanup EXIT

if [ "$MODE" != "--check" ] && [ "$MODE" != "--write" ]; then
    printf 'Usage: %s [--check|--write]\n' "$0" >&2
    exit 2
fi

cp -R "$ROOT/packages/appskeleton/." "$TMP/"
mkdir -p "$TMP/vendor" "$TMP/public"

cat > "$TMP/vendor/autoload.php" <<'PHP'
<?php

require getenv('SMILE_ROOT') . '/vendor/autoload.php';
PHP

cat > "$TMP/bootstrap/app.php" <<'PHP'
<?php

declare(strict_types=1);

use SmileCore\Api\ApiServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;

$app = new Application(dirname(__DIR__));

$app->register(new HttpServiceProvider($app));
$app->register(new ApiServiceProvider($app));

return $app;
PHP

cat > "$TMP/.env" <<'ENV'
APP_NAME=SmileCore
APP_ENV=testing
APP_DEBUG=false
APP_KEY=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
APP_URL=http://127.0.0.1:8000
ENV

export SMILE_ROOT="$ROOT"

if [ "$MODE" = "--write" ]; then
    (cd "$TMP" && php "$ROOT/packages/cli/bin/smile" api:docs --api-version=v1 --output=public/openapi.json)
    cp "$TMP/public/openapi.json" "$ROOT/docs/openapi.json"
    printf 'OpenAPI ditulis: docs/openapi.json\n'
    exit 0
fi

if [ ! -f "$ROOT/docs/openapi.json" ]; then
    printf 'OpenAPI belum ada: docs/openapi.json. Jalankan %s --write.\n' "$0" >&2
    exit 1
fi

cp "$ROOT/docs/openapi.json" "$TMP/public/openapi.json"

(cd "$TMP" && php "$ROOT/packages/cli/bin/smile" api:docs --api-version=v1 --check --output=public/openapi.json)

printf 'OpenAPI sinkron: docs/openapi.json\n'
