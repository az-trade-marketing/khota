#!/bin/bash
# Imports every downloaded pack (status=done) that is not imported yet. Safe to re-run (resumable).
cd /home/test.khota.app/app
exec 9>/tmp/khota-audio-import.lock
flock -n 9 || exit 0            # one importer at a time (cron + manual runs)
PHP=/usr/local/lsws/lsphp83/bin/php
LOG=storage/logs/audio-import.log
declare -A TIMING=( [husary]=Husary_64kbps [afasy]=Alafasy_128kbps [abdulbasit-murattal]=Abdul_Basit_Murattal_64kbps [shatri]=Abu_Bakr_Ash-Shaatree_128kbps [abdulbasit-mujawwad]=Abdul_Basit_Mujawwad_128kbps [minshawy-murattal]=Minshawy_Murattal_128kbps )
for slug in husary afasy abdulbasit-murattal shatri abdulbasit-mujawwad ajmi minshawy-murattal; do
  D=/home/khota.app/shared/audio-src/$slug
  [ "$(cat $D/.status 2>/dev/null)" = done ] || continue
  [ -f $D/.imported ] && continue
  DIR=$D/files; [ -f $D/.source_dir ] && DIR=$(cat $D/.source_dir)
  T=""; [ -n "${TIMING[$slug]:-}" ] && T="--timings=database/audio/${TIMING[$slug]}.json"
  echo "[$(date '+%F %T')] import $slug" >> $LOG
  if nice -n 10 $PHP -d memory_limit=1G artisan quran:audio-import $slug "$DIR" $T --source="$(cat $D/.source_url 2>/dev/null)" --license="EveryAyah.com — per-ayah recitations; word timings: quran-align (Collin Fair) CC BY 4.0" --parallel=2 >> $LOG 2>&1; then
    touch $D/.imported; echo "[$(date '+%F %T')] imported $slug" >> $LOG
  else echo "[$(date '+%F %T')] FAILED $slug" >> $LOG; fi
done
# all decided packs imported → remove the hourly cron
if [ "$(ls /home/khota.app/shared/audio-src/*/.imported 2>/dev/null | wc -l)" -ge 7 ]; then
  crontab -l 2>/dev/null | grep -v 'scripts/audio-import-all.sh' | crontab -
  echo "[$(date '+%F %T')] all packs imported — cron removed" >> $LOG
fi
