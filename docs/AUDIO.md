# AUDIO.md — recitation library, text–audio sync, "المصحف المعلم" repeat mode

## 1. What it is
A self-hosted library of reciters. Audio is stored PER AYAH, so the text always follows the sound
(ayah-level sync is exact by construction). Where word timings exist, the word being recited is
highlighted. A repeat ("معلم") mode loops any range a chosen number of times with a pause for the
child to repeat.

## 2. Data
- `reciters`: id, name_ar, style (`murattal`|`muallim`|`mujawwad`), has_word_timings, is_default,
  active, source_name, source_url, license_note, imported_at, sort.
- `ayah_audio`: reciter_id, surah_no, ayah_no, path_low (32 kbps mono mp3), path_std (64 kbps mono
  mp3), duration_ms, sha256. Unique (reciter, surah, ayah).
- `ayah_audio_words`: reciter_id, surah_no, ayah_no, timings (json array of [word_no, start_ms, end_ms]).
- `listening_tasks`: child_id, set_by, reciter_id, range (surah, ayah_from, word_from, ayah_to,
  word_to), repeat_each, repeat_range, due_date, done_repeats, completed_at.
- `listening_log`: child_id, range, repeats_completed, seconds_listened, day (one row per child/range/day).
- Per-user prefs: default reciter, speed, pause factor, quality (`low`|`std`), "وضع خفيف".

## 3. Import (admin CLI — the agent never scrapes or downloads recitations by itself)
`php artisan quran:audio-import {reciter-slug} {dir} [--timings=file.json] [--name=] [--style=] [--source=] [--license=]`
- Input dir: per-ayah files named `SSSAAA.mp3` (EveryAyah convention, e.g. 002255.mp3) or `S_A.mp3`.
  Optional word-timings file, two accepted shapes (auto-detected by segment length):
  (a) **quran-align** (github.com/cpfair/quran-align, data CC BY 4.0, made for EveryAyah audio + the
  Tanzil uthmani text): array of `{"surah":1,"ayah":1,"segments":[[tok_start, tok_end_excl, start_ms, end_ms],...]}`
  with 0-based indices over the raw space-separated Tanzil TOKENS (pause marks are tokens) → convert
  through `ayah_words.token_from/token_to`; a segment spanning several words gives those words the
  same start/end (they highlight together); words not covered by any segment get no timing.
  (b) simple `[word_no, start_ms, end_ms]` triples (1-based over our words).
  The timings must have been generated for EXACTLY the same audio files (same reciter, same edition).
- Steps: validate all 6236 ayat present (report missing; partial packs allowed per surah with
  `--allow-partial`); transcode with ffmpeg to mono mp3 32 kbps + 64 kbps, 22.05/44.1 kHz, loudness
  normalised (-16 LUFS), ID3 stripped; store durations + sha256; private disk, served through a signed,
  cacheable route (`Cache-Control: private, max-age=31536000, immutable`, Range requests supported).
- Word timings validation per ayah: indices inside the ayah's token/word range, times non-decreasing
  and inside the duration, ≥ 80 % of the ayah's words covered → else drop timings for that ayah
  (ayah-level sync only) and list it in the import report. Never guess or interpolate timings.
- Basmala: if the pack has no separate basmala and ayah 1 audio includes it, flag `includes_basmala`
  so the header line is highlighted first (when timings exist, the first 4 timed words).
- Packs arrive from Nasser in `/home/nasser/Uploads/khota/audio/<reciter-slug>/` (+ `source.txt` with
  where he got it and the permission/terms). No pack → the library screen shows «لم تُضف تلاوات بعد»
  and every listen button is hidden (no broken UI). Staging seed: NO audio; tests use 3 generated
  beep files, never recitation files in git.
- Recommended first packs (Nasser decides): الحصري «المصحف المعلم», المنشاوي «المعلم مع ترديد
  الأطفال», الحصري مرتل. Sources: per-ayah audio from EveryAyah (with the rights holder's / site's permission recorded in
  source.txt); word timings from the quran-align releases (CC BY 4.0 → credit «Word timings: quran-align
  by Collin Fair, CC BY 4.0» in the About page). QUL / Tarteel is NOT used (terms rejected by Nasser).
  The Dar may also record its own reciter (ayah-level sync only until timings are produced).

## 4. Player (one shared component, mobile-first, tiny)
- ONE `HTMLAudioElement` for the whole app. No Web Audio API, no audio libraries. Next ayah is
  preloaded only if `navigator.deviceMemory >= 2` and not in "وضع خفيف".
- Mini player bar docked above the bottom nav: play/pause, previous/next ayah, reciter name, range
  label, repeat counter «٣ من ٥», speed, close. Expands to a sheet with all settings.
- Sync: the playing ayah gets the highlight (light gold) and is scrolled into view; with word timings
  the current word gets an underline in ornament colour, driven by `timeupdate` (no rAF loop; ≤ 4
  updates/sec) — on "وضع خفيف" ayah-level only.
- Tap any ayah while playing → jump there. Tap a word (when timings exist) → seek to that word.
- Media Session metadata + lock-screen controls where supported; playback continues with the screen off.
- Errors (file missing / network): skip to the next ayah after one retry, toast «تعذر تشغيل الآية ٧».

## 5. Repeat mode — «المصحف المعلم»
Settings sheet «كرّر واحفظ»:
- **Range**: whole surah · one segment · ayah from–to · one ayah · part of an ayah (word from–to; needs
  word timings — otherwise the option is disabled with the note «التلاوة دي مفيهاش توقيت كلمات») ·
  "خطة النهارده: الحفظ الجديد".
- **كرّر كل آية**: 1–20 or ∞.  **كرّر المدى كله**: 1–20 or ∞.
- **وقفة للترديد** after each ayah: none · 0.5× · 1× · 1.5× · 2× of that ayah's duration (silence timer;
  a soft visual countdown ring, no sound).
- **السرعة**: 0.75 · 1 · 1.25 (`playbackRate`, `preservesPitch` true).
- **اختبر نفسك**: hide the text of the range (blurred blocks) and reveal an ayah only after it is
  played, or on tap.
- **تراكمي** (cumulative, optional): 1, then 1–2, then 1–3 … up to the range end, each step × repeat_each.
- Sleep timer: stop after N minutes or at range end.
- Order of play is a pure function `buildQueue(range, settings)` returning [(surah, ayah, wordFrom?,
  wordTo?, pauseMs)] — unit-test it: range 3 ayat, each ×2, range ×2 → 12 items; cumulative on 3 ayat,
  each ×1 → 1 | 1,2 | 1,2,3 = 6 items; part-of-ayah ×3 → 3 items with seek/stop times from timings.
- Part of an ayah: seek to start_ms of wordFrom and stop at end_ms of wordTo (stop via `timeupdate`
  check with 80 ms tolerance).

## 6. Where it appears
- Mushaf: tap ayah → «استمع» · «كرّر واحفظ»; surah banner → play surah.
- Surah map: selected segment / part → «اسمع المقطع» · «كرّر المقطع».
- Daily plan: the "new" block has «اسمع وردّد» (preset: each ayah ×5, pause 1×).
- Teacher/parent: «ورد استماع» = a listening task for a child (range + repeats + due). The child's
  garden shows it as a card with a progress ring; completion is logged from real completed repeats
  (an ayah counts only if ≥ 90 % of it played) and shown to teacher and parent.
- Tasmee review of a HOME recording: the teacher plays the child's recording while the text of the
  range is shown next to it and taps errors as usual. Text does not auto-follow a child's recording
  (that needs speech alignment — out of scope); the teacher scrolls freely.
- Admin → «مكتبة التلاوات»: reciters list (ayat available, has word timings, size on disk, source,
  license note), set default, activate/deactivate, import report.

## 7. Offline & data saving
- «نزّل للاستماع بدون نت» per surah or segment for the chosen reciter → Cache Storage, quality low by
  default; cap `audio_offline_cap_mb` per device (default 150, LRU eviction, usage shown).
- Streaming uses `path_low` on "وضع خفيف" or when `navigator.connection.saveData`/2g is detected.

## 8. Acceptance
- With a test pack: play a surah → highlight follows every ayah; with timings the word underline is
  within ±150 ms on 20 sampled words (Playwright reads `currentTime` vs timings).
- Repeat settings produce the exact queue of §5 tests; listening task completes and shows to the parent.
- No pack installed → no listen buttons, no console errors.
- Player JS ≤ 8 KB gzip; works on the low-end profile of docs/PERFORMANCE-BUDGET.md.

## 9. DECIDED by Nasser (2026-11-10) — overrides §3 where different
### Reciters (audio: EveryAyah per-ayah files · word timings: quran-align, CC BY 4.0)
| slug | Arabic name | style |
|---|---|---|
| abdulbasit-murattal | عبد الباسط عبد الصمد — مرتل | murattal |
| abdulbasit-mujawwad | عبد الباسط عبد الصمد — مجوّد | mujawwad |
| shatri | أبو بكر الشاطري | murattal |
| ajmi | أحمد بن علي العجمي | murattal |
| afasy | مشاري العفاسي | murattal |
| husary | محمود خليل الحصري | murattal |
- Default reciter for new users: husary (admin can change).
- A reciter whose quran-align timing file is not available (check the releases; do not assume) is
  imported with ayah-level sync only and shows the note «بدون تعليم الكلمات» in the picker.
- Timings must match the exact EveryAyah folder they were generated for (the timing file name is the
  folder name, e.g. `Husary_64kbps.json` ↔ folder `Husary_64kbps`). Import audio from THAT folder; if
  only another bitrate folder exists, timings are still valid only if durations match within 150 ms on
  a 50-ayah sample — otherwise import without timings.

### Who chooses the reciter
- Every user (teacher, parent, child) picks his own reciter from the player sheet or settings; the
  choice is remembered per user (child choice per child profile).
- A teacher or parent may set a "قارئ مقترح" per child; it is the child's default until the child
  picks another. A listening task may pin a reciter or leave «اختيار الطفل».
- Switching reciter mid-range keeps the current ayah and repeat counters.

### Acquisition — download directly (Nasser's decision 2026-11-10: no approval gate)
In task AU1 download these reciters from EveryAyah and import them — no waiting, no APPROVED file.
EveryAyah folder names (taken from the site's reciter list; first existing = preferred):
| slug | EveryAyah folder candidates |
|---|---|
| abdulbasit-murattal | `Abdul_Basit_Murattal_64kbps`, `Abdul_Basit_Murattal_192kbps` |
| abdulbasit-mujawwad | `Abdul_Basit_Mujawwad_128kbps` |
| shatri | `Abu_Bakr_Ash-Shaatree_128kbps`, `Abu_Bakr_Ash-Shaatree_64kbps` |
| afasy | `Alafasy_128kbps`, `Alafasy_64kbps` |
| husary | `Husary_64kbps`, `Husary_128kbps` |
| ajmi | `ahmed_ibn_ali_al_ajamy_128kbps`, `Ahmed_ibn_Ali_al-Ajamy_128kbps_ketaballah.net`, `Ahmed_ibn_Ali_al-Ajamy_64kbps_QuranExplorer.Com` (names are case-sensitive) |
- Folder choice rule: if a quran-align timing file exists whose name equals one of the candidate
  folders, use THAT folder (timings only fit the audio they were made for); otherwise the first
  candidate that exists. We transcode to 32/64 kbps anyway, so source bitrate is not a goal.
- URLs: per-ayah files at `https://everyayah.com/data/<folder>/SSSAAA.mp3` (e.g. `/001001.mp3`); a
  whole-reciter zip is usually at `https://everyayah.com/data/<folder>/000_versebyverse.zip` — try the
  zip first, fall back to per-file download. Ignore non-ayah files (e.g. `bismillah.mp3`, `audhubillah.mp3`
  are kept separately as optional intro clips, not as ayat).
- Download once to `storage/app/audio-src/<slug>/`, resume-capable (`curl -C -`/`wget -c`), ONE
  connection, ≥ 200 ms between files, retry 3× with backoff; verify 6236 files and non-zero sizes;
  record source URL + date in `reciters.source_url`. Then `quran:audio-import`.
- Timings: fetch the matching JSON from the quran-align GitHub releases
  (https://github.com/cpfair/quran-align/releases). Missing → import with ayah-level sync only.
- Any failure after retries → BLOCKED.md («نزّل ملفات القارئ … وحطها في Uploads/khota/audio/<slug>/»)
  and continue with the other reciters. Files Nasser drops in `Uploads/khota/audio/<slug>/` always win
  over downloading.
- Staging and production share ONE audio store (`/home/khota.app/shared/audio`, readable by both site
  users) — never download or store the packs twice.
- Raw downloads and transcoded audio are never committed to git; they are included in the storage backup.
- About page credits: «التلاوات: EveryAyah.com» + each reciter's name, and «توقيت الكلمات: quran-align
  (Collin Fair) — CC BY 4.0».
- Disk: before importing, require ≥ 3× the pack size free on the storage volume; report total audio
  size per reciter on the admin library page.
