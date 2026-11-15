# UPDATE-08 W6 — real Madani 15-line layout: licence research (2026-11-16)

**Status: research only. Nothing was downloaded or imported.** Waiting for Nasser's OK (see the end).

What we need: for each of the 604 pages, the 15 lines and the first / last word of each line (plus which lines are a
surah band or a basmala). Our text stays the Tanzil text, word for word. We would only take the line boundaries and map
them onto our `ayah_words` (a diff test over all 6236 ayat).

## The options

| Source | What it is | Licence found | Verdict |
|---|---|---|---|
| **(a) DigitalKhatt** — repo `DigitalKhatt/digitalkhatt-js` (`apps/site-angular/src/app/services/quran_text_madina.ts`, ~1.5 MB; `assets/layouts/madina.json`, 47 MB) | The «New Madina» (KFGQPC 1421H) mushaf typed **line by line, page by page** (surah band, basmala, ayah lines). Its own Unicode text, not Tanzil. | The repo is **MIT** («Copyright (c) 2020–present DigitalKhatt contributors»). The fonts are separate repos under **OFL-1.1** (madinafont, oldmadinafont). Project sponsored by Tarteel AI. | **Best option.** It is published openly, under a clear licence that allows reuse, including commercial. We would use only the line boundaries (page / line / first + last word), never their text. Credit: «توزيع السطور: DigitalKhatt (MIT)». |
| **(b) QUL — Tarteel «Mushaf layouts»** (qul.tarteel.ai) | Ready datasets: `page_number, line_number, line_type (ayah / surah_name / basmallah), is_centered, first_word_id, last_word_id`. Includes «Mushaf Al Madinah V1 (1405H)» and «V2 (1421H)», 604 pages, 15 lines. | QUL's **code** is MIT. **No licence on the data** on the layout pages or in the docs. The only link is Tarteel's general «Terms of use» (tarteel.ai/terms), and its text did not load for us. | **Not without written terms.** It's technically the easiest (the exact format we need), but the rights to the data are not stated. We could ask Tarteel for written permission. |
| **(c) KFGQPC (مجمع الملك فهد)** | The original source of the Madinah page layout. | No official layout dataset found. Their font EULA says the fonts «may not be reproduced, modified without the express written approval» of KFGQPC (third-party copies call it non-commercial). | **No.** No published data, and the terms are restrictive. |
| Quran Foundation API | — | Its terms forbid storage. | **Excluded** by the brief. |

## Notes / risk

- Every one of these layouts comes from the KFGQPC printed mushaf. A line arrangement is closer to a fact than to a creative work, but it is
  not 100 % clear legally. DigitalKhatt has published it openly under MIT for years, with Tarteel's sponsorship. That is the best-documented
  permission we found.
- Their text uses its own encoding (e.g. U+034F joiners). We would not copy it. A one-time script would match each of their lines to our
  Tanzil words (by ayah markers + word counts) and keep only `[page, line, type, first_word_key, last_word_key]`. Lines that don't match
  exactly would fail the diff test, and the import stops.
- Size: 604 × 15 lines ≈ 9 060 rows. About 1 KB per page gzip, or about 0.35 MB once inside the «حمّل المصحف» pack. That is within
  the UPDATE-06 gate.
- Display: each line is justified across the page width (`text-align-last: justify` per line, with kashida where the font allows). The whole
  page scales to the screen width. «قراءة متصلة» stays.

## Recommendation (needs Nasser's OK)

1. Approve **(a) DigitalKhatt (MIT)**. We take only the line boundaries and credit DigitalKhatt on «عن البرنامج» and the Mushaf footer.
2. (optional, safer) We e-mail DigitalKhatt / Tarteel from support@khota.app to confirm that commercial use of the line-break data is fine.
3. Only after the OK: import script + diff test (6236 ayat, every word on exactly one line) + the 15-line renderer + pack version q2.

## Sources

- https://github.com/DigitalKhatt (repo list + licences via the GitHub API)
- https://github.com/DigitalKhatt/digitalkhatt-js (LICENSE = MIT; README)
- https://qul.tarteel.ai/mushaf_layouts · https://qul.tarteel.ai/docs/mushaf-layout · https://github.com/TarteelAI/quranic-universal-library
- https://www.tarteel.ai/terms (did not render)
- https://scancode-licensedb.aboutcode.org/kfgqpc-uthmanic-script-hafs.html · https://fonts.qurancomplex.gov.sa/wp02/en/?p=19
