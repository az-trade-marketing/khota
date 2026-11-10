#!/bin/bash
# Khota nightly backup (CLAUDE.md §10): mysqldump + storage tar, keep 14, sanity checks.
# Usage: scripts/backup.sh            (instance = the app dir this script lives in)
# Off-server copy: when BACKUP_REMOTE is set in .env (rclone remote:path), the encrypted dump is pushed.
set -uo pipefail
APP="$(cd "$(dirname "$0")/.." && pwd)"
PHP=/usr/local/lsws/lsphp83/bin/php
DEST="$APP/storage/backups"
KEEP=14
TS=$(date +%Y%m%d-%H%M%S)
mkdir -p "$DEST"; chmod 700 "$DEST"
LOG="$DEST/backup.log"
log(){ echo "[$(date '+%F %T')] $*" | tee -a "$LOG"; }

envget(){ grep -E "^$1=" "$APP/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB=$(envget DB_DATABASE); DBU=$(envget DB_USERNAME); DBP=$(envget DB_PASSWORD); DBH=$(envget DB_HOST)
REMOTE=$(envget BACKUP_REMOTE)
INSTANCE=$(envget SYSTEM_INSTANCE)

fail(){
  log "FAIL: $*"
  printf -- '- %s backup FAIL (%s): %s — previous good dumps kept in storage/backups/\n' "$(date '+%F %T')" "${INSTANCE:-?}" "$*" >> "$APP/BLOCKED.md"
  # The app shows this file as an admin dashboard alert + notification (scheduled check).
  printf '{"at":"%s","error":%s}\n' "$(date -Iseconds)" "$(printf '%s' "$*" | python3 -c 'import json,sys;print(json.dumps(sys.stdin.read()))')" > "$APP/storage/app/backup-alert.json"
  exit 1
}

DUMP="$DEST/db-$DB-$TS.sql.gz"
MYSQL_PWD="$DBP" mysqldump -h"${DBH:-127.0.0.1}" -u"$DBU" --single-transaction --quick --routines --no-tablespaces "$DB" 2>>"$LOG" | gzip -9 > "$DUMP.part" \
  || fail "mysqldump failed"
mv "$DUMP.part" "$DUMP"

# --- sanity 1: non-empty and structurally complete
SIZE=$(stat -c %s "$DUMP")
[ "$SIZE" -gt 1024 ] || fail "dump too small ($SIZE bytes)"
zgrep -q 'CREATE TABLE `migrations`' "$DUMP" || fail "dump has no migrations table"
[ "$(zcat "$DUMP" | tail -c 300 | grep -c 'Dump completed')" -ge 1 ] || fail "dump not completed"

# --- sanity 2: size >= 50 % of the previous good dump
PREV=$(ls -1t "$DEST"/db-"$DB"-*.sql.gz 2>/dev/null | grep -v "$TS" | head -1)
if [ -n "$PREV" ]; then
  PSIZE=$(stat -c %s "$PREV")
  [ $((SIZE * 2)) -ge "$PSIZE" ] || { mv "$DUMP" "$DUMP.suspect"; fail "dump $SIZE bytes < 50% of previous $PSIZE"; }
fi

# --- sanity 3: key table row counts must not collapse to 0 (staging wipe detector)
COUNTS=$(MYSQL_PWD="$DBP" mysql -h"${DBH:-127.0.0.1}" -u"$DBU" -N -e "SELECT 'users',COUNT(*) FROM users UNION ALL SELECT 'migrations',COUNT(*) FROM migrations" "$DB" 2>/dev/null | tr '\t' '=' | tr '\n' ' ')
LASTC="$DEST/last-counts.txt"
if [ -f "$LASTC" ]; then
  for kv in $(cat "$LASTC"); do
    k=${kv%%=*}; v=${kv#*=}; now=$(echo "$COUNTS" | tr ' ' '\n' | grep "^$k=" | cut -d= -f2)
    if [ "${v:-0}" -gt 0 ] && [ "${now:-0}" -eq 0 ]; then fail "table $k dropped from $v rows to 0"; fi
  done
fi
echo "$COUNTS" > "$LASTC"

# --- storage tar (private files: photos, home recordings, quran sources). Audio library excluded (see DECISIONS).
TAR="$DEST/storage-$TS.tar.gz"
tar -C "$APP/storage" --exclude='app/audio-src' --exclude='app/audio' -czf "$TAR" app 2>>"$LOG" || fail "storage tar failed"

# --- rotation: keep the newest $KEEP of each kind (never rotates out on failure: we exit before this)
ls -1t "$DEST"/db-"$DB"-*.sql.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f
ls -1t "$DEST"/storage-*.tar.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f

# --- off-server copy (encrypted) when configured
if [ -n "$REMOTE" ]; then
  KEYF=/home/nasser/.secrets/khota-backup.key
  [ -f "$KEYF" ] || { umask 077; openssl rand -base64 48 > "$KEYF"; }
  openssl enc -aes-256-cbc -pbkdf2 -salt -pass file:"$KEYF" -in "$DUMP" -out "$DUMP.enc" || fail "encryption failed"
  rclone copy "$DUMP.enc" "$REMOTE" >>"$LOG" 2>&1 || fail "rclone push to $REMOTE failed"
  rm -f "$DUMP.enc"
fi

rm -f "$APP/storage/app/backup-alert.json"
log "OK db=$DB size=$SIZE counts=[$COUNTS] tar=$(stat -c %s "$TAR")"
echo "OK"
