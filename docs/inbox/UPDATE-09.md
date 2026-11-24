# UPDATE-09 — «خُطى» v2: an interface nobody needs explained + the memorisation schedule you can see and edit any time → v1.9.0

## Background (read first)
Nasser 2026-11-23: real users complain they cannot use the app without someone explaining it — how to do a tasmee, how to
split, how to set a goal. «الدنيا صعبة على اللي مش فاهم وده مش صح لبرنامج عام». He also wants the memorisation schedule
(«جداول التحفيظ») visible and editable easily at any time. His words: docs/inbox/update-09-ref/NASSER-REQUESTS-2026-11-24.md.
The approved direction is on the boards in docs/inbox/update-09-ref/design/ (PNG = what it must look like; .html = exact
sizes/colours; ignore the /_blob font URLs there and use the fonts already shipped). Six boards: V2Today, V2Listen, V2Tasmee,
V2Result, V2Schedule, V2EditDay. Screens that are not drawn follow the same language — do not invent a different style.
The test of success is not "features exist" but: a guardian who has never seen the app completes a child's daily
memorisation + tasmee, and changes tomorrow's amount, WITHOUT reading help. Every decision below serves that.

## Standing rules
Staging only (test.khota.app); production parked. Additive migrations only, never migrate:fresh/reseed, mysqldump before
migrations, never artisan optimize/config:cache on staging. Protected group «عائلة عادل» untouched by seeders/tests (TEST clones
only); never touch user #1. Never type Quran text; no AI-written religious text. KFGQPC files byte-for-byte. Secrets only in
/home/nasser/.secrets + .env. The UPDATE-06 performance gate and offline battery are LAW (daily screens work offline, no
polling, budgets hold). Nothing existing is deleted: features move, data stays. Commit + push per item («UPDATE-09 Wn: …»).
Visual items are never done from a code test: rasterize before/after (light + dark, 360 / 412 / 768) next to the board PNG →
paths in DECISIONS.md; if it does not match, say so in BLOCKED.md.

## Design principles (apply to every screen you touch)
1. ONE main action per screen, as one big button (≥ 60 px tall) with a verb («ابدأ», «التالي», «خلّص التسميع», «تمام، احفظ»).
2. Plain Egyptian Arabic. No jargon on the main path: no «مقطع», «تقسيم», «ثبات», «بنود», «حلقة», percentages or decimals.
   Say «من آية ١ لآية ٣», «مراجعة», «إجازة», «ممتاز / كويس / يعيده بكرة».
3. Nothing to configure before the first use; sensible defaults; every choice editable later.
4. Wherever ayat are shown (listen, memorise, tasmee, review), they are shown ON THE MUSHAF PAGE (page header, frame A,
   basmala, page number; today's ayat tinted, the rest dimmed) — never a plain text card. Nasser 20:08: «انت كده خفيت المصحف».
5. Advanced tools still exist, one level down («وضع المحفظ», account / «المزيد»), never on the main path.
6. Tap targets ≥ 48 px, Cairo, existing colour tokens, RTL, light + dark.

## W0 — Baseline (no code changes)
Playwright scripts on TEST clones, 412 px, for (a) guardian with one child, (b) guardian-teacher with three, (c) teacher with
a sub-group, (d) individual adult, (e) child account: count taps + screens from login to «tasmee saved» and to «tomorrow's
amount changed». Record in docs/evidence/update-09/baseline.md. These same scripts are the acceptance test in W6.

## W1 — New shell + «النهارده» (board V2Today)
- Bottom nav = exactly three: «النهارده» · «الجدول» · «المصحف». Account icon top-start opens «حسابي والمزيد» (surah map,
  التسميعات, reports/evaluations, medals & certificates, طاعاتي, reminders, groups/admin, settings, help, legal).
  Back button + reachable home/Mushaf everywhere stay (UPDATE-08 W0).
- «النهارده» per learner (child chips on top; «أنا» for an adult record): ONE hero card «حفظ <الاسم> النهارده — سورة … من آية …
  لآية …» with ONE button «ابدأ» and the hint «١. اسمع ← ٢. احفظ ← ٣. سمّع»; under it the review card with «راجع»; a one-line
  «إمبارح: … · كويس»; a help line «مش عارف تبدأ منين؟ دوس ابدأ…». If today is done: a calm «خلّص النهارده ✓ — بكرة: …» state.
  If there is no plan yet: the hero is «نعمل خطة ليوسف؟» → the 3-question plan screen (UPDATE-07 W3).
- Teacher with many children: the same screen as a list of small hero rows (name, today's part, «ابدأ»), searchable; sub-group
  filter chips. Child account: same hero in the kid look, «ابدأ» only.

## W2 — Guided session on the Mushaf page (boards V2Listen, V2Tasmee, V2Result)
«ابدأ» opens a 3-step session with a step bar (١ اسمع · ٢ احفظ · ٣ سمّع), a close button, a «المصحف» button (opens the full Mushaf
at that page) and «؟».
- Step 1 «اسمع»: Mushaf page with today's ayat tinted; audio plays with the current ayah stronger tint + word highlight; repeat
  chips «مرة · ٣ مرات · ٧ مرات» (uses the existing «كرّر واحفظ» engine + background-playback rules); button «سمعت كفاية — التالي».
- Step 2 «احفظ» (not drawn — same layout): the same page; a big toggle «خبّي الكلام» hides today's ayat word-by-word / ayah-by-ayah
  («جرّب تقول من غير ما تبص», tap to peek); button «حفظت — التالي».
- Step 3 «سمّع»: title «<الاسم> يسمّع وإنت متابع» + «لو غلط في كلمة، المسها. بس كده.»; tap a word = marks it (red tint), tap again =
  unmark; counter «غلطة»; «شيل آخر علامة»; button «خلّص التسميع». No error types, no score input here.
  Alternative entry on the same step for a learner alone / child account: «سمّع بصوتك» (existing recording + automatic evaluation).
- Result: «برافو يا <الاسم>!» + summary + ONE question «إيه رأيك في حفظه؟» with three big choices ممتاز / كويس / يعيده بكرة,
  pre-selected from the marks (0 → ممتاز, 1–2 per ~3 ayat → كويس, more → يعيده بكرة; put the thresholds in config and DECISIONS),
  editable; «بكرة إن شاء الله: …»; button «تمام، احفظ». Mapping to the existing model: ممتاز / كويس / يعيده = quality bands that feed
  the same score + memory-strength + plan logic (document the numeric mapping); «يعيده بكرة» re-schedules the same part tomorrow
  and shifts the rest.
- «وضع المحفظ» (settings switch; default ON for teachers/group managers, OFF for guardians/individuals/children): shows the
  existing detailed tasmee (error types, numeric score, adjustment) inside step 3 and the numeric score on the result.
- Review («راجع») uses the same session with steps «اسمع · سمّع» only. Every step works offline (outbox).

## W3 — «الجدول»: the schedule you can see and edit any time (boards V2Schedule, V2EditDay)
- Week list for the selected learner: each day row = day + date, «حفظ: …», «مراجعة: …», state (✓ done · «النهارده» · future with an
  edit icon · «إجازة»). ‹ › to move between weeks, «الشهر» toggle = compact month grid (dots: done / today / off) that opens the week.
  Banner «ماشي كده هيخلّص <الهدف> يوم <التاريخ>» + percentage; «غيّر الخطة» opens the 3-question plan pre-filled.
- Tap any day from today onward → bottom sheet: «− / +» for «لحد آية …» (shows the count; long ayat stay whole unless split
  manually), and three actions «أجّله ليوم» · «خليه إجازة» · «مراجعة بس»; «بدّل السورة» inside «المزيد» of the sheet; note «باقي الأيام
  هتتظبط لوحدها، واللي اتحفظ مش هيتغيّر»; button «احفظ التعديل». All following days re-flow automatically (reuse the per-learner
  split engine; memorised parts never change); the finish date in the banner updates immediately. Undo toast for 10 s.
- Past days: read-only detail (what was done, result, link to the tasmee). Teacher: the same schedule per child + «طبّق على
  المجموعة الفرعية» for holidays. Printable/shareable week («اطبع الجدول» → PDF, WhatsApp share text).
- Works offline (edits queued in the outbox); audit of every edit (who, when, before → after).

## W4 — First run, in-context help, and where the old screens went
- First run after sign-up / first login: «ضيف طفل» (or «أنا») → the 3-question plan → lands on «النهارده» with the hero ready. No tour
  carousel. Existing users see a one-time card «شكل جديد أسهل» with «وريني» (10-second walk-through of the three tabs) / «تمام».
- «؟» on every v2 screen = a short sheet: 2–3 lines + a tiny looping illustration of the one gesture that matters there
  (CSS/SVG, no video, no network). Help texts are UI copy, not religious content.
- Move, do not delete: surah map, التسميعات list, reports, monthly evaluation, medals/certificates, worship log, highlights tool,
  reminders, group/owner admin → under «حسابي والمزيد» with clear icons + search. Deep links and old URLs keep working (redirect).
- Copy pass on the main path: replace every jargon term per principle 2; keep a glossary in docs/ui-copy.md.

## W5 — Audio sizes + server audio cache (found 2026-11-16)
Audio streams from everyayah.com/data/$folder/$name; storage/app/audio-cache holds server-built continuous tracks (.mp3 + .json),
393 MB after a few days, no cap.
- Measure exact sizes (HEAD Content-Length, throttled, stored in a table) per reciter × quality: whole Quran, per juz, per surah.
  Show the size before any download («جزء عمّ — العفاسي ≈ 45 م.ب») and on the owner usage page; table in HANDOVER.
- audio-cache policy: size cap (default 2 GB, owner setting), LRU eviction by last access, nightly cleanup, counters on the owner
  usage dashboard. Check whether lower-bitrate folders exist for Minshawy murattal and Abdul Basit mujawwad; if not, document it.

## W6 — Acceptance: usability scripts + regression
- Re-run the W0 scripts on the new UI. Targets: guardian reaches «tasmee saved» in ≤ 6 taps from the home screen with no screen
  that has more than one primary button; «change tomorrow's amount» in ≤ 4 taps from any tab; no jargon term on the main path
  (grep the rendered text against the glossary's banned list). Before/after table in HANDOVER.
- Full suite, route crawlers for every role (old URLs redirect), perf gate + offline battery (session + schedule edit offline →
  sync), background playback, word highlight, push panel, child account, e-mail.

## W7 — Release
VERSION 1.9.0, CHANGELOG + «ما الجديد» (short, with pictures of the three tabs), tag, push. HANDOVER-UPDATE-09.md (Arabic): the
new path step by step with screenshots, where each old screen moved, «وضع المحفظ», the schedule editing, the numbers before/after,
audio sizes table, what still needs Nasser. Rewrite RESUME.md, recreate ALL_DONE.flag.
