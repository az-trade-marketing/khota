# QURAN-DATA.md — source, import and verification of the Mushaf text (STRICT)

## Absolute rule
The Quran text must NEVER be typed, generated, completed, "fixed" or paraphrased by the agent.
It is imported byte-for-byte from the official Tanzil file and only rendered. If the file cannot be
obtained, write BLOCKED.md and continue other work — the Mushaf screen shows "جاري تجهيز نص المصحف".

## Sources (phase 1)
| What | Source | License / condition |
|---|---|---|
| Text — Uthmani script, Hafs | Tanzil Project, "Uthmani" text, latest version (tanzil.net/download) | CC BY 3.0 with Tanzil terms: verbatim copies only, CHANGING IT IS NOT ALLOWED, source "Tanzil.net" clearly indicated with a link to http://tanzil.net, keep the copyright notice |
| Metadata — surahs, juz, hizb quarters, Madani pages (604) | Tanzil `quran-data.xml` (tanzil.net/res/text/metadata/quran-data.xml) | same project |
| Mushaf font | Amiri Quran (SIL Open Font License) — self-hosted woff2 + ttf | OFL: free to embed |
| Optional official font | KFGQPC Uthmanic Script HAFS (King Fahd Complex) | property of the Complex; reproduction/modification needs their written approval → DO NOT bundle unless docs/inbox contains Nasser's approval note |

## Download (Phase 1 task Q1)
1. Text: `curl -fL "https://tanzil.net/pub/download/index.php?quranType=uthmani&outType=txt-2&agree=true" -o storage/app/quran/quran-uthmani.txt`
   (format txt-2 = `sura|aya|text` per line, license block at the end in lines starting with `#`).
2. Metadata: `curl -fL "https://tanzil.net/res/text/metadata/quran-data.xml" -o storage/app/quran/quran-data.xml`
3. If either fails (network/HTML returned): check `docs/inbox/` and `/home/nasser/Uploads/khota/` for
   `quran-uthmani.txt` / `quran-data.xml` uploaded by Nasser. Otherwise BLOCKED.md entry in Arabic in
   the HANDOVER: «نزّل ملف النص من tanzil.net/download (Uthmani – Text with aya numbers) وحطه في Uploads/khota».
4. Keep the original files + their sha256 in `storage/app/quran/SOURCE.md` (date, URL, version line
   from the license block). Commit the files to git (they are public, small) under `database/quran/`.

## Import (`php artisan quran:import`, idempotent)
- Parse lines `sura|aya|text`; ignore `#` lines and blanks; store text exactly as read (UTF-8, no
  trim inside, strip only the trailing newline). Store the license block in `settings.quran_license`.
- Fill `surahs` from quran-data.xml (`<suras>`: index, ayas, name (Arabic), type, start), pages from
  `<pages>` (604 page starts), juz from `<juzs>`, hizb quarters from `<hizbs>`; derive per-ayah page,
  juz, hizb_quarter.
- Inside a transaction; re-running replaces nothing if sha256 is unchanged.

## Words (`ayah_words`, derived — never edited)
- Work on the ayah text AFTER removing the leading basmala prefix for ayah 1 of surahs other than 1
  and 9 (see Rendering rules); offsets refer to the stored text.
- Split on spaces. A token that contains no Arabic letter (only pause/waqf marks, sajdah ۩, rub
  el-hizb ۞, small high signs U+06D6–U+06ED) is NOT a word: attach it to the previous word (to the
  next word if it is the first token). Store each word's text exactly as in the source plus
  char_start/char_end and `token_from`/`token_to` (0-based indices of the raw space-separated tokens of
  the FULL stored ayah text, basmala prefix included, that make up the word — needed to map external
  word-timing files); flag `has_waqf` when a pause mark is attached (used for suggested split points).
- Integrity: for every ayah, joining its words with single spaces reproduces the (basmala-stripped)
  ayah text byte-for-byte; every ayah has ≥ 1 word. Do not assert a total word count.

## Verification (Pest test `QuranIntegrityTest` + import command exits non-zero on failure)
- exactly 6236 ayat; 114 surahs; 604 distinct pages; 30 juz; 240 hizb quarters.
- per-surah ayah counts EXACTLY equal to this list (surah 1 → 114):
  7,286,200,176,120,165,206,75,129,109,123,111,43,52,99,128,111,110,98,135,112,78,118,64,77,227,93,88,69,60,
  34,30,73,54,45,83,182,88,75,85,54,53,89,59,37,35,38,29,18,45,60,49,62,55,78,96,29,22,24,13,14,11,11,18,
  12,12,30,52,52,44,28,28,20,56,40,31,50,40,46,42,29,19,36,25,22,17,19,26,30,20,15,21,11,8,8,19,5,8,8,11,
  11,8,3,9,5,4,7,3,6,3,5,4,5,6   (sum 6236)
- sha256 of the stored text column concatenation equals the sha256 recorded at import (detects any
  later edit). A nightly scheduled check re-runs this and alerts admin on mismatch.
- page 1 = Al-Fatiha, page 604 ends with An-Nas; juz 30 starts at 78:1.

## Rendering rules
- Basmala line before every surah except 9 (At-Tawbah). Surah 1: basmala IS ayah 1 (do not add another).
  In Tanzil Uthmani text, ayah 1 of surahs other than 1 and 9 may START with the basmala — detect the
  exact basmala prefix string from 1:1 and display it as the header line, rendering the remainder as
  ayah 1 (do not alter the stored text).
- Ayah end marker ﴿n﴾ with Arabic-Indic digits, font Amiri Quran, size ≥ 22px on mobile, line-height ≥ 2.
- Attribution line on the Mushaf screen + in the About page: «نص المصحف من مشروع تنزيل (tanzil.net) — منقول كما هو دون تعديل».
- The 6 prototype ayat (Al-Falaq etc. without diacritics) are DEMO ONLY — never seed them.
