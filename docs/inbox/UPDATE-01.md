# UPDATE-01 — «خُطا» (Khota) — Nasser's first UAT batch → release v1.1.0

Source: Nasser's notes of 2026-11-11 (verbatim in docs/inbox/update-01-ref/NASSER-REQUESTS-2026-11-11.md).
Everything in CLAUDE.md, docs/*.md and the performance budget still applies; where this file differs,
THIS FILE WINS. Staging only — production (khota.app) stays parked; do NOT run deploy-live.
Rules for the whole update: additive migrations only, never migrate:fresh on MySQL, never touch rows
Nasser created, never `artisan optimize`/`config:cache` on staging, mysqldump before risky steps,
commit + push after every item («UPDATE-01 Wn: …»), verify every visual item by screenshots (360 and
1440, both themes once W11 exists) saved under docs/evidence/update-01/.
Order is deliberate: correctness first, global look/feel last. Do not reorder.

## W0 — Audit (before any change)
Read the current implementation of: the audio player + queue, audio import/serving, Mushaf view, goals,
footer/layout, PWA manifest, theme tokens, plan/surah-map/tasmee screens. List in DECISIONS.md every
place an item below touches and any contradiction with earlier behaviour; resolve as «this file wins».
Also ask the server: `git status --short | wc -l` = 0 before starting (snapshot-commit if not).

## W1 — Rotate staging demo passwords
The staging demo passwords were pasted in a chat. Regenerate ALL demo account passwords and the child
PINs via the existing idempotent accounts command (hashed, never in git/logs), rewrite
ACCOUNTS-STAGING.txt (chmod 600, gitignored). Avoid trivial PINs (no 0000/1234/runs/repeats).
Do not touch the owner account.

## W2 — CRITICAL: reciters mixing during playback (do this before anything else in the player)
Nasser's report: CRITICAL BUG (do FIRST): playback from the surah-map page mixes reciters. Repro by Nasser:
   start with Ajmi + repeat-pause + repeat ×3, then switch to Husary with no pause / no repeat →
   both play interleaved (one ayah Ajmi, next ayah Husary). Must be impossible under any condition
   (slow network, lag, cache, double taps, page navigation). Any change (reciter, repeat, pause,
   speed, range) must apply IMMEDIATELY at the current ayah.
   Spec:
   - ONE player instance app-wide (persisted across Livewire navigation; never one per component/page).
   - Playback session token: every settings change / new range / stop increments `sessionId`;
     the old queue is cancelled synchronously: pause + clear `src`, clear ALL timers (pause/repeat/
     sleep/word-highlight), abort in-flight fetches (AbortController), drop preloaded elements,
     detach listeners. Every async callback (ended, canplay, timeout, fetch resolve, SW response)
     checks `token === sessionId` before acting, else no-op.
   - Before every play(): assert the source URL belongs to the CURRENT reciter + current item; mismatch
     → discard and rebuild, never play.
   - Instant apply: on change, rebuild queue from the CURRENT ayah (repeat counters reset for the new
     settings), start within 300 ms; UI shows the new reciter immediately.
   - Cache keys include reciter slug + quality; never serve one reciter's file for another.
   - Other tabs/windows: BroadcastChannel — starting playback in one tab stops it in all others.
   - Debounce rapid toggles (last one wins), never queue two sessions.
   - Tests (Playwright, real browser, throttled "Slow 3G" + randomly delayed audio responses):
     the exact Nasser scenario; switching reciter during a repeat-pause; during a fetch; 10 rapid
     switches; navigating surah map → Mushaf → back while playing; two tabs. Assert via a
     played-items log: after a switch at time T, 0 items from the old reciter/settings start after T.
     Show the log in DECISIONS.md.

## W3 — «تعذر تشغيل الآية …»: audio integrity + player resilience
BUG: «تعذر تشغيل الآية …» appears at times. Every ayah of every reciter must be guaranteed playable.
   A) Server-side integrity (root cause first — report findings in DECISIONS.md):
      - `quran:audio-verify {reciter?}`: for every reciter × 6236 ayat × both qualities check: file
        exists, size > 0, ffprobe decodes, duration within ±5 % of the source, sha256 = stored. Report
        per reciter/surah. `--repair` re-downloads + re-transcodes ONLY the broken/missing ones (same
        EveryAyah folder), then re-verifies. Run it now for all 6, then nightly + after every import.
      - A reciter is selectable only when 100 % verified; until then it shows «جاري التجهيز ٨٧٪» and is
        disabled (no partial playback). Admin «مكتبة التلاوات» shows verified %, broken list, last check.
      - Check the serving path too: signed URL lifetime ≥ 12 h and refreshed by the player before
        expiry, HTTP Range/206 works through OpenLiteSpeed for both qualities, correct Content-Type,
        no 403 for the site user (file ownership/ACL on the shared audio store).
   B) Player resilience (replaces the old «skip after one retry» rule in AUDIO.md §4):
      - Buffering is NOT an error: show «جاري التحميل…» for up to 25 s on slow networks.
      - On error: retry 3× with backoff (1 s, 3 s, 6 s); on 403 refresh the signed URL; on the 2nd
        failure fall back to the other quality; only after all attempts show the message, with a
        «حاول تاني» button — never silently skip ayat in repeat/tasmee/plan modes.
      - Preload the next ayah's file in the background (respect «وضع خفيف»: preload only 1).
      - Before starting a range, one request checks that all its files are verified (server endpoint).
      - Log every final failure to the server (reciter, surah:ayah, quality, error code, network type)
        → admin report, so real problems are visible.
   C) Tests: verify command green for all 6 reciters (paste the summary in DECISIONS.md); Playwright on
      Slow-3G + injected 403/timeouts/500 plays a full surah with 0 user-visible errors; a deliberately
      deleted file is detected by verify and fixed by --repair.
   No exact example was given: reproduce with each reciter on slow networks and on files that were still importing.

## W4 — Mushaf = real pages + follow the recitation
Mushaf tab must behave like a real Mushaf — PAGES, not an endless scroll.
   - Default and only reading mode = Madani page view (604 pages, page of each ayah from `ayat.page`).
     Reaching the end of a page / «باقي السورة» / audio moving on → FLIP to the next page; never append
     the next ayat below. (Remove the continuous surah view; the surah list stays as navigation that
     jumps to the surah's first page.)
   - Each page shows exactly its own ayat (same ayat per page as the printed Madani Mushaf), the surah
     banner + basmala where a surah starts on that page, a header with the surah name(s) and juz on that
     page, hizb/quarter marker where it starts, and the page number (Arabic-Indic) at the bottom.
   - Navigation: swipe in Mushaf direction (RTL: next page = finger moves left→right), ‹ › buttons,
     page-number field «اذهب لصفحة», juz/surah jump, last page remembered per user. Keyboard ←/→ on desktop.
     On screens ≥ 1024 px show a two-page spread (odd page on the right, even on the left).
   - Fit: font size auto-fits so a page fits the screen; user can enlarge (then the page scrolls
     vertically inside itself, still never merging with the next page).
   - Audio/repeat/tasmee/strength overlay all follow the page: playback auto-flips to the page of the
     current ayah; tapping an ayah keeps working as before.
   - FOLLOW-THE-RECITATION (Nasser repro 03:15: playing Yusuf reached ayah 78 while the screen stayed
     on ayah 69 — must never happen): while audio plays, the view always shows the current ayah —
     flip to its page the moment playback crosses a page boundary, and scroll it into view inside an
     enlarged page. If the user flips away manually during playback, follow pauses and a floating
     button «ارجع للآية اللي بتتقري» appears; tapping it (or starting a new range) resumes follow.
     Same rule in the surah-map and plan players. Test: play Yusuf from ayah 60 → screenshots prove
     the page changed at the boundary and ayah 78 is visible while it plays.
   - Performance: only the current page (two on desktop) in the DOM; adjacent pages' data prefetched
     (text only); swipe handler in plain JS (no library).
   - Honest limit to state in HANDOVER: ayat per page and page numbers match the Madani Mushaf, but the
     exact LINE breaks (15 lines) need a licensed per-word layout dataset we don't have — lines wrap
     naturally.
   - Tests: 604 pages; page 1 = Al-Fatiha 1–7; page 2 starts at Al-Baqarah 1; every page's ayat =
     ayat.page; flipping from the last ayah of a page lands on the next page; audio across a page
     boundary flips automatically; screenshots 360 + 1440 (spread) in both themes.

## W5 — Playing word highlight = coloured fill
Word highlight during playback: the current word gets a COLOURED BACKGROUND (fill), not only an underline.
Spec: the current word gets a rounded background fill (light theme: #F6D98A at full opacity with text
unchanged; dark theme: #6B5420) + keep a 2 px ornament underline; transition ≤ 120 ms; the playing
AYAH keeps its lighter tint so word and ayah are distinguishable. Contrast ≥ 4.5:1 for the word text
on the fill in both themes. Works in Mushaf pages, surah-map player and tasmee review.

## W6 — Goal setting that anyone can find
UX: Nasser, logged in as the parent, could not find how to set WHAT the child must memorise and
    IN HOW LONG. Make goal-setting obvious and simple:
    - On every child card (parent home), child page (teacher) and child header: a primary button
      «حدد هدف» (or «عدّل الهدف» when one exists). Empty goal state on the card says
      «لسه مفيش هدف — حدد هدف عشان نتابع يوسف» with the button.
    - 3-step wizard in plain Arabic:
      1) «يحفظ إيه؟» — quick picks (جزء عمّ، جزء تبارك، جزء قد سمع، القرآن كله) + «سور معيّنة» (from–to
         surah picker) + «أجزاء» (juz picker) + «يكمّل من مكانه لحد…».
      2) «في قد إيه؟» — either an end date or a duration (أسابيع / شهور) + memorising days per week
         (default = halaqa days or 5).
      3) Summary before saving: «يعني حوالي ٣ آيات في اليوم (≈ نص صفحة)، يخلص يوم ١٥ رمضان» + warning
         if the pace is above the age-band default («الهدف ده أسرع من المعتاد لسنه»), then «احفظ الهدف».
    - Who may set: admin, the halaqa teacher, and ANY guardian of the child (family-mode or not).
      One active goal per child; when a goal already exists, saving a new one asks to replace it and
      notifies the other side (teacher ↔ parent). History of past goals kept.
    - After saving: the goal card (progress, daily pace, forecast, status) and the daily plan update
      immediately.
    - First-login hint for parents: a one-time tip pointing at «حدد هدف».
    - Test: as parent «أحمد محمد» set «جزء تبارك في ٣ شهور» for مريم (non-family-mode) and يوسف; as the
      teacher see it and get the notification; screenshots at 360.

## W7 — «طاعاتي» (daily worship & good deeds) — NEW FEATURE
Daily worship & good-deeds tracker with points, encouragement and evaluation «طاعاتي».
   - Daily checklist per child: 5 prayers (each separately; options: on time / late / missed),
     morning adhkar, evening adhkar, sleep adhkar, Quran wird (linked to the app's daily plan),
     sunnah prayers, and admin-defined good deeds (بر الوالدين، صدقة، مساعدة في البيت…).
   - Admin editor for the items: name, icon, points, min age (e.g. prayers counted from age 7),
     active days, category; per-child enable/disable by parent.
   - Who records: DEFAULT child ticks from his garden screen; parent confirms (one tap «تأكيد»)
     — confirmed items count fully, unconfirmed count half until confirmed (week closes Friday night).
     Parent can also record directly. Teacher sees, does not record.
   - Points → garden (water/seeds), streaks per item, weekly + monthly badges, encouraging messages
     (self-comparison only: «أحسن من الأسبوع اللي فات»). No leaderboard for children, no shaming
     texts, a missed day never removes earned points.
   - Evaluation: weekly «تقييم الطاعات» card (percent of applicable items) for child/parent/teacher;
     monthly evaluation gets an OPTIONAL component «العبادات والطاعات» with weight 0 by default
     (admin can enable).
   - Privacy: worship data visible only to the child, his guardians, his teacher, admin.
   - Labels only (e.g. «أذكار الصباح»); no adhkar/hadith text shipped. Optional text per item may
     be added by admin WITH a source and reviewer approval — the agent/AI writes no religious text.
   - DECIDED (Nasser approved all 3 defaults, 02:42): child ticks + parent confirms (unconfirmed = half
     points until confirmed); optional monthly-evaluation component with weight 0 by default; prayer
     items count from age 7.

## W8 — «هوية البرنامج» (owner only)
Product identity page for the OWNER only: «هوية البرنامج» — product name (Arabic + Latin), logo
   upload (SVG or PNG ≥ 512 px; validated, stored on public disk), primary colour. From the logo
   auto-generate favicon (32/16), apple-touch-icon 180, PWA icons 192 + 512 + maskable 512 (padded,
   background = primary colour), cache-busted. Used in: header, login, PWA manifest + splash, PDFs,
   weekly report page. Falls back to the current text wordmark when no logo. The Dar's own name/logo
   (admin settings) stays separate and shows beside it. The AZ credit + dedication lines are NOT editable here.

## W9 — Rename «خُطى» → «خُطا»
RENAME the product Arabic name «خُطى» → «خُطا» EVERYWHERE (UI, login, PWA manifest name/short_name,
   page titles, PDFs, HANDOVER/help texts, seeders, tagline «خُطا — حفظ القرآن خطوة بخطوة»).
   Latin name «Khota» and domain khota.app unchanged. grep the whole repo for «خُطى» and «خطى» → 0 left.

## W10 — Dedication line (web + PDF)
Footer dedication on EVERY page, directly under the AZ credit line:
   «صدقة جارية على روح المرحوم / عادل أحمد عبد الوهاب، نسألكم الدعاء له بالرحمة والمغفرة»
   (Nasser wrote «نسئلكم» — using the correct spelling «نسألكم» unless he says otherwise.)
   ALSO on every PDF (reports, certificates, attendance sheets, quick guides): one line in the mPDF
   footer under the AZ credit line. Verify by rasterising a PDF (Arabic shaping + not clipped).
   Same rule as the AZ credit: fixed text, not editable/hideable from admin.
Exact text (copy, do not retype): صدقة جارية على روح المرحوم / عادل أحمد عبد الوهاب، نسألكم الدعاء له بالرحمة والمغفرة
Place: its own line directly under «تصميم وتنفيذ AZ For Trade & Marketing · az-eg.net» on every web page,
the login page, the PWA About screen, the weekly report public page, and every PDF footer.
Muted colour, same size as the AZ line, wraps nicely at 360 px.

## W11 — Day / night mode
Day / night mode for the whole app (teacher, parent, child, admin, Mushaf, player, garden).
   - Choice per user: «تلقائي» (follows the device, DEFAULT) · «نهاري» · «ليلي»; toggle in the header
     menu + profile settings; saved on the user (server) and mirrored in localStorage + a cookie so the
     first paint is already correct (inline 1-line script in <head>, no flash of the wrong theme).
   - Implementation: CSS custom properties for every UI-contract token, a `[data-theme=dark]` set;
     Tailwind colours read the variables; no extra library; works on Chrome 80 (prefers-color-scheme
     is supported). Budget: ≤ 3 KB extra CSS gzip.
   - Dark palette (starting point, keep the identity): bg #0F1A16, surface #17241F, raised #1E2E28,
     text #E8EFEA, muted #A7B5AD, line #2A3A33, deep→ #2E7D5B for primary buttons, gold #E3A53A,
     red #E0603A, green #3FAE7A, sand (not memorised) #3A4741. Every text/background pair ≥ 4.5:1 and
     the four strength colours stay distinguishable by lightness too — verify with a contrast script,
     numbers in DECISIONS.md.
   - Mushaf at night: page #14201B, text #EDE6D3, ayah markers #C9A24D, strength tints at low opacity,
     playing-word highlight still clearly visible (item 1).
   - PDFs and printed pages ALWAYS light. Charts/garden/icons switch colours via variables.
   - Screenshots of every main screen in both modes at 360 and 1440 in docs/evidence/.

## W12 — UX simplification (plans, surah map, tasmee, everywhere)
UX SIMPLIFICATION — «أي حد يفهمها بسهولة», especially plans, surah map, tasmee. Start with an AUDIT
    item: screenshot every teacher/parent/child screen at 360, list confusing spots in DECISIONS.md
    against the rules below, fix, re-screenshot before/after.
    General rules (all roles):
    - Plain Egyptian-friendly Arabic labels, no jargon. Replace/explain: «مقطع» → «جزء من السورة»,
      «قوة الحفظ» → «ثبات الحفظ» with a one-line explanation, «مراجعة بعيدة/قريبة» → «مراجعة قديمة /
      ربط اللي اتحفظ قريب». Keep ONE glossary file for all UI terms and use it everywhere.
    - One clear primary button per screen («ابدأ», «سمّع», «احفظ»); secondary actions in a «المزيد» menu.
    - Icons always with text labels; touch targets ≥ 48 px; body text ≥ 16 px.
    - Progressive disclosure: advanced settings (segment size, manual split, repeat options) behind
      «إعدادات» links, not on the main view.
    - Empty states that tell the user what to do next, with the button.
    - «؟» help sheet on each main screen (2–3 sentences + small picture) and a 3–4 step first-time tour
      per role (skippable, never shown again once done).
    Plans («خطة النهارده»):
    - A checklist of 3 big cards in order: «١ احفظ الجديد» · «٢ راجع اللي حفظته قريب» · «٣ راجع القديم»;
      each says exactly what and how much («سورة الملك من آية ١ لـ ٥ — حوالي ١٠ دقايق») with buttons
      «اسمع» and «سمّع»; a card ticks itself when its tasmee is saved; a day-progress ring on top
      («خلصت ٢ من ٣»). Child view: the same with pictures and bigger text.
    Surah map:
    - Legend always visible at the top in words («أخضر = حافظها كويس، أصفر = محتاج مراجعة، أحمر = بدأ
      ينساها، رمادي = لسه»). Default filter = the child's current juz. Search by surah name.
    - Top strip «محتاج مراجعة النهارده» with the 3 weakest parts.
    - Tap a surah → bottom sheet with big actions: «سمّع» · «اسمع» · «افتح في المصحف»; segmentation and
      word-split moved under «تقسيم السورة» inside that sheet.
    Tasmee:
    - Guided flow with a step bar: «١ مين؟» (pre-selected child) → «٢ هيسمّع إيه؟» (pre-filled from
      today's plan, change with a simple picker) → «٣ اسمع وعلّم الأخطاء» → «٤ النتيجة والحفظ».
    - Step 3: big ayah blocks, first-time inline hint «اضغط على الآية اللي فيها غلطة، وبعدين اختار نوع
      الغلطة»; error buttons with icon + word; visible «تراجع»; draft auto-saved.
    - Step 4: score + grade in big text, the adjust stepper (§5.6), «حفظ» → success screen with
      «سمّع اللي بعده» and «رجوع للخطة».
    Acceptance: a written walkthrough per role in HANDOVER-UPDATE-01 where each main task (set a goal,
    do today's plan, record a tasmee, open the Mushaf at a surah) takes ≤ 3 taps from the home screen —
    count the taps in DECISIONS.md. Performance budget still binding.

## W13 — Release
- Full test suite green; perf-check green (budgets unchanged; note any screen that grew).
- VERSION → 1.1.0, CHANGELOG + Arabic «ما الجديد» (short, plain), tag v1.1.0, push.
- HANDOVER-UPDATE-01.md in Egyptian Arabic: what changed per item, a «جرب كده» script per role that
  covers W2 (exact repro), W3, W4 (Yusuf from ayah 60), W6, W7, W11, W12, where the new passwords are,
  open items. Then rewrite RESUME.md and recreate ALL_DONE.flag.
