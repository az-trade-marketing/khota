# DECISIONS.md — autonomous choices (what + why)

- 2026-11-10 D001: State files created at kickoff; checklist mirrors BUILD-PLAN item IDs, plus a per-phase ACC line.
- 2026-11-10 D002 (P0.1): staging vhost docRoot → $VH_ROOT/app/public (backup vhost.conf.bak-*); `context /` adds nosniff, SAMEORIGIN, Referrer-Policy. X-Robots-Tag is NOT set in the vhost because CLAUDE.md §10 requires the login page to be indexable — it is added by a Laravel middleware on every response except /login (conflict with DEPLOYMENT-BOOTSTRAP §2 resolved in favour of CLAUDE.md).
- 2026-11-10 D003 (P0.2): khota.app zone existed in the PowerDNS DB but pdns answered REFUSED (stale zone cache) → `pdns_control rediscover/purge`. NS records changed ns1/ns2.khota.app → ns1/ns2.az-eg.online, SOA primary ns1.az-eg.online; removed the `www` CNAME that conflicted with the `www` A record. Backup of records: /tmp/pdns-records-backup-202611101655.sql. `dig NS khota.app @8.8.8.8` = ns1/ns2.az-eg.online; test.khota.app resolves publicly.
- 2026-11-10 D004 (P0.7): Let's Encrypt issued for test.khota.app and khota.app via CyberPanel CLI (no commercial cert in Uploads/khota/ssl → effective TLS floor Android 7.1.1+, to be stated in HANDOVER). Auto-renew is CyberPanel's; no retry cron needed.
- 2026-11-10 D005 (P0.3): Laravel 12 pinned (`laravel/laravel:^12`) although the default skeleton is now 13 — CLAUDE.md §2 fixes 12; keeps Livewire 3 / spatie compatibility.
- 2026-11-10 D006: scripts/az-auto-claude.sh was edited on disk by Nasser (sources ~/.secrets/claude-oauth.env) — kept as-is and committed.
- 2026-11-10 D007: App timezone Africa/Cairo (stored timestamps are Cairo local). Laravel 12.71, Livewire 3.8 bundled through Vite (inject_assets=false) so it is transpiled to chrome80; guest pages ship zero JS.
- 2026-11-10 D008: Tailwind 3.4 preflight emits `[hidden]:where(...)`, dropped by Chrome < 88 → PostCSS step rewrites it to `[hidden]`. Stylelint ignores `extended-system-fonts` + `css-resize` (fallback-only). Flex+gap is enforced by a Pest grep gate (StaticGuardsTest) since doiuse cannot see it.
- 2026-11-10 D009: UI font subset to Arabic+Latin basic with all OT features: 400 = 51 KB, 600 = 56 KB woff2 (budget 70). Amiri Quran 1.003 woff2 62 KB (unsubset). TTFs in resources/fonts for mPDF.
- 2026-11-10 D010 (Q1): The URL in QURAN-DATA.md downloads Tanzil's default plain text WITHOUT pause marks, but the same doc's word rules (mark-only tokens attached to words, has_waqf for suggested splits) and the quran-align token mapping require the pause-mark tokens. Imported Tanzil's official option `marks=true&sajdah=true&rub=true` instead — verified byte-identical to the plain file except for added standalone mark tokens. Both files + sha256 in database/quran/SOURCE.md.
- 2026-11-10 D011 (Q1): Basmala prefix: 110 surahs start ayah 1 with exactly the 1:1 string; surahs 95 and 97 start with a variant carrying an extra shadda on the ba. Detection compares the letter skeleton (marks stripped) of the first 4 tokens with 1:1; the stored text is untouched, `ayat.text_offset` records where the ayah proper starts; the header line shows the 1:1 basmala.
- 2026-11-10 D012 (M1/M4): Segments are materialised for all 114 surahs on first map open (~650 rows/child, one bulk insert) so tiles count the whole Quran like the prototype. Re-segmentation: any overlapped old segment not memorised → new segment `none`; otherwise copy the weakest overlapped segment's (status, stability, quality, last_reviewed_at, memorised_at). Old rows soft-deleted; their segment_reviews stay as history.
- 2026-11-10 D013 (M3): The prototype's «مين بيحدد» pills are real: child.prefs.seg_owner = teacher|parent (default teacher if the child has a halaqa, else parent). Anyone with `teach` may switch it; only the owner role (or admin) may change plans/splits — every change audited (who, role, old→new).
- 2026-11-10 D014 (M5): Surah view renders in 3-page chunks (IntersectionObserver + «باقي السورة» fallback) so Al-Baqarah stays inside the HTML/DOM budget (9.7 KB gzip, 243 nodes). Ayah tap uses one delegated listener (no per-ayah handlers). Ayah marker ﴿n﴾ per the prototype.
- 2026-11-10 D015 (M1b): Suggested cuts: n = round(words / ayah_part_words) parts; each ideal boundary snaps to the nearest waqf word within half a part, else the ideal word; min part enforced.
- 2026-11-10 D016 (T1): Segment state machine: a not-yet-memorised segment becomes `memorised` on its first review with score ≥ 6 (stability 3, no multiplier); a score < 6 leaves it `learning` (stability 2, strength shown, never متين). Late (offline) reviews are inserted in time order and the segment is replayed.
- 2026-11-10 D017 (T1b): An error on a split-ayah part without a picked word is stored with word_no = the part's first word, so every error maps to exactly one part segment.
- 2026-11-10 D018 (T2): Offline queue = IndexedDB + `online` event + flush on page load (service-worker Background Sync is added with the PWA shell in N4). Server idempotency by recitations.offline_uuid (unique).
- 2026-11-10 D019 (T3): Backward direction = Al-Fatiha first, then An-Nas → Al-Baqarah. "New" starts after the furthest memorised segment in that order; amount = active goal daily pace else age band pages/month ÷ working days × 10.3 ayat/page, capped by daily_new_ayat_cap.
- 2026-11-10 D020 (T4): days_left and the forecast both count today as a working day; actual pace needs ≥ 7 days since the first memorisation (else «لسه بدري نتوقع»); words of split-ayah parts count proportionally as ayat.
- 2026-11-10 D021 (E2): commitment for halaqa children = attended (present/late/excused) ÷ sessions actually held (distinct dates with attendance marked) in the month; retention replays segment_reviews up to the period end; the segment set at period end = rows replaced after the period (if the surah was re-segmented later) else current rows.
- 2026-11-10 D022 (E3): Prototype peer strip draws dots with left=(v−50)×2 % but lays the 50/75/100 labels RTL (100 on the left) — contradictory. The strip and its labels are rendered LTR so 50 is left and 100 right, matching the dots.
- 2026-11-10 D023 (AU1): Measured on the quran-align data: segment token indices never exceed the PLAIN (no pause-mark) token count of 2719/2719 ayat whose count differs → quran-align tokens = plain Tanzil tokens. Our ayah_words map 1:1 to plain tokens (pause marks are attached), and quran-align's text has no basmala prefix (2:1 = 1 token, 67:1 = 9) → word_no = token + 1 exactly. This replaces the token_from/token_to mapping in AUDIO.md §3 (which assumed marks are tokens). Basmala highlight on ayah 1 = before the first timed word (if the audio includes it).
- 2026-11-10 D024 (AU1): Loudness normalisation is per PACK: integrated loudness (EBU R128) measured on 30 evenly spaced ayat → one gain to -16 LUFS + alimiter at -1.5 dBTP; both bitrates encoded from one decode. Per-file single-pass loudnorm measured ~40× slower (≈6 h per reciter on this 4-core box) and changes gain between consecutive ayat, which is audible in repeat mode.
- 2026-11-10 D025 (N6c) Performance pass — throttled profile (CPU 6×, 400 kbps / 400 ms RTT, 360×640, cold, SW blocked), `node scripts/perf-check.mjs`: 18/18 screens GREEN. Typical mobile screen: HTML 4–11 KB, CSS 4.8 KB, JS 65 KB (Livewire+Alpine+player+offline), UI font 54 KB (Amiri Quran 61 KB only on Mushaf/tasmee/split), 6–8 requests, DOM 126–488 (Mushaf Baqarah 309), TTFB 74–209 ms.
  Lighthouse mobile performance (simulated): login 100 · map 95 (was 88 — row handlers delegated, TBT 460→250 ms) · mushaf 91 · tasmee 94 · plan 97 · parent home 98 · garden 99. Evidence: docs/evidence/perf/*.json.
  Chromium 80 build not obtainable on this server → compatibility relies on the lint gates (eslint-plugin-compat, stylelint, flex-gap grep) + chrome80 transpile; HANDOVER asks Nasser to test on a real old phone.
- 2026-11-10 D026 (final): Lighthouse mobile (final run) login 99 · map 96 · mushaf 97 · tasmee 92 · plan 97 · parent home 99 · garden 95. Perf gate 18/18 GREEN. Audio acceptance: Husary, Al-Mulk, 20/20 sampled words underlined within ±150 ms, ayah highlight follows, no console errors (scripts/e2e-audio.mjs). Remaining reciter packs keep importing in the background (hourly locked cron resumes; removes itself when all 6 are imported).

## UPDATE-01 (2026-11-11) — «this file wins» (docs/inbox/UPDATE-01.md)
- U01-W0 Audit. Tree clean at start (snapshot commit). Touch points:
  - W2/W3/W5 player: resources/js/player.js (Alpine factory `khotaPlayer()` rendered by components/player.blade.php inside layouts app/kid);
    resources/js/queue.js; offline-audio.js; AudioController (manifest, file, log); AudioImporter; scripts/audio-*.sh.
    ROOT CAUSE of the reciter mix: `init()` attaches `ended`/`timeupdate`/`error` listeners to the ONE module-level <audio> and a
    window `khota-play` listener. `wire:navigate` (bottom nav) swaps the body → Alpine re-inits the layout → a 2nd/3rd instance adds
    its own listeners to the same element; old instances keep their queues/timers alive → on `ended` both advance → ayat alternate between
    reciters. Also `reciter()` awaits a fetch with no cancellation, and `later()` timers survive a settings change. Fix = module singleton
    controller + session token (W2).
  - Ajmi import report: 033050.mp3 and 074040.mp3 are corrupt at the source (ffmpeg "two consecutive MPEG frames") → 6234/6236 → those two
    ayat always fail → «تعذر تشغيل الآية». Husary: 15 ayat lack word timings (validation) — not a playback error.
  - W4 Mushaf: app/Livewire/App/Mushaf.php (+ Kid\Mushaf) with surah mode (3-page chunks) and page mode → contradiction: UPDATE-01
    removes the continuous surah view; page view becomes the only mode (surah list = jump to first page).
  - W6 goals: Livewire App\Plan (modal) — `teach` permission only → contradiction: UPDATE-01 lets ANY guardian set a goal (this file wins).
  - W7 new tables + garden/evaluation hooks (EvaluationService weights: new optional component key `worship`, weight 0).
  - W8/W9 identity + rename: components/wordmark, ManifestController, Pdf::footerHtml, layouts, config/help.php, HANDOVER texts, seeders,
    APP_NAME in .env; icons in public/icons. 33 files contain «خُطا/خطا».
  - W10 footer: components/az-footer + Pdf::footerHtml + kid/guest/admin/app layouts.
  - W11 theme: tailwind.config.js colours are hex → convert to CSS variables; inline hex in views (strength colours, level colours) reviewed.
  - W12 screens: surah-map / surah-card, plan, tasmee (app/tasmee.blade.php + tasmee.js), parent home, garden.
- U01-W1: all 27 demo accounts (owner untouched) + child PINs rotated by `php artisan khota:demo-accounts --rotate` (new command; hashed in DB, plain only in ACCOUNTS-STAGING.txt chmod 600, gitignored); remember-me tokens reset.
  (all existing staging sessions were logged out: 393 session keys removed)
- U01-W11 Theme: every UI token is a CSS variable (`rgb(var(--c-x) / <alpha>)`); «تلقائي» (default) uses prefers-color-scheme, نهاري/ليلي set `data-theme` (user pref + cookie `khota_theme` + localStorage, rendered server-side → no flash). +1.06 KB CSS gzip (budget 3 KB).
  Contradictions resolved: `bg-white`/`text-paper` were double-use → new tokens `surface` (cards) and `on-deep` (text on primary); `deep` as TEXT/outline → new `accent` (light = deep, dark #6FCF9F); text on the constant gold → `on-gold` (#123B2E both themes).
  Dark deep = #1D5E43 instead of the spec's starting point #2E7D5B (white text on #2E7D5B = 4.61, header subtitle 3.04 ✗); dark red-soft #2A1510. `python3 scripts/contrast.py` (all pairs ≥ 4.5:1):
  light: ink/paper 14.54 · ink/surface 15.85 · muted/surface 6.24 · on-deep/deep 11.39 · accent/surface 12.42 · quran/page 15.58 · gold-ink/gold-soft 5.24 · red/surface 6.20 · green/surface 6.46 · red/red-soft 5.12 · head-sub/deep 9.25 · on-gold/gold 5.74
  dark:  ink/paper 15.23 · ink/surface 13.73 · muted/surface 7.53 · on-deep/deep 7.09 · accent/surface 8.48 · quran/page 13.46 · gold-ink/gold-soft 7.66 · red/surface 4.51 · green/surface 5.77 · red/red-soft 4.87 · head-sub/deep 4.67 · on-gold/gold 5.74
  Strength colours by lightness (dark) 0.058 / 0.245 / 0.327 / 0.435 — distinct. Light keeps the approved prototype colours (green/red differ by hue; every cell also has a text label). PDFs/prints always light.

## 2026-11-11 — UPDATE-01 W12 UX simplification (audit → fixes → evidence)
Audit at 360 px (teacher / parent / child screens) against the W12 rules, with the fix for each:
  1. Jargon («مقطع», «قوة الحفظ», «مراجعة قريبة/بعيدة») → one glossary (config/glossary.php): «جزء من السورة», «ثبات الحفظ» (+ one-line explanation on the map), «ربط اللي اتحفظ قريب», «مراجعة قديمة». Emoji in labels removed (icons always have text).
  2. Plan was 3 lists with no sense of progress → 3 numbered checklist cards («١ احفظ الجديد · ٢ راجع اللي حفظته قريب · ٣ راجع القديم»), each with what + how much + ≈minutes and «اسمع»/«سمّع»; a card ticks itself when a tasmee of that kind is saved today; progress ring «خلصت ٢ من ٣». Child view: the same checklist with pictures (inline SVG: seed / watering / tree), 20–24 px text, ✓ when done.
  3. Surah map: legend in words always visible; default filter = juz of today's «new» item; server-side surah search; «محتاج مراجعة النهارده» strip (3 weakest parts); surah tap → bottom sheet with big «سمّع · اسمع · افتح في المصحف»; segmentation + word split moved under «تقسيم السورة» (progressive disclosure). Empty state when nothing is memorised → «افتح خطة النهارده».
  4. Tasmee was one long form (range + kind + ayat + adjust + notes at once) → guided 4-step bar «١ مين؟ · ٢ هيسمّع إيه؟ · ٣ اسمع وعلّم الأخطاء · ٤ النتيجة والحفظ». Without a surah param it is pre-filled from today's plan (new → near → far) and opens at step 3; step 2 is a summary with «غيّر». Step 3: 24 px ayah blocks, first-time hint (localStorage), sticky 3-column error buttons with icon + word, visible «تراجع», draft auto-saved per child+range (12 h, restored with «ابدأ من الأول»). Step 4: 48 px score + grade, §5.6 stepper + reasons, notes, «حفظ» → success with «سمّع اللي بعده» (next plan item) and «رجوع للخطة». Note: the JS method `step()` (score stepper) already existed, so the wizard state is `st`.
  5. Touch targets: x-pill / x-btn and every interactive element in teacher/parent/child views raised to ≥ 48 px (36/40/44 → 48; w-10/w-11 icon buttons → w-12); body text 16 px (body default + main copy text-base).
  6. «؟» help on every main screen (map, Mushaf, tasmee, plan, evaluation, «طاعاتي», parent home) via <x-help>; the help page shows the 2–4 lines + a small WebP picture of the screen (public/img/help, 4–7 KB each, lazy).
  7. First-time tour per role (admin 4, teacher 4, parent 4, child 3 steps; config/help.php `tours`), «تخطّي» on every step; done/skipped → user pref `tour_<role>` (POST /prefs/tour/{role}) + localStorage (child shared device). Playwright scripts pre-set the localStorage flag (shot.mjs `--tour` shows it).
  8. Empty states now say what to do next (+ button where one exists): map, plan (no goal), notifications, home recordings, listening tasks, review queue.
  Kept as-is (documented): admin desktop pages keep their dense tables (W12 targets teacher/parent/child); the Mushaf keeps zoom/overlay buttons in the header (each labelled).
Tap counts from each role's home screen (acceptance «≤ 3 taps»):
  | Task | Teacher (home = map of first child) | Parent (home = «أولادي») |
  | Set a goal | menu (1) → «حدد هدف» (2) → wizard | «حدد هدف» on the child card (1) → wizard |
  | Today's plan | menu (1) → «خطة النهارده» (2) | «خطة النهارده» on the card (1) |
  | Record a tasmee | «تسميع» bottom nav (1) — already filled from the plan; errors, then «خلص» + «حفظ» | card → map (1) → «تسميع» (2) |
  | Open the Mushaf at a surah | tap the surah (1) → «افتح في المصحف» (2) | card → map (1) → surah (2) → «افتح في المصحف» (3) |
  Child: «خطتي» bottom nav (1); «اسمع» on any plan item (2).
Evidence: docs/evidence/update-01/ (tasmee-step3/4, kid-plan, tour-teacher, tour-parent-dark, map-after-48, help-tasmee; 360 + 1440, light + dark).
- 2026-11-11: storage/framework (compiled views, laravel-excel temp exports) + storage/app/pdf-test.pdf were tracked since the scaffold (Laravel's storage .gitignore files were missing). Untracked (files kept on disk), standard .gitignore files restored. History still contains them. CORRECTION (W13): the GitHub repo/deploy key were added by Nasser and history up to 8f0db36 had already been pushed, so these blobs ARE on the private GitHub repo. Scan of all 87 historical laravel-excel blobs: only column headers, test/demo names (يوسف/عمر/سارة) and the fake test number 01012345678 — no real child/parent data → no history rewrite (it would be a force-push on a shared remote; Nasser's call if ever wanted).

## 2026-11-11 — UPDATE-01 W2 acceptance: reciter-mixing e2e (scripts/e2e-player.mjs husary ajmi, Chromium 390px, real staging audio)
Every play is logged from the singleton player's `playing` event (window.khotaPlayLog: reciter slug from the actually-playing src + surah:ayah). 'bad' = a play from the wrong reciter (or, for 1b, an ayah repeated after each=1). Result: 8/8 scenarios, 0 bad plays.
```
PASS  1 nasser scenario (map, A pause×3 → B plain)     plays 3  bad 0  ajmi:112:1 ajmi:112:2 ajmi:112:3
PASS  1b each=1 applied                                plays 3  bad 0  
PASS  2 switch during repeat pause                     plays 2  bad 0  ajmi:112:1 ajmi:112:1
PASS  3 switch during a slow fetch                     plays 2  bad 0  ajmi:113:1 ajmi:113:2
PASS  4 ten rapid switches (last = A)                  plays 3  bad 0  husary:114:1 husary:114:2 husary:114:3
PASS  5 navigation map→mushaf→map while playing        plays 4  bad 0  ajmi:114:2 ajmi:114:3 ajmi:114:4 ajmi:114:5
PASS  5b one queue (ayat strictly follow 1..6 cycles)  plays 4  bad 0  2,3,4,5
PASS  6 two tabs: tab 1 stopped                        plays 0  bad 0   paused=true
```
Scenario 2 runs with each=2: after the switch the new reciter restarts the current ayah, so ajmi:112:1 plays twice as configured. Scenario 6: a second tab starting playback pauses the first via BroadcastChannel (0 plays from tab 1 afterwards).
Exact order of Nasser's report (A = Ajmi with pause + ×3 → B = Husary plain), same suite, same day:
```
PASS  1 nasser scenario (map, A pause×3 → B plain)     plays 3  bad 0  husary:112:1 husary:112:2 husary:112:3
PASS  1b each=1 applied                                plays 3  bad 0  
PASS  2 switch during repeat pause                     plays 2  bad 0  husary:112:1 husary:112:1
PASS  3 switch during a slow fetch                     plays 2  bad 0  husary:113:1 husary:113:2
PASS  4 ten rapid switches (last = A)                  plays 3  bad 0  ajmi:114:1 ajmi:114:2 ajmi:114:3
PASS  5 navigation map→mushaf→map while playing        plays 4  bad 0  husary:114:2 husary:114:3 husary:114:4 husary:114:5
PASS  5b one queue (ayat strictly follow 1..6 cycles)  plays 4  bad 0  2,3,4,5
PASS  6 two tabs: tab 1 stopped                        plays 0  bad 0   paused=true
```

## 2026-11-11 — UPDATE-01 W4 acceptance: follow-the-recitation (scripts/e2e-follow.mjs, Yusuf from 60, Husary ×2 speed)
Checked every 300 ms that the playing ayah is in the DOM and inside the viewport. Page changes 242 (12:60) → 243 (12:64) → 244 (12:70); 12:78 visible on p.244 while playing. 'transientMisses' = one sample during the Livewire page swap (≤ 300 ms); 0 sustained misses (the 03:15 bug = sustained).
```
{"width":360,"scheme":"dark","reciter":"husary","speed":2,"screenshots":{"12:60":242,"12:64":243,"12:78":244},"pageChanges":[{"k":"12:60","page":242},{"k":"12:64","page":null},{"k":"12:64","page":243},{"k":"12:70","page":244}],"transientMisses":1,"sustainedMisses":0,"result":"PASS"}
{"width":1440,"scheme":"light","reciter":"husary","speed":2,"screenshots":{"12:60":242,"12:64":243,"12:78":244},"pageChanges":[{"k":"12:60","page":242},{"k":"12:64","page":243},{"k":"12:70","page":244}],"transientMisses":0,"sustainedMisses":0,"result":"PASS"}
{"width":1440,"scheme":"dark","reciter":"husary","speed":2,"screenshots":{"12:60":242,"12:64":243,"12:78":244},"pageChanges":[{"k":"12:60","page":242},{"k":"12:64","page":null},{"k":"12:64","page":243},{"k":"12:70","page":244}],"transientMisses":1,"sustainedMisses":0,"result":"PASS"}
{"width":360,"scheme":"light","screenshots":{"12:60":242,"12:64":243,"12:78":244},"transientMisses":1,"sustainedMisses":0,"result":"PASS"}
```
Screenshots: docs/evidence/update-01/follow-yusuf-{start,boundary,ayah78}-{light,dark}-{360,1440}.png

## 2026-11-11 — UPDATE-01 W3 acceptance: integrity + resilience
- Deliberate deletion: removed husary/std/108002.mp3 (sha256 50606db6…a44107) → `php artisan quran:audio-verify husary --repair` (06:12→06:51) reported `husary: repairing 1 · 108:2: repaired from Husary_64kbps · 6236 / 6236 ok (100%)`; the re-transcoded file is byte-identical to the backup (same sha256). A first attempt was killed by the tool time limit mid-probe (file stayed missing ~20 min on staging); re-run completed.
- Resilience e2e (scripts/e2e-audio-resilience.mjs husary 97, Slow 3G 400 ms / 400 kbps): injected 97:2 → 403, 97:3 → 500, 97:4 → no answer (25 s stall timeout); played 97:1…97:5 in order, visibleErrors [] → PASS.
- Verifier fix: when the source's ffprobe (header-based) duration disagrees, the source is fully decoded before declaring a mismatch (VBR / mislabelled-bitrate sources: ajmi 37:20 header 6.24 s vs real 7.81 s; afasy 59:14 is 192 kbps in a "128kbps" folder). The earlier "broken" rows for those two were false positives from the old code.
- Repairs from the source's alternate folder (ketaballah.net, same reciter): ajmi 33:50, 74:40 (corrupt), 29:29, 34:29, 37:20 (truncated at the primary source); afasy 59:14 re-fetched.

## 2026-11-11 — UPDATE-01 W13 release checks (v1.1.0)
- Pest 90/90, node tests 4/4, eslint + stylelint clean, perf gate GREEN (18 screens, 360 px, 3G-ish, CPU ×4).
- Grown screens vs v1.0.0 (gzip, all still far inside the binding budget): JS +0.9–1.3 KB everywhere (player singleton, tour, help); CSS 4.9 → 5.7 KB (theme variables); HTML biggest growth kid-garden 6.7 → 10.2 KB (deeds card), kid-mushaf 9.1 → 12.9 KB and mushaf-page562 11.5 → 14.8 KB (page header/footer, follow button) — budget 40 KB; DOM max 659 (map) — budget 1,200 (1,800 Mushaf).
- One perf run showed kid-garden TTFB 412 ms while two audio-verify jobs were running; the next two runs 200 ms → treated as load noise.
- stylelint `plugin/no-unsupported-browser-features` flagged `:root:not([data-theme='light'])` (W11) as a :not() selector list: it is one simple selector (CSS3, Chrome 1+) → justified inline disable. It had been failing since W11 (missed then; caught here).
- Also missed earlier, caught at release: compiled views + Excel temp exports were tracked in git since the scaffold (fixed in 010634c, see above).

## 2026-11-11 — HOTFIX-01 (v1.1.1): demo accounts "can't log in" after UPDATE-01 W1 rotation — ROOT CAUSE
**Ruled out (with evidence, no passwords printed):**
- Rotation command: NOT double hashing / wrong column. `password` is set raw and hashed once by the `hashed` cast; every one of the 28 file credentials matched its DB bcrypt hash (`Hash::check` = true for all 27 users + CH-0001 PIN).
- Lockouts / rate limit: no account was locked (`locked_until` null everywhere; admin had 2 failed attempts, supervisor 1 — from Nasser's phone at 13:04–13:06); no limiter keys pending.
- Forced password change: `must_change_password=false` for all demo users; no TOTP.
- Phone normaliser / session / cookie on https: a curl login with the file credentials returned 302 → /admin with a valid secure session.
**Root cause:** the server rejected what was *typed*, not what was stored. Nasser logs in from an Android phone (access log UA "Android 10; K"). The login form normalised the mobile field (`Ar::toWestern`) and the child PIN, but the password field was compared byte-for-byte: no Arabic-Indic → Western digit mapping, no trim (Laravel's TrimStrings deliberately skips `password`), no removal of bidi/zero-width marks that come along when copying from RTL text. The W1 passwords (`Str::password(12)`) made this worse: 12 mixed-case chars with digits and look-alikes (l/I/1, O/0) that had to be read off a phone screen and typed on an Arabic keyboard, where the digit row sends ٠–٩. Result: the correct password, entered on the phone, never matched.
**Fix:**
- `App\Support\Credential::normalize()` (Arabic/Persian digits → Western, strip bidi/zero-width marks, trim). Login tries the raw input first (backward compatible with any existing password), then the normalised form. Invite set-password and change-password store the normalised form, so the same rule holds both ways.
- Login inputs: `autocapitalize="none" autocorrect="off" spellcheck="false"`.
- `khota:demo-accounts --rotate`: 10-char lowercase + digits without look-alikes (no 0 o 1 l i), ≥1 letter + ≥1 digit; the password is the LAST field on each line (nothing extra copied after it); DB updates + file write in one transaction, written to a 0600 temp file and renamed atomically.
- Re-rotated (28 credentials), failed_logins/locked_until reset, no limiter keys pending; LSWS restarted (opcache).
**Proof:** `node scripts/e2e-login-all.mjs` (Playwright, real https form, Android 390 px context) → 32/32 PASS: all 28 accounts (admin 1, supervisor 1, teacher 3, parent 22, child CH-0001 code+PIN) + admin/supervisor typed with Arabic-Indic digits and with a trailing space. Evidence: docs/evidence/hotfix-01/login-all.json (no passwords). Pest 93/93 (3 new LoginTest cases).

## 2026-11-11 — UPDATE-02 W0 audit (for W1)
- Backup: storage/backups/pre-update02-w0-*.sql.gz (6.3 MB) via new `scripts/predump.sh <label>` (used before every migration step from now on).
- Access today: `ChildPolicy` is relation-based. Guardian sees linked children (after consent); `family_teacher=true` on the link grants teach (tasmee, plans/splits, goals, listening tasks); any guardian may set goals and record deeds. HomeController sends `parent` → «أولادي» (/parent). `Gate::before` passes **owner AND admin** → the demo admin (shared demo password) would see real children by URL and in lists ⇒ W1 needs an isolation scope before any real child exists.
- Child creation exists only for admins (`children.manage`); no self-service flow → W1 adds «+ أضف طفل» for members.
- Plan «new» = after the furthest memorised segment along the child's direction → prior balance makes «يكمّل من مكانه» automatic. Near review = segments with `memorised_at` in the last 7 days → prior segments MUST be excluded (else a whole juz floods ربط).
- Achievement (`pagesMemorised`) and pace (`actualPace`) count only `segment_reviews.first_memorised` → prior balance writes NO segment_reviews ⇒ never counted as achievement/pace; goal «remaining» reads segment status ⇒ prior counts there (as required). Retention reads segment strength ⇒ prior counts (required).
- Badges (`Garden::awardBadges` first_surah/surah/juz) read segment status ⇒ must ignore prior segments.
- Resegmentation (`weakestOverlap`) must carry the prior flag.
- Decision: W1 members = role `parent` + `family_teacher=true` on every child they add (= «ولي أمر محفظ»: guardian + teacher actions for their own children). Not the `teacher` role: today that role means «halaqa teacher» and routes to the halaqa app. W2 replaces this with per-group roles.

## 2026-11-11 — UPDATE-02 W1 (six real accounts first) — DONE
- `khota:onboard-group --file=…` (idempotent): user per MEMBER (role `parent` + family_teacher on every child they add = «ولي أمر محفظ»), `onboard_group` + `protected=true`, temp password hashed (normalised), `must_change_password`, `temp_password_expires_at` = +14 d (login refuses an expired never-used temp password). Re-run: never-used accounts get the temp password re-issued; used accounts are never touched. Refuses to take over an existing non-group account. Prints counts only. Real run: 6 members, 6 protected, 6 forced-change, temp pw verified by hash (no automated login on the real accounts).
- Isolation before W2: `OnboardScope` on Child + User, viewer resolved lazily (`App\Support\Viewer`, re-entrancy guard) so it also applies during route-model binding. Owner sees all; members see only their group (and ChildPolicy limits them to their own children); everyone else (demo Dar incl. its admin/supervisor) never sees onboard rows (404). Login, kid login, child-code generation and mobile-duplicate checks are explicitly unscoped. Kid sessions clear the viewer.
  Bug caught by the protected-seeder test: `Child::nextCode()` ran through the scope → duplicate CH codes; fixed (unscoped).
- Protected guard: `Protection::guard()` — all seeders extend `GuardedSeeder` (blind to onboard rows + any write to a protected Child/User throws); rotation command filters + guards; recording purge skips protected children. Test runs EVERY seeder (incl. 3-month demo history) and asserts the protected snapshot is byte-identical (group `slow`, ~200 s).
- Prior balance: `PriorBalanceService` + «حافظ إيه قبل كده؟» (quick picks = whole juz 30/29/28, per-juz toggles, search, «جزء منها» من/لحد آية, per-surah level, bulk level). Levels متين q .9/30 d · محتاج مراجعة .75/7 d · ضعيف .6/3 d, last_reviewed_at = entry. A partial range forces a segment boundary (size mode → manual starts = even split of each side; audited). Writes NO segment_reviews ⇒ no achievement/pace; excluded from near review and memorising badges; counts for retention, far review and goal remaining. Real history always wins (memorised-by-recitation or already-reviewed segments are never overwritten/reset). Flag survives resegmenting. Shown on the surah card («رصيد سابق») and in history.
  Note: initial strengths are 0.94 / 0.85 / 0.76 → all three start in the «متين» colour band (≥ 0.75); «محتاج مراجعة» drops below 0.75 after ~3 days, «ضعيف» within hours — as the spec numbers imply.
- «+ أضف طفل»: name, age (→ birth date = today − age − 6 months, `prefs.birth_approx`) or birth date, gender, relation, privacy consent (consent row) → code + PIN shown once (masked in evidence) + wa.me → prior balance → plan with «حدد هدف» auto-opened (`?goal=1`).
- Export/import: `khota:export-group {group} [--out] [--protected]`, `khota:import-group {file} [--commit]` (dry-run default; all-or-nothing; ids remapped; refs by natural key; outside users by mobile/email else → owner; refuses existing member mobiles; child code collision → new code + warning). Nightly 03:40 `--protected` → storage/backups/groups (keep 14). Round-trip test (export → purge → dry-run → commit ⇒ identical shape).
- Proof: Pest Update02W1Test 10 tests; Playwright `scripts/e2e-onboard-w1.mjs` on 3 throw-away clones (TEST-W1; purge with `--purge=TEST-W1`) → 38/38 PASS (temp login incl. Arabic digits, forced change, add child, PIN/wa.me, prior, goal, plan from المرسلات, map tag, tasmee, deeds, cross-member 403, demo child 404, /admin 403, demo admin cannot see the group). Evidence docs/evidence/update-02/w1-*.png + w1-e2e.json.
- UX fix after looking at the screenshot: the prior list was 8,600 px tall after «جزء عمّ» → one line per picked surah with a tap-to-cycle level chip + «الكل» row; unpicked surahs only on search / «اعرض كل السور» (3,100 px).
