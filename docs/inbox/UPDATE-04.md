# UPDATE-04 — «خُطا»: Mushaf screen fixes, word highlight, «ملفي أنا», automatic tasmee, repeat pause, tasmee scope, goals & splitting → v1.4.0

Source: Nasser's notes of 2026-11-12 10:08–10:20 (docs/inbox/update-04-ref/NASSER-REQUESTS-2026-11-12b.md).
Staging only (test.khota.app). Production stays parked. THIS FILE WINS over earlier specs where different.
If UPDATE-03 is not finished yet: finish and release it (v1.3.0) FIRST, then start this file.
Standing rules: additive migrations only, NEVER migrate:fresh / reseed on MySQL, mysqldump before every migration
step, never `artisan optimize`/`config:cache` on staging, protected group «عائلة عادل» untouched by any seeder/test
(automated tests use TEST- clones only — NEVER log in as a real member), never type Quran text from memory, commit +
push per item («UPDATE-04 Wn: …»), screenshots 360 / 412 / 768 / 1024 in both themes under docs/evidence/update-04/.
VISUAL ITEMS ARE NEVER DONE FROM A CODE TEST: reproduce → rasterize real output → look → fix → rasterize again →
before/after PNG paths in DECISIONS.md; if still wrong say so in BLOCKED.md.

## W0 — Real users blocked first: forced password change (UPDATE-03-ADD1)
If docs/inbox/UPDATE-03-ADD1.md exists and is not done, do it now. Otherwise do it from this text: a real member logged
in with the temp password, was sent to «غيّر كلمة السر», and got «كلمة السر الحالية مش صحيحة» with both the temp and a
new password. Find the root cause (normalisation used at login but not on this form? phone auto-capitalisation /
autocorrect / trailing spaces? Arabic digits? wrong guard/user? CSRF after ADD1?). Fix: same normalisation as login,
inputs autocapitalize=off autocorrect=off spellcheck=false, show/hide eye; on the FORCED change screen do not ask for the
current password (the user just proved it). Nasser may have reset that member manually (password changed, force flag
cleared) — do not undo it. Playwright proof on a TEST clone with a mobile viewport.

## W1 — Mushaf screen: compact controls + big-font layout bugs (Nasser 10:08, phone screenshots)
Visual item: rasterize before/after at 360x800 and 412x915, font sizes S/M/L/XL, both themes.
BUGS seen at a larger Mushaf font:
- Text spills OUT of the paper page card (lines continue below the card border on the background); the card must grow / the page must reflow — never overflow, never horizontal scroll.
- Current-ayah highlight is a block with odd edges; the ayah-number marker box sticks out. Use inline highlight (box-decoration-break: clone) that follows the text lines; markers inline-block, same line-height.
- Header cut at the top; a second dark bar peeks under the player; player + bottom nav overlap the text.
LAYOUT (Mushaf gets most of the screen; controls stay visible top and bottom but SMALL):
- Top bar ONE row, 48px: [surah · page ▾] chip (opens a bottom sheet with tabs سورة / جزء / حزب / صفحة + «اذهب لصفحة» field) · small active-child avatar (opens the child switcher sheet; no big child chips on this screen) · icon buttons 40px: «Aa» (font-size popover: − / slider / +, remembered) · eye icon «ثبات الحفظ» (toggle, active state coloured) · «؟». Remove the separate rows of selects / go-to-page / child chips.
- Bottom: mini player ONE row, 56px: reciter avatar (opens reciter sheet) · prev · play/pause 48px · next · repeat · speed; tap the title to expand the full player sheet. Bottom nav compact (56px, labels 11–12px) — or hidden while the mini player is visible, keep the raised «سمّع» reachable from the mini player menu. Nothing overlaps the text: page area = viewport − top bar − mini player − nav, with safe-area insets.
- Tap on the page (not on a word) = immersive mode: hides top bar + nav (mini player stays as a slim 44px bar); tap again to show.
- Font sizes: at default size keep the Madani page (scale to fit width). Above the size where a page line no longer fits, switch automatically to «قراءة متصلة» (reflow: ayat flow continuously, page breaks shown as a thin divider with the page number) — show a small hint the first time. Auto-flip / follow-the-recitation scrolls the current ayah into view in both modes.
- Proof: screenshots of the exact screen Nasser sent (Maryam p.306, Afasy, font XL) before/after in DECISIONS.md.

## W2 — Word highlight + marks + player details (Nasser 10:10)
- WORD HIGHLIGHT NOT WORKING: during playback only the ayah background shows; the current word must turn gold
  (word timings from quran-align for the verified reciters). Check: timings loaded for this reciter? word spans
  exist in the rendered page (Digital Khatt / new layout may have dropped the per-word <span data-w>)? timeupdate
  / rAF loop running after the W1 player rewrite? Resync on visibilitychange. Proof: video/frames of 3 consecutive
  words lighting in order, for 2 reciters, in page mode and in «قراءة متصلة».
- Hizb/quarter marks are drawn as «*» and plain text «الحزب ٣١» / «نصف»: use the agreed marks — ۞ (Digital Khatt
  U+06DE) at the ayah where a rub starts, and the Quran Symbols glyphs (U+F07E الحزب, U+F083 الربع, U+F084 الثمن /
  نصف) small in the page margin/header, not inline words.
- Highlight shape: same note as above (inline highlight following the lines, no rectangular blocks spilling).
- Player avatar shows «٤» instead of the reciter's initial — show the reciter's first letter (or small photo-less
  initial chip) consistently.

## W3 — «كرّر واحفظ»: repetition pause in seconds
- Pause after each repetition (so the learner repeats it himself) chosen in SECONDS: quick chips 0 · 5 · 10 · 20 · 30 s
  + «رقم تاني» (custom 1–120 s), plus «قد طول الآية» (pause = the ayah's own duration ×1 / ×2). Remembered per user
  (and per child). Pause implemented as silent audio in the same <audio> element (W1 rule: no timers), so it also works
  with the screen off. Countdown ring shown on the ayah while pausing.

## W4 — «ملفي أنا»: the guardian / teacher memorises too
- Any adult member (guardian, teacher, group manager, owner) can switch on «احفظ معاهم» → gets their OWN learner
  record (same model as W4 individual learner, record owned by the user, not a child). Shown as a chip «أنا» first
  in the child switcher. Everything available: prior balance, goal, daily plan, map, Mushaf, «كرّر واحفظ», self-tasmee,
  automatic tasmee (below), reminders, progress. Private by default (group manager sees it only if the user shares it
  — toggle «اعرض حفظي في المجموعة»). Adult look (garden off by default).

## W5 — Tasmee scope: chosen ayat or several plan parts together
- Before starting a tasmee (manual, self, or automatic «سمّع بصوتك»): pick the scope — a plan item (e.g. Al-Mulk 1–5),
  a custom range (from ayah … to ayah …, any surah), or COMBINE several items in one session (e.g. 1–5 + 6–10, or new +
  recent review) with checkboxes «سمّع الاتنين مع بعض».
- One continuous session/recording; results are split back per segment: each segment gets its own errors, score and
  strength update, and each plan item is marked done separately; the session summary shows the combined score too.
- Automatic tasmee aligns against the concatenated expected words of all chosen segments (in order) and then splits by
  segment boundaries.

## W6 — Goals editable + per-learner surah splitting
- Goals: «عدّل الهدف» always available (scope, target date, daily amount, days per week, pause/resume, delete) for the
  guardian/teacher (and the adult learner for his own record). Editing recomputes the remaining plan from the learner's
  real position; history/achievement already done is kept; audit logged (old → new, who, when).
- Splitting is PER LEARNER (not global per surah): inside each surah of the goal, «قسّم السورة» lets the responsible
  person (or the adult learner) choose: automatic by daily amount (N ayat / N lines / ½ page / page per day), or manual
  split points by tapping ayat (long ayat may be split at word boundaries as already supported), with quick presets
  («سهل / متوسط / مكثّف»). «أعد التقسيم» any time: re-splits only the NOT-yet-memorised part; already memorised
  segments and their strength history stay untouched (if a new boundary cuts a memorised segment, keep the memorised
  segment as is and start the new split after it).
- Different learners on the same surah can have different splits; the plan, tasmee scopes, map segment bars and
  reports all use the learner's own split. Default for a new learner = automatic from his age band / previous pace.
- Tests: re-split mid-surah keeps memorised segments + strength identical (checksum), plan updates the next day's
  «new» correctly; two children with different splits on Al-Mulk.

## W7 — Automatic tasmee «التسميع الآلي» (record → automatic evaluation → human review)
Phase 1 (this update): record → automatic evaluation → human review.
- Learner (child or adult) taps «سمّع بصوتك», recites from memory (text hidden) for the planned segment; MediaRecorder
  (opus/webm; mp4/aac fallback for iOS) with a level meter; per-ayah or whole segment; max 10 min; uploads in chunks
  (resumable on weak networks).
- Server ASR on OUR server only (no third-party API, children's voices never leave the server):
  tarteel-ai/whisper-base-ar-quran (Apache-2.0, fine-tuned on Quran recitation, eval WER ≈ 5.8 %) via faster-whisper or
  whisper.cpp (CPU, int8), word timestamps on. Queue worker «asr» with concurrency 1–2, per-group daily quota, job
  timeout; measure real-time factor on 209.74.95.30 and log it (if too slow: keep base model, consider a small
  separate GPU box later — owner decision).
- Alignment: normalise both sides (strip tashkeel, unify alef/ya/ta-marbuta/hamza forms, remove Quranic marks) then
  word-level alignment (Needleman–Wunsch / edit distance) of the transcript against the EXPECTED Tanzil words of the
  segment → per word: correct / omitted / substituted / added / repeated; skipped or reordered ayat; long pauses
  (gap > N s from timestamps) and repetitions → «تردد». Map to the existing error types (حفظ / تردد). Tajweed is NOT
  auto-judged (ASR can't do it reliably) → left to the human.
- Score: same scoring rules as manual tasmee → proposed score + confidence; entry marked «آلي». Low confidence (bad
  audio, too short, transcript mostly unmatched) → «محتاج مراجعة» with no score, never a random grade.
- Review screen for teacher / guardian: play the recording, words coloured on the text (tap a word = jump to that
  moment), toggle any word's verdict, add tajweed errors, edit the score freely (this is the human correction Nasser
  asked for; audit logged: auto score, final score, who, when). Notification to the reviewer when an automatic
  tasmee is ready.
- Policy (defaults, Nasser can change per group): the automatic score counts immediately as PROVISIONAL for the plan
  and strength model; the reviewer can correct it within 7 days; after correction the memory model is recomputed
  from the corrected score. Adults' own record: self-review allowed.
- Privacy: guardian consent switch for children's voice recordings; recordings kept 30 days (group setting), then
  deleted, transcripts/verdicts kept; counted in the group storage quota.
- Quality gate: build a small test set (10 clean reciter clips from EveryAyah with known text + 5 clips with deliberate
  omissions/substitutions made by cutting audio) → precision/recall of detected errors logged in DECISIONS.md; tests
  for normalisation + alignment with fixed examples.
Phase 2 (later, not now): live follow-along while reciting (streaming ASR, word turns green as it is heard).

## W8 — Regression + perf
Full suite green; route-crawler per role per group (+ individual, adult «أنا» record, guest); perf-check green (Mushaf on a
throttled 3G / 4×CPU profile, ASR queue does not slow web requests); UPDATE-01/02/03 features re-checked (background
playback screen-off test again after W1/W2/W3); protected-group guard test green.

## W9 — Release
VERSION 1.4.0, CHANGELOG + Arabic «ما الجديد», tag, push. HANDOVER-UPDATE-04.md (Arabic): new Mushaf screen, word
highlight, repeat pause, «ملفي أنا», tasmee scope/combined, goal editing + splitting, automatic tasmee (how to record,
how the reviewer corrects, measured server speed, consent + 30-day deletion), «جرب كده» per role. Rewrite RESUME.md,
recreate ALL_DONE.flag.
