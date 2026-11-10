#!/bin/bash
# Download the reciter packs decided in docs/AUDIO.md §9 from EveryAyah into the ONE shared store.
# Zip first (one connection, resumable), fallback per-ayah files (≥200 ms apart, 3 retries). Never deletes anything.
set -u
SRC=/home/khota.app/shared/audio-src
LOG=/home/test.khota.app/app/storage/logs/audio-download.log
mkdir -p "$SRC"
log(){ echo "[$(date '+%F %T')] $*" >> "$LOG"; }
PACKS="husary:Husary_64kbps afasy:Alafasy_128kbps abdulbasit-murattal:Abdul_Basit_Murattal_64kbps shatri:Abu_Bakr_Ash-Shaatree_128kbps abdulbasit-mujawwad:Abdul_Basit_Mujawwad_128kbps ajmi:ahmed_ibn_ali_al_ajamy_128kbps"
[ $# -gt 0 ] && PACKS="$*"
for P in $PACKS; do
  SLUG=${P%%:*}; FOLDER=${P#*:}; D="$SRC/$SLUG"; mkdir -p "$D"
  # files Nasser dropped in Uploads always win
  UP=/home/nasser/Uploads/khota/audio/$SLUG
  if [ -d "$UP" ] && [ "$(ls "$UP"/*.mp3 2>/dev/null | wc -l)" -ge 6236 ]; then log "$SLUG: using Uploads pack"; echo "$UP" > "$D/.source_dir"; echo done > "$D/.status"; continue; fi
  if [ "$(cat "$D/.status" 2>/dev/null)" = done ]; then log "$SLUG: already done"; continue; fi
  echo "downloading" > "$D/.status"; echo "https://everyayah.com/data/$FOLDER/" > "$D/.source_url"; echo "$FOLDER" > "$D/.folder"
  log "$SLUG: zip $FOLDER"
  ok=0
  for try in 1 2 3; do
    wget -q -c --tries=3 --waitretry=10 -O "$D/pack.zip" "https://everyayah.com/data/$FOLDER/000_versebyverse.zip" && unzip -tq "$D/pack.zip" >/dev/null 2>&1 && { ok=1; break; }
    log "$SLUG: zip attempt $try failed"; sleep $((try * 30))
  done
  if [ $ok = 1 ]; then
    unzip -qjo "$D/pack.zip" '*[0-9][0-9][0-9][0-9][0-9][0-9].mp3' -d "$D/files" && rm -f "$D/pack.zip"
  fi
  mkdir -p "$D/files"
  # fallback / fill gaps per file
  for s in $(seq 1 114); do
    n=$(sed -n "${s}p" /home/test.khota.app/app/database/audio/ayat-counts.txt)
    for a in $(seq 1 $n); do
      f=$(printf "%03d%03d.mp3" $s $a)
      [ -s "$D/files/$f" ] && continue
      for r in 1 2 3; do curl -sf -C - -o "$D/files/$f" "https://everyayah.com/data/$FOLDER/$f" && break; sleep $((r * 2)); done
      sleep 0.2
    done
  done
  cnt=$(find "$D/files" -name '[0-9]*.mp3' -size +0 | wc -l)
  if [ "$cnt" -ge 6236 ]; then echo done > "$D/.status"; date -I > "$D/.downloaded_at"; log "$SLUG: OK $cnt files";
  else echo "partial $cnt" > "$D/.status"; log "$SLUG: PARTIAL $cnt files"; fi
done
log "all packs processed"
