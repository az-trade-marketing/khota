# UPDATE-03 — «خُطا»: playback fix, public Mushaf, individual learner, reminders, Mushaf fonts, new UI → v1.3.0

Source: Nasser's notes of 2026-11-11/12 (docs/inbox/update-03-ref/NASSER-REQUESTS-2026-11-12.md).
Reference files: docs/inbox/update-03-ref/ (design/*.png + *.html = APPROVED new UI, fonts/, licenses/,
fonts/surah-map.json). Staging only (test.khota.app). Production stays parked. THIS FILE WINS over earlier
specs where different.
Standing rules: additive migrations only, NEVER migrate:fresh / reseed on MySQL, mysqldump before every
migration step, never `artisan optimize`/`config:cache` on staging, protected group «عائلة عادل» untouched by
any seeder/test (automated tests use TEST- clones only), never type Quran text from memory, commit + push per
item («UPDATE-03 Wn: …»), screenshots 360 / 412 / 768 / 1024 / 1440 in both themes under
docs/evidence/update-03/. ORDER: correctness first, big visual change LAST so it cannot hide a regression.
VISUAL ITEMS ARE NEVER DONE FROM A CODE TEST: reproduce → rasterize real output → look → fix → rasterize again →
before/after PNG paths in DECISIONS.md; if still wrong say so in BLOCKED.md.

## W0 — Audit + UPDATE-02-ADD1 check (max ~45 min)
- Back up the DB. Check whether docs/inbox/UPDATE-02-ADD1.md (no raw «419 PAGE EXPIRED» page) was fully done:
  grep git log + code. If not, implement it completely now (with its Playwright proof) before W1.
- Map how the Mushaf player currently sequences ayat (timers / Livewire / new Audio objects) for W1.
- Log findings in DECISIONS.md.

## W1 — BACKGROUND PLAYBACK BUG (Nasser: playback stops after 3–4 ayat when the app is closed/screen off)
Must keep playing until the user stops it, in EVERY Mushaf playback mode (continuous, range, «كرّر واحفظ»,
follow-the-recitation, listening tasks), in browser tab AND installed PWA, screen off or app switched.
Check ALL likely causes:
- Next ayah started from setTimeout / requestAnimationFrame / Livewire round-trip / a NEW Audio() object →
  throttled or blocked in background. FIX: ONE persistent <audio> element for the whole session; advance
  inside its 'ended' handler synchronously (set src + play() immediately, no awaits on network/Livewire);
  next 2 ayat pre-fetched (fetch → blob / SW cache) so the src change is instant.
- Repeat counts, pauses between repetitions and range logic driven by the audio element's own events, not
  timers (a pause = a short silent mp3 segment, not setTimeout).
- Word/ayah highlighting (rAF) fully decoupled: may stop in background and resync on visibilitychange;
  playback never depends on it. Page auto-flip queued and applied on return.
- No Web Audio AudioContext in the playback path (suspends in background).
- Media Session API: metadata (surah, ayah, reciter, artwork = product mark), handlers play / pause /
  previoustrack / nexttrack / seekto, setPositionState → lock-screen + notification controls.
- No wake-lock for audio (screen may turn off).
- Fallback if a device still cuts: server-built continuous range file (ffmpeg concat of the per-ayah mp3s,
  cached per reciter+range+repeat pattern) + timing map for the highlight → one long track.
Proof (BLOCKED.md if any fails): Android emulator/device with screen OFF ≥ 10 min in each mode, PWA installed
and browser tab; Playwright with page hidden (visibilityState emulation) advancing ≥ 30 consecutive ayat;
HANDOVER note: iOS works when added to home screen; disable battery-saver for the browser/PWA if a phone kills it.

## W2 — Mushaf two-page spread bug
The spread shows two cramped pages inside the narrow app column because the switch uses the viewport width,
not the reading area's width. Fix:
- ONE page by default everywhere (phone and desktop).
- Toggle «صفحتين جنب بعض» shown only when the READING AREA itself is ≥ 900 px wide (measure the element with
  ResizeObserver — no container queries on Chrome 80; fall back to single page); choice remembered per user
  (localStorage for guests).
- Spread: odd page right, even page left, each page keeps the single-page font size (never shrink text to
  fit two pages). Screenshots 360 / 1024 / 1440 in both themes.

## W3 — Public Mushaf, open to everyone without login
«المصحف بكل خواصه يظهر» for visitors; everything else stays behind login + permissions.
- Public routes `/mushaf`, `/mushaf/{page}`, `/mushaf/surah/{n}`, `/mushaf/juz/{n}`: full page view, page
  flip/swipe, surah/juz/page navigation, search, reciter choice (verified reciters only), playback with ayah +
  word highlight, «كرّر واحفظ» (all options), speed, follow-the-recitation, day/night, «وضع خفيف», offline
  download per surah (same per-device cap).
- Logged-in only: strength overlay, tasmee, plans, goals, listening tasks, server-side bookmarks/last page.
  Guests: last page + preferences in localStorage (try/catch), no server writes.
- Entry points: login page button «افتح المصحف من غير تسجيل»; public Mushaf header shows «دخول» + product
  name; footer keeps the AZ credit + dedication line.
- Guard rails: long cache headers on audio, per-IP rate limit on audio and page data, no hotlinking
  (Referer/Origin check), signed short-lived audio URLs for guests, owner dashboard shows public Mushaf usage
  (visits, audio GB/day).
- Indexing: staging noindex; production noindex until Nasser decides at go-live.
- Same performance budget (weak phones). Tests: logged-out Playwright run of every Mushaf feature; logged-out
  request to any other route → login redirect; no child data in any public response.

## W4 — Individual learner «حسابي الفردي»
Someone alone (no teacher, no family, no group) can memorise and follow himself with his own model.
Nasser did not answer the open questions → use the defaults: open self sign-up (with limits), minimum age 16
(younger learners are added by a guardian), joining a group later KEEPS the record.
- Self sign-up from public pages («ابدأ لوحدك»): name, mobile, password (+ optional email) → personal group
  of type «فردي» with ONE member who is learner + his own teacher. Rate-limited, honeypot, one account per
  mobile, no SMS/OTP now.
- Everything for himself: prior balance, goals («حدد هدفك»), daily plan, surah map with strength, Mushaf +
  audio + «كرّر واحفظ», «طاعاتي», progress page.
- «سمّع لنفسك»: text hidden (blur) while reciting, reveal ayah by ayah, he taps his own mistakes (same error
  types) → same scoring/strength rules; optional voice recording to replay against the text; entries marked
  «ذاتي» (self-adjust limits don't apply).
- Adult look: garden optional («شكل البستان» on/off), default OFF for individuals → simple progress bars.
- Join a group/teacher later by invite link keeping the whole record (child-record model already supports
  one record across groups); can also leave.
- Privacy: only he sees his data; self-serve export + delete account.

## W5 — Reminder notifications with a distinctive sound
Remind for memorising, review, tasmee, listening tasks, goal deadlines, worship items, teacher messages —
anything that has a time.
- Web Push (VAPID, laravel-notification-channels/webpush) via the existing service worker → browser AND
  installed PWA, even when closed. iOS only when installed to home screen (16.4+).
- Settings per user (and per child for guardians): types, daily reminder time(s), quiet hours (default
  22:00–07:00), max per day; group-manager defaults. Permission asked ONLY after an in-app explanation
  («فعّل التذكير»), never on first load.
- Scheduler every 5 min (queue): send only if the task is still undone; bundle into one reminder; tap opens
  the exact screen.
- Distinctive «خُطا» sound: short original chime (≤ 1.5 s, own/royalty-free, no music, no recitation) +
  in-app banner when the app is open. Outside the app the phone uses its system notification sound (browsers
  don't allow a custom push sound) — set a vibration pattern; explain this in HANDOVER.
- Fallback: in-app reminders list + bell badge. Log every reminder (type, time, clicked) → owner dashboard;
  remove dead subscriptions on 410.
- Tests: Playwright with notifications granted; subscription saved; job sends; quiet hours respected.

## W6 — Fonts: Cairo UI + Mushaf fonts (Digital Khatt + King Fahd Complex ornaments)
Files are in docs/inbox/update-03-ref/fonts/ — never download fonts.
- UI font → **Cairo** everywhere (app, PWA, emails, PDFs, public Mushaf UI), self-hosted from fonts/cairo/
  (arabic + latin, 400/500/600/700, unicode-range split, font-display swap). mPDF: embed Cairo TTF (get it
  via npm @fontsource/cairo or google-fonts repo; keep OFL). Check heights (Cairo is taller) on buttons/cards.
- Ayah text → **Digital Khatt V2** (fonts/digitalkhatt-v2.woff2 + .otf; SIL OFL 1.1 → licenses/OFL-1.1.txt).
  Tested with our Tanzil Uthmani text: renders correctly. Ayah end marker = U+06DD followed by Arabic-Indic
  digits; ۞ U+06DE, ۩ U+06E9 available. Amiri Quran stays as fallback (and in PDFs if Digital Khatt does not
  shape in mPDF — rasterize and check). Verify: glyph coverage of EVERY codepoint in the Tanzil text against
  the font cmap + rasterize 10 sample pages (1, 2, a sajda page, hizb marks, long ayat, page 604) → DECISIONS.md.
- King Fahd Complex fonts (Nasser decided 01:58: use them). Their EULA (licenses/KFGQPC-fonts.txt) allows
  free Use/Copy/Distribute but forbids selling or modifying → ship the ORIGINAL files byte-for-byte (no
  subsetting, no format conversion, no font-tool processing), product stays free, credit «خطوط مجمع الملك فهد
  لطباعة المصحف الشريف» + licence texts on an «عن البرنامج / الحقوق» page with Tanzil, EveryAyah, quran-align,
  Digital Khatt.
  - fonts/surah-header.ttf (QCF_SurahHeader_COLOR, COLR colour band) — at every surah start.
  - fonts/surah-name-color-v4.ttf (QCF_FullSurah_HD_COLOR) — surah title in page header / lists. Chrome shows it
    monochrome (no OpenType-SVG), Safari colour: fine, colour it with the theme.
  - fonts/quran-symbols.woff2 (KFGQPC Arabic Symbols 01): U+F023 calligraphic basmala (surah openings except
    Al-Fatiha [basmala is ayah 1] and At-Tawba [none]), U+F05F «الجزء», U+F07E «الحزب», U+F083 «الربع»,
    U+F084 «الثمن».
  - Mapping surah n → codepoint (same in both surah fonts) = fonts/surah-map.json (verified by rendering:
    1→U+FC45, 22→U+FB51, 67→U+FB94, 114→U+FBEB). Put it in config/quran-fonts.php + a test that all 114
    codes exist in both fonts' cmap.
  - Tanzil's ayah 1 text of each surah starts with the basmala words — when a page shows the QS basmala
    glyph, do NOT render those words twice; the stored text stays verbatim (strip only at render time, and
    only for surahs ≠ 1 and ≠ 9). Add a test.
- Mushaf page layout per design/Mushaf.png: top row = surah name (SN glyph) · الحزب mark + number · الجزء
  mark + number; band at surah start; basmala; ayat in Digital Khatt with ۝ markers; current ayah highlighted,
  current word gold; page number pill; player dock under the page with big controls. Dark mode: keep band +
  basmala legible (light paper card on dark if needed).

## W7 — New UI (APPROVED design, applied LAST) — Nasser: «تصميم احترافي أكتر… أيقونات كبيرة وواضحة… Responsive جدًا على الموبايل والتابلت»
Source of truth: docs/inbox/update-03-ref/design/{Main,Tasmee,Map,Mushaf,Tablet}.png (+ .html for exact
values). Update docs/UI-DESIGN-CONTRACT.md with these tokens/components first, then rebuild screens.
- Colours unchanged: deep #123B2E, green #1E6B47, gold #E3A53A, paper #F4F2EC / page #FFFCF3, text #13261F,
  muted #55645D, warn #8A5A0B on #FBF0DA, danger #A63A12 on #F8E3DA. Font Cairo. RTL. Card radius 20–24,
  buttons radius 14–18.
- Every tap target ≥ 48 px; primary actions 52–64 px tall; icons 26–32 px, always with a text label.
- Phone: bottom nav 5 items (الرئيسية · السور · سمّع [raised round centre button] · المصحف · حسابي); child
  switcher chips at top (guardian/teacher); content scrolls above the fixed nav (nothing hidden behind it).
- Home: «خطة النهارده» hero (progress ring + one big «كمّل الخطة») → 3 task cards (احفظ الجديد / راجع اللي
  حفظته قريب / راجع القديم) each with 56 px icon tile and big «اسمع» / «سمّع» buttons → quick tiles الهدف /
  طاعاتي / التقارير / البستان.
- Tasmee: one ayah card, tap a word to mark an error, error-type chips with counts, live score, three 76 px
  tools (اظهر الآية / اسمع الآية / تراجع), 60 px «السابقة / الآية التالية» footer.
- Surah map: summary stats, filter chips, rows with strength bar + plain words (متين / محتاجة مراجعة / بدأ
  ينساها / لسه); the active surah shows segment bars.
- Tablet (≥ 768): side rail 112 px with big icon+label items; ≥ 1024 two columns (plan | goal + stats + tiles).
  Breakpoints < 600 phone, 600–1023 rail + one column, ≥ 1024 two columns. Chrome 80 safe (no container
  queries, no :has, no CSS nesting).
- Apply the same language to ALL other screens (teacher, group manager, owner, individual learner, public
  Mushaf, login/sign-up) — same components, no new colours. The text in the Tasmee board is a placeholder:
  real ayat always come from the DB.
- PROTOTYPE-ONLY — DO NOT BUILD: sample names/numbers on the boards.

## W8 — Regression + perf
Full suite green; route-crawler per role per group (+ individual + guest); perf-check green (public Mushaf on
a throttled 3G / 4×CPU profile); UPDATE-01/02 features re-checked; protected-group guard test green;
before/after screenshots of every main screen at 360 / 768 / 1024 in both themes.

## W9 — Release
VERSION 1.3.0, CHANGELOG + Arabic «ما الجديد», tag, push. HANDOVER-UPDATE-03.md (Arabic): background playback
(how it was proven + battery-saver note), public Mushaf link, «ابدأ لوحدك», reminders (how to enable on
Android / iPhone, sound note), new fonts + rights page, new UI, «جرب كده» per role. Rewrite RESUME.md,
recreate ALL_DONE.flag.
