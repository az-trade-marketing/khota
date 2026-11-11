#!/bin/bash
# UPDATE-02: quick mysqldump before a risky step. Usage: bash scripts/predump.sh <label>
# Writes storage/backups/pre-<label>-<ts>.sql.gz (never committed). Prints only path + size.
set -euo pipefail
APP=$(cd "$(dirname "$0")/.." && pwd)
envget() { grep -E "^$1=" "$APP/.env" | tail -1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/'; }
OUT="$APP/storage/backups/pre-${1:-manual}-$(date +%Y%m%d%H%M%S).sql.gz"
mkdir -p "$APP/storage/backups"
MYSQL_PWD="$(envget DB_PASSWORD)" mysqldump -h"$(envget DB_HOST)" -u"$(envget DB_USERNAME)" --single-transaction --quick --routines --no-tablespaces "$(envget DB_DATABASE)" | gzip -6 > "$OUT"
SZ=$(stat -c %s "$OUT"); [ "$SZ" -gt 100000 ] || { echo "predump too small: $SZ" >&2; exit 1; }
chmod 600 "$OUT"; echo "$OUT $SZ"
