# UPDATE-05 — «خُطا»: plan marked by the user, guardian-as-teacher, tasmee list & review, push fix, one-page Mushaf → v1.5.0

Source: Nasser's notes of 2026-11-12 14:38–16:27 (docs/inbox/update-05-ref/NASSER-REQUESTS-2026-11-12c.md).
Staging only (test.khota.app). Production stays parked. THIS FILE WINS over earlier specs where different.
Standing rules: additive migrations only, NEVER migrate:fresh / reseed on MySQL, mysqldump before every migration
step, never `artisan optimize`/`config:cache` on staging, protected group «عائلة عادل» untouched by any seeder/test
(automated tests use TEST- clones only — NEVER log in as a real member), never type Quran text from memory, commit +
push per item («UPDATE-05 Wn: …»), screenshots 360 / 412 / 768 in both themes under docs/evidence/update-05/.
VISUAL ITEMS ARE NEVER DONE FROM A CODE TEST: reproduce → rasterize real output → look → fix → rasterize again →
before/after PNG paths in DECISIONS.md; if still wrong say so in BLOCKED.md.

## W0 — Push notifications: no permission prompt at all on a real Android phone in Chrome (Nasser 16:27) — BUG
«الاشعارات مش بتنزل اصلا ولا بيتطلب ليها حتى صلاحيه على الموبايل لو فاتح من المتصفح».
Check ALL: the «فعّل التذكير» button really calls Notification.requestPermission() DIRECTLY inside the tap handler
(no await/Livewire round-trip before it — Chrome drops prompts not tied to a user gesture); service worker registered
with scope «/» and active before subscribe; pushManager.subscribe with the correct VAPID public key (urlBase64→Uint8Array);
subscription POST saved for the right user; permission already «denied»/quiet-UI (Chrome shows only a small bell in the
address bar) → detect and show Arabic steps to allow it (🔒 → الأذونات → الإشعارات → سماح); not shown in iOS Safari
unless installed (explain). Feature-detect and show the reason instead of silently doing nothing.
- Add «حالة التذكير على الجهاز ده» panel in 🔔 settings: service worker ✓/✗, permission (allowed/blocked/not asked),
  subscribed ✓/✗, last push received time, buttons «فعّل» / «جرّب دلوقتي» / «اعمل اشتراك من جديد».
- Proof on a REAL device is required: if no device, write exact numbered steps for Nasser in HANDOVER and keep it in
  BLOCKED — but the button must at least produce the browser prompt in Playwright (headed Chromium, permission
  'prompt') and a subscription row.

## W1 — Plan items complete by TIME instead of by the user's action — BUG (Nasser 14:38, screenshot: Yusuf 2/3 done,
«احفظ الجديد» and «راجع اللي حفظته قريب» show «خلص ✓» although nothing was done)
Nasser: «الخطة بتعدي اعتمادا على الوقت المتوقع حتى لو ماعملتش الخطوات وده غلط، الصح ان المستخدم يعلم انه عمل كل خطوة بنفسه».
- Remove ANY time-based / estimated-duration / timer / page-visit / audio-played-long-enough auto-completion of plan items.
- A plan item becomes done ONLY by an explicit action of the learner or the responsible adult:
  · a big «علّمت إنها خلصت ✓» button on each task card (and in the task screen), with a short confirm for children
    («حفظت فعلًا؟») ; or
  · saving a tasmee (manual / self / automatic reviewed-or-provisional) that covers that item → marks it done and links
    the tasmee.
  Listening only («اسمع») never completes an item by itself.
- «رجّع» (undo) the same day; every mark logged (who, when, how: button / tasmee) and shown on the card («علّمها أحمد ١:٢٠ م»).
- Guardian/teacher can mark for a child; a child account marks for itself; the progress ring counts only marked items.
- Data repair: find plan items completed with no user action (no mark, no tasmee) — backup first, list them per group
  in DECISIONS.md (counts), set them back to «لسه» for today and keep past days but flag them «اتعلّمت تلقائي (قديم)»
  in history; NEVER touch recitation records or the memory-strength history. Protected group «عائلة عادل»: same repair
  is allowed (it fixes wrong data) but only on plan-item status, with the backup.
- Tests: open the plan, wait past the estimated minutes, play audio → item stays «لسه»; button → done; tasmee → done;
  undo → back; ring and reports agree.

## W2 — Guardian as the child's teacher when there is no teacher (Nasser 15:30)
«ولي الأمر ممكن يبقى ليه صلاحيات يتابع ويسجل ويقيّم ملفات ابنه (لو ملهوش محفظ) لانه ممكن يبقى هو المسؤول عن تحفيظ ابنه».
- Rule: if a child has NO teacher assigned (in the active group), the child's guardian(s) automatically get FULL teacher
  rights on that child: plans, goals, splitting, manual tasmee + scoring, reviewing automatic tasmee, evaluations,
  listening tasks, reports, prior balance — everything a teacher can do for that child. Shown on the child page as
  «أنت المحفظ» chip.
- Also a manual switch per child for the group manager / guardian: «ولي الأمر هو المحفظ» (on even when a teacher
  exists → both have rights; audit shows who did what).
- When a teacher is assigned later: guardian keeps follow-up + review rights (Nasser 10:13 rule), the teacher becomes
  responsible; nothing recorded by the guardian is lost.
- In «عائلة عادل» every member is guardian-teacher of own children — verify they all have these rights (TEST clones).
- Fix the staging demo where «أحمد» (guardian only) could not review his children's automatic tasmee.
- Policy tests per role × (teacher assigned / not assigned / guardian-is-teacher switch) for every child action; route
  crawler: no 403 on any child screen for such a guardian.

## W3 — Nasser cannot find where to review a tasmee / see its evaluation (14:42) — make it obvious
(The 13:45 request may not have been built — check and finish it.)
- After «خلصت»: waiting screen «بيتحلل… حوالي N ثانية» with progress → result opens automatically; if he leaves,
  push + in-app notification «نتيجة التسميع جاهزة» deep-linking to it.
- «التسميعات» entry visible everywhere it is expected: home tile «التسميعات» with a badge «محتاج مراجعة (n)», a tab on
  the learner/child page, and a link in the bottom-nav «سمّع» screen header («تسميعاتي السابقة»). List shows every
  session (manual / self / automatic): date, learner, parts, score, status chip (بيتحلل / جاهز للمراجعة / اتراجع /
  فشل التحليل + «حاول تاني»). Tap → result/review screen (recording player, coloured words, tap word = jump, edit
  verdicts, tajweed, free score, «اعتمد التقييم»).
- Reviewer inbox for teacher/guardian/group manager: «محتاج مراجعة» filtered list.
- Add the path to the in-app help «؟» on the tasmee screens. Proof: Playwright on a TEST clone of a guardian-teacher:
  record → wait → result opens → find it again from home tile and from the child page → review → approved.
- HANDOVER-UPDATE-04 says the only way in is the notification «تسميع آلي جاهز», and that when the guardian is not the
  child's teacher «المحفظ يراجع». Nasser's rule (10:13): the TEACHER OR THE GUARDIAN can correct the automatic score.
  → Both the child's guardian(s) and teacher(s) see and can review it (audit shows who); whoever reviews first sets
  the final score, the other can still adjust within the 7 days (logged). Without a push permission there must still
  be a way in → the «التسميعات» list above is mandatory.

## W4 — Mushaf: ONE page at a time + proper justification (Nasser 14:40, screenshot Yusuf p.244)
«تنسيق الشكل مش صح وعامل صفحتين في نفس الصفحة فوق بعض المفروض يبقو واحده».
- Now pages are stacked vertically in one long scroll (page card, «صفحة n» divider, next page card…). Required: the
  Mushaf shows ONE page per screen, like a real mushaf; next/previous page by horizontal swipe (RTL: swipe right =
  next page) + page-flip animation (light, disabled in «وضع خفيف»), plus small ‹ › buttons and keyboard arrows on
  tablet/desktop. Follow-the-recitation flips to the next page automatically (existing rule).
- Default size: the WHOLE page fits the screen between the top bar and the mini player without scrolling — compute
  the font size from the available height/width for that page's content (fit-to-screen), like quran apps; «Aa» bigger
  sizes then scroll vertically INSIDE that one page only (never into the next page).
- «قراءة متصلة» (continuous vertical reading of many pages) stays only as an OPTION in the Aa/settings popover, OFF by default.
- Text justified on BOTH sides (text-align: justify; inter-word justification; last line of the page justified too
  unless it is the end of a surah / very short), lines evenly filled like the Tanzil reference
  (docs/inbox/update-04-ref/add1/target-tanzil-maryam-p305.jpg) — the screenshot shows ragged left edges.
- Keep: header row (surah · page · rub/hizb · juz), glued ayah markers, translucent highlight, strength on markers.
- Proof: Yusuf p.244, Maryam p.305, Al-Baqarah p.2, Al-Fatiha p.1 at 360×800 / 412×915 / 768×1024 — page fits one
  screen, swipe to next, justified edges; before/after PNGs in DECISIONS.md.

## W5 — Password reset without the terminal (Nasser asked twice today to reset members' passwords by hand)
- Group manager (and platform owner) → member page → «اعمل كلمة سر مؤقتة»: generates a simple temporary password
  (8 chars, lowercase letters + digits, no look-alike characters), shows it once with «انسخ» + «ابعتها واتساب» (wa.me
  link with an Arabic message), forces change on next login (the fixed W0-of-UPDATE-04 screen: no current password asked),
  expires in 7 days; audit logged. Owner can do it for any account.
- Login page «نسيت كلمة السر؟» → explains to contact the group manager (no SMS now) + wa.me link to the group manager.
- Tests on TEST clones only.

## W6 — Regression + perf
Full suite green; route crawler per role per group incl. guardian-without-teacher, guardian-is-teacher, adult «أنا»,
individual, guest; perf-check green; background playback + word highlight re-checked after the Mushaf page change;
protected-group guard test green.

## W7 — Release
VERSION 1.5.0, CHANGELOG + Arabic «ما الجديد», tag, push. HANDOVER-UPDATE-05.md (Arabic): how to mark plan steps,
where «التسميعات» are and how to review, guardian-as-teacher, push status panel + exact phone steps, one-page Mushaf
(swipe), member password reset. «جرب كده» per role. Rewrite RESUME.md, recreate ALL_DONE.flag.
