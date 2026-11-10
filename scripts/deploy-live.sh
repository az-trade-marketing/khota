#!/bin/bash
# Khota production go-live / update — DO NOT RUN without Nasser's go-live decision.
# Usage:  GO_LIVE=yes bash scripts/deploy-live.sh v1.0.0
# Steps: guard → backup prod DB → export the tag into /home/khota.app/app → vendor + assets → .env check →
#        migrate → permissions + reference data ONLY (no demo seed) → owner + Quran import → caches (prod only) →
#        vhost docRoot + headers (first deploy) → crons (worker watchdog, scheduler, backup) → smoke test.
set -euo pipefail
TAG="${1:-}"
[ -n "$TAG" ] || { echo "usage: GO_LIVE=yes $0 <tag>"; exit 1; }
[ "${GO_LIVE:-}" = "yes" ] || { echo "refused: set GO_LIVE=yes (Nasser decides go-live)"; exit 1; }
[ "$(cat /etc/cyberpanel/machineIP)" = "209.74.95.30" ] || { echo "wrong server"; exit 1; }

STAGING=/home/test.khota.app/app
LIVE=/home/khota.app/app
SITEUSER=$(stat -c %U /home/khota.app/public_html)
PHP=/usr/local/lsws/lsphp83/bin/php
SECRETS=/home/nasser/.secrets/khota.env
TS=$(date +%Y%m%d-%H%M%S)
log(){ echo "[$(date '+%F %T')] $*"; }

git -C "$STAGING" rev-parse -q --verify "refs/tags/$TAG" >/dev/null || { echo "tag $TAG not found in $STAGING"; exit 1; }

# ---------------------------------------------------------------- 1. backup production DB (if it has tables)
set -a; . "$SECRETS"; set +a
mkdir -p /home/nasser/backups/khota-prod
if MYSQL_PWD="$DB_PASSWORD" mysql -h127.0.0.1 -u"$DB_USER_PROD" -N -e "SHOW TABLES" "$DB_PROD" | grep -q .; then
  MYSQL_PWD="$DB_PASSWORD" mysqldump -h127.0.0.1 -u"$DB_USER_PROD" --single-transaction --quick --no-tablespaces "$DB_PROD" | gzip -9 > "/home/nasser/backups/khota-prod/pre-$TAG-$TS.sql.gz"
  log "backup: /home/nasser/backups/khota-prod/pre-$TAG-$TS.sql.gz"
fi

# ---------------------------------------------------------------- 2. code at the tag (no .git history in the live dir)
sudo mkdir -p "$LIVE"
sudo setfacl -R -m u:nasser:rwx -m d:u:nasser:rwx "$LIVE"
RELEASE=$(mktemp -d /tmp/khota-release-XXXX)
git -C "$STAGING" archive "$TAG" | tar -x -C "$RELEASE"
rsync -a --delete --exclude .env --exclude 'storage/' --exclude 'bootstrap/cache/*.php' --exclude 'public/build/' --exclude vendor/ --exclude node_modules/ \
  --exclude ACCOUNTS-*.txt --exclude 'MILESTONE_*' --exclude ALL_DONE.flag "$RELEASE"/ "$LIVE"/
mkdir -p "$LIVE"/storage/{app/private,framework/{cache/data,sessions,views,mpdf},logs,backups} "$LIVE"/bootstrap/cache

# ---------------------------------------------------------------- 3. dependencies + assets
cd "$LIVE"
COMPOSER_MEMORY_LIMIT=1G $PHP /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction -q
(cd "$RELEASE" && npm ci --no-audit --no-fund >/dev/null && npm run build >/dev/null) && rsync -a --delete "$RELEASE/public/build/" "$LIVE/public/build/"
rm -rf "$RELEASE"

# ---------------------------------------------------------------- 4. .env (production values; written once)
if [ ! -f .env ]; then
  cp "$STAGING/.env" .env
  sed -i "s#^APP_ENV=.*#APP_ENV=production#; s#^APP_URL=.*#APP_URL=https://khota.app#; s#^SYSTEM_INSTANCE=.*#SYSTEM_INSTANCE=live#;
          s#^DB_DATABASE=.*#DB_DATABASE=$DB_PROD#; s#^DB_USERNAME=.*#DB_USERNAME=$DB_USER_PROD#; s#^REDIS_PREFIX=.*#REDIS_PREFIX=khota_live_#;
          s#^REDIS_DB=.*#REDIS_DB=5#; s#^REDIS_CACHE_DB=.*#REDIS_CACHE_DB=6#; s#^APP_KEY=.*#APP_KEY=#" .env
  chmod 600 .env
  $PHP artisan key:generate --force
fi
grep -q '^APP_ENV=production' .env || { echo ".env is not production"; exit 1; }

# ---------------------------------------------------------------- 5. database: migrate + reference data ONLY (never the demo seed)
$PHP artisan down --retry=30 || true
$PHP artisan migrate --force
$PHP artisan khota:install          # permissions (sync owner+admin) + reference data + owner (forced change) + Quran import/verify
$PHP artisan db:seed --class=Database\\Seeders\\BadgeSeeder --force
# audio library rows for packs already transcoded in the SHARED store (no re-download, no re-transcode)
declare -A TIMING=( [husary]=Husary_64kbps [afasy]=Alafasy_128kbps [abdulbasit-murattal]=Abdul_Basit_Murattal_64kbps [shatri]=Abu_Bakr_Ash-Shaatree_128kbps [abdulbasit-mujawwad]=Abdul_Basit_Mujawwad_128kbps )
for slug in husary afasy abdulbasit-murattal shatri abdulbasit-mujawwad ajmi; do
  D=/home/khota.app/shared/audio-src/$slug
  [ -f "$D/.imported" ] || continue
  T=""; [ -n "${TIMING[$slug]:-}" ] && T="--timings=database/audio/${TIMING[$slug]}.json"
  $PHP -d memory_limit=1G artisan quran:audio-import "$slug" "$D/files" $T --source="$(cat $D/.source_url)" --license="EveryAyah.com; word timings quran-align (Collin Fair) CC BY 4.0" || log "audio $slug: import failed (see report)"
done

# ---------------------------------------------------------------- 6. caches (PRODUCTION ONLY — never on staging)
$PHP artisan optimize:clear
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
$PHP artisan event:cache

# ---------------------------------------------------------------- 7. ownership / ACL
sudo chown -R "$SITEUSER":nobody "$LIVE"
sudo setfacl -R -m u:nasser:rwx -m d:u:nasser:rwx "$LIVE"
sudo setfacl -R -m u:"$SITEUSER":rwx -m d:u:"$SITEUSER":rwx "$LIVE/storage" "$LIVE/bootstrap/cache"

# ---------------------------------------------------------------- 8. vhost (first deploy): docRoot + headers
V=/usr/local/lsws/conf/vhosts/khota.app/vhost.conf
if ! sudo grep -q 'docRoot .*app/public' "$V"; then
  sudo cp "$V" "$V.bak-$TS"
  sudo sed -i 's#^docRoot .*#docRoot                   $VH_ROOT/app/public#' "$V"
  sudo tee -a "$V" >/dev/null <<'EOV'

context / {
  location                $DOC_ROOT/
  allowBrowse             1
  extraHeaders            <<<END_extraHeaders
Header set X-Content-Type-Options nosniff
Header set X-Frame-Options SAMEORIGIN
Header set Referrer-Policy strict-origin-when-cross-origin
  END_extraHeaders
  rewrite  {
    enable                1
    autoLoadHtaccess      1
  }
  addDefaultCharset       off
}
EOV
fi
sudo /usr/local/lsws/bin/lswsctrl restart >/dev/null

# ---------------------------------------------------------------- 9. crons (worker watchdog anchored, scheduler, backup)
W="$PHP $LIVE/artisan queue:work redis --queue=high,default --timeout=1200 --sleep=3 --tries=3"
C=$(crontab -l 2>/dev/null || true)
add(){ echo "$C" | grep -qF "$1" || C="$C"$'\n'"$2"; }
add "$LIVE/artisan queue:work" "* * * * * pgrep -f '^$PHP $LIVE/artisan queue:work' >/dev/null || (cd $LIVE && nohup $W >> storage/logs/worker.log 2>&1 &)"
add "cd $LIVE && $PHP artisan schedule:run" "* * * * * cd $LIVE && $PHP artisan schedule:run >> /dev/null 2>&1"
add "$LIVE/scripts/backup.sh" "15 2 * * * $LIVE/scripts/backup.sh >> $LIVE/storage/backups/cron.log 2>&1"
echo "$C" | sed '/^$/d' | crontab -
pkill -f "^$PHP $LIVE/artisan queue:work" || true   # restart worker on new code (watchdog relaunches within a minute)

# ---------------------------------------------------------------- 10. up + smoke
$PHP artisan up
sleep 3
code=$(curl -s -o /dev/null -w '%{http_code}' https://khota.app/login)
[ "$code" = "200" ] || { echo "SMOKE FAILED: /login → $code"; exit 1; }
curl -s https://khota.app/login | grep -q 'تسجيل الدخول' || { echo "SMOKE FAILED: login page content"; exit 1; }
$PHP artisan quran:verify
log "LIVE $TAG OK — https://khota.app (version $(cat VERSION))"
