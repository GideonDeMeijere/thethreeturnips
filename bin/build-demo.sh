#!/usr/bin/env bash
# Bouwt een statische demo van de publieke site met voorbeeldinhoud: bin/build-demo.sh [uitvoermap]
# Gebruikt een tijdelijke datamap; je eigen data/ en config/ worden niet aangeraakt.
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/.." && pwd)
OUT=${1:-$ROOT/build/demo}
PORT=${DEMO_PORT:-8799}
TMP=$(mktemp -d)
trap 'kill "${SRV:-0}" 2>/dev/null || true; rm -rf "$TMP"' EXIT

mkdir -p "$TMP/data"
cat > "$TMP/config.php" <<PHP
<?php return ['data_dir' => '$TMP/data', 'admin_user' => '', 'admin_password_hash' => '',
  'base_url' => 'http://127.0.0.1:$PORT', 'force_https' => false];
PHP
export KENNEL_CONFIG="$TMP/config.php"
php "$ROOT/bin/seed-demo.php"

php -S "127.0.0.1:$PORT" -t "$ROOT/public" "$ROOT/public/index.php" >"$TMP/server.log" 2>&1 &
SRV=$!
for _ in $(seq 50); do curl -fs "http://127.0.0.1:$PORT/" >/dev/null && break; sleep 0.2; done

rm -rf "$OUT"; mkdir -p "$OUT"
(cd "$OUT" && wget -q -r -l 6 -p -E -k -nH --reject-regex '/beheer' "http://127.0.0.1:$PORT/") || true
test -f "$OUT/index.html"

php "$ROOT/bin/demo-finish.php" "$OUT" "$ROOT/docs/handleiding"
echo "Demo gebouwd in $OUT"
