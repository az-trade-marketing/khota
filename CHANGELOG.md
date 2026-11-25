# Changelog

## 1.9.0 — 2026-11-25 (UPDATE-09 «خُطى v2»)
- W0 usability baseline (5 personas, taps/screens/choices) — docs/evidence/update-09/baseline.md; scripts/e2e-usability.mjs + `khota:ux-fixtures`.
- W1 new shell: exactly three tabs (النهارده · الجدول · المصحف) + account button → «حسابي والمزيد» (/more, icons + search); «النهارده» hero
  with ONE «ابدأ», review card, «إمبارح», help line, done / off / no-plan states; teacher list of small hero rows (search, sub-group chips);
  child account «النهارده» (kid look).
- W2 guided session ON the Mushaf page: اسمع (repeat ×1/×3/×7, word highlight) · احفظ (hide words, tap to peek) · سمّع (tap a wrong word) →
  «إيه رأيك في حفظه؟» ممتاز / كويس / يعيده بكرة (quality bands on the same score; «يعيده» keeps the part for tomorrow); «وضع المحفظ»
  (error types, numeric score, stepper); review = اسمع · سمّع; offline via the outbox.
- W3 «الجدول»: week rows, month grid, finish-date banner, edit any day from today (لحد آية ± · أجّله · إجازة · مراجعة بس · بدّل السورة ·
  رجّع), following days re-flow (ScheduleService + schedule_days), 10-s undo, teacher «إجازة للمجموعة», PDF + WhatsApp, offline («sched»), audited.
- W4 first run → 3-question plan → «النهارده»; one-time «شكل جديد أسهل» card (tour carousels removed); «؟» sheets with a looping gesture;
  old screens moved under «حسابي والمزيد» (URLs unchanged); docs/ui-copy.md glossary + banned list.
- W5 exact audio sizes per reciter × quality × quran/juz/surah (audio_sizes, `khota:audio-sizes --upstream`), shown before every download
  and on the owner usage page; server audio-cache cap (default 2 GB) with LRU eviction, nightly cleanup, counters.
- W6 acceptance: usability 12/12 (guardian tasmee 6 taps, tomorrow 4 taps, one primary per screen), copy check, suite, crawlers, perf 28/28 +
  gate W1, offline battery + v2 offline 8/8, background playback, word highlight, push, child account, e-mail.

## 1.8.0 — 2026-11-16 (UPDATE-08)
- W0 dedication wording; «افتح في المصحف» / ▶ open the Mushaf AT the ayat (marked, playing, repeat sheet); «السور» rows; back / home / Mushaf everywhere.
- W1 reciter Minshawy (murattal), 6236/6236 verified, word timings (quran-align CC BY 4.0); repeat ×7 + «رقم تاني» (1–99).
- W2 product mailbox no-reply@ / support@khota.app on this server (DKIM verified), queued Arabic mails, Notifier, one-time codes, «نسيت كلمة السر» by code.
- W3 open sign-up for every type with a verified contact, no approval; owner «تسجيلات جديدة» feed.
- W4 child account: username + PIN or QR (rotate / revoke), device stays signed in; child marks «مستني تأكيد» until an adult «أكّد ✓» (group switch); child voice → responsible adult reviews (no score before); «أوسمتي»; no links out in kid mode.
- W5 «اقتراح / شكوى / مشكلة» for everyone: photo (shrunk + re-encoded), version/page/device attached, offline outbox; owner inbox + reply.
- W6 Madani 15-line layout: licence research only (DigitalKhatt MIT recommended) — waiting for Nasser; nothing imported.
- W7 «علّم ولوّن»: own 6 colours + own notes; personal + group layers (teacher → learners, child view read-only); offline; print; marks survive playback.
- W8 legal pages (AR + EN, dated) + account deletion in-app and public by code (7-day grace); Android TWA app.khota.twa (+ .staging) signed AAB/APK, assetlinks on both hosts; iOS Capacitor project + steps; store screenshots, listing, data-safety, families drafts. Nothing uploaded.
- W9 regression: suite + crawlers (child account, every new sign-up type), offline battery incl. child recording offline → adult review, background playback, word highlight, push, real e-mail delivery, perf gate. Fixes: new outbox types answered «applied» (false «مشكلة» chip); feedback photo dir 0700 broke the nightly backup.

## 1.7.0 — 2026-11-13 (UPDATE-07 + rename «خُطى»)
- Rename: the product is «خُطى» everywhere users see it; service-worker caches bumped.
- W0 «لوحة المالك»: all users / groups / children across groups (never the active group), user page (roles per group, guardian-is-teacher, «ملفي أنا», temporary password, suspend, force logout, push devices, audit), group page, «الخصائص» per group (automatic tasmee on/off + minutes + retention, review window, guardian-teacher default, reminder defaults, storage quota, platform sign-up); admin rebuilt in the new design with the group chip «بدّل المجموعة»; «المجموعات الفرعية» wording.
- W1 Mushaf surah start: one justified run per surah (a surah's last line centred, never stretched), basmala at its natural aspect, waqf marks glued to their word, compact rhythm.
- W2 surah head = gold frame A (inline SVG, light + dark); the 386 KB surah-header font is no longer loaded (Quran pack 818 → 686 KB).
- W3 «خطة الحفظ»: one simple screen (what / how fast / which days), live summary, several children at once, review-only days; the old goal wizard is gone.
- W4 «قسّم السورة»: how many ayat a day → live preview → save (long ayat weighted, memorised parts never change), ✂ manual cuts; one tap from today's plan and every surah card.
- W5 certificates + 8 medals: auto-issued (surah / juz / khatm / streaks / perfect tasmee / retention), formal + kids PDFs with QR check /c/{code}, learner medals page with progress, admin texts / on-off / manual issue / revoke.
- W6 regression: offline manual tasmee confirmed through the outbox; suite, crawler, offline battery, background playback, word highlight, push, perf gate green.

## 1.6.0 — 2026-11-13 (UPDATE-06 light + offline-first)
- W0 measured: the Quran fonts added in 1.3.0 (1.1 MB surah-name font in EVERY Mushaf page header) + Mushaf CPU + a server round-trip per tap made it heavy; JS was not the cause.
- W1 hard budgets + `scripts/perf-gate-w1.mjs` (fails the build); «حمّل المصحف» Quran pack (fonts + text once, cached forever, never automatic); plain-text page header; all fonts swap. Mushaf cold 1.58 MB → 219 KB.
- W2 offline-first shell: navigation never waits > 2.5 s (cached page), «فيه تحديث جديد — حدّث» instead of silent reloads, daily screens warmed for airplane mode, «محتاج نت» for online-only actions, «حمّل جزء عمّ / خطة النهارده» audio.
- W3 local writes: IndexedDB outbox + idempotent POST /sync (plan marks, worship log), «سمّع بصوتك» recordings kept on the phone and uploaded later, sync chip.
- W4 instant Mushaf flip (neighbour pages fetched once in the background, swapped locally: 0 requests, ~85 ms at 4× CPU), Mushaf state in the cached bundle, Mushaf HTML 26.9 → 19 KB, one-layout fit, automatic «وضع خفيف» on weak / saving devices; footer «ما الجديد» only the latest release.
- W5 «توفير البيانات» per device (auto with Save-Data / 2G-3G): 32 kbps audio, one ayah ahead, recordings wait for Wi-Fi, help pictures on tap, data used this month; compact audio manifest (one token per surah); no cookies on immutable files; immutable /build cache headers.
- W6 offline battery: Mushaf pages kept on the phone (flip with no internet), a downloaded surah plays with no internet (manifest kept with the audio); full offline battery 13/13, suite + crawler + background playback + word highlight + push green, perf gate green. Fixes: segment-build deadlock on a new learner's parallel first views (500), Mushaf header overflow with 3 surahs on a page, voice notification for a learner removed mid-analysis.

## 1.5.1 — 2026-11-12 (UPDATE-05-ADD1)
- Free listening for every account and guests: top-bar ▶, an always-visible «استمع» bar, ayah sheet «استمع من هنا / للآية دي بس / كرّر واحفظ / ابحث / انسخ مرجع الآية», ▶ per surah and per juz (chained), surah map ▶; plain listening records nothing.
- «ابحث في المصحف»: words/phrases without tashkeel (normalised index), «سورة X / البقرة 255 / صفحة n / جزء n», ▶ and «افتح في المصحف» per result; public, rate-limited.
- Fix: the ayah sheet appears again (a stray closing tag had pushed it outside the Livewire component since 1.4.0).

## 1.5.0 — 2026-11-12 (UPDATE-05)
- W0 push: per-device status panel (service worker / permission / subscribed / last push), permission asked inside the tap, every failure explained in Arabic (blocked steps, iOS install), re-subscribe.
- W1 plan items done only by the user — «علّمت إنها خلصت ✓» (who/when shown, undo) or a tasmee covering the item; never by time or listening; kid confirm; reminders follow the marks; e2e no longer writes into demo children.
- W2 guardian is the teacher when the child has no teacher (automatic) or by the «ولي الأمر هو المحفظ» switch — full teacher rights, «أنت المحفظ» chip; the teacher's manual scores stay protected.
- W3 «التسميعات»: list per learner + reviewer inbox «محتاج مراجعة», home tile / menu / tasmee links with badges, result opens by itself after recording, recorder + reviewers notified (bell + push), «حاول تاني», «اعتمد التقييم».
- W4 Mushaf: ONE page per screen (fit to screen; bigger sizes scroll inside the page), «قراءة متصلة» only as an option, swipe / ‹ › / keys with a light flip, justified on both edges.
- W5 «اعمل كلمة سر مؤقتة» for the group manager / owner (shown once, WhatsApp, forced change, 7 days, audited) + «نسيت كلمة السر؟» on the login page.
- W6 regression + perf gate green; the player keeps playing across screens again (wire:navigate + @persist), Livewire on a member's own record always in his personal group, toast no longer blocks taps.

## 1.4.1 — 2026-11-12 (UPDATE-04-ADD1/ADD2)
- ADD2: «سمّع» never a raw 403 — plain guardians (root cause, since 11 Nov) and supervisors get a guardian tasmee screen («سمّع بصوتك» / home recording); friendly no-learner screen; branded Arabic error pages 403/404/419/429/500/503; nav-targets-per-role gate.
- ADD1: Mushaf page Tanzil-like — one inline flow, ayah markers glued to the last word, no gap rivers, header surah · page · juz, translucent line-following highlight (never hides letters), word = colour change, strength on the ayah marker (no reflow).

## 1.4.0 — 2026-11-12 (UPDATE-04)
- W0 forced password change: root cause = double submit; one-tap submit, idempotent resubmission, no current password right after login, show/hide.
- W1 Mushaf screen: one 48 px bar (surah·page sheet سورة/جزء/حزب/صفحة, child, Aa, ثبات الحفظ, ؟), sizes ص/م/ك/ك+ with «قراءة متصلة» (card grows, page dividers), inline line-following highlight, 56 px mini player, compact nav, immersive tap-to-hide.
- W2 word highlight back (root cause: lite mode switched it off), rub/hizb marks as Quran Symbols glyphs in the page header + ۞ in the text, reciter-initial avatar.
- W3 «كرّر واحفظ» pause in seconds (0/5/10/20/30, custom 1–120, ×1/×2 ayah length), remembered per user + child, silent audio up to 120 s, countdown ring.
- W4 «ملفي أنا»: adult members' own private learner record (chip «أنا» first, share per group), context follows the record; switcher includes co-taught halaqat.
- W5 tasmee scope: plan items as checkboxes («سمّع الاتنين مع بعض»), custom ranges added, one session saved per part, combined score, idempotent replay.
- W6 «عدّل الهدف» in place (date, days, fixed daily amount, pause/resume, delete, scope; audited) + per-learner «أعد التقسيم» (presets, ayat/lines/half page/page) touching only the not-memorised part; unchanged segments keep their rows.
- W7 automatic tasmee «سمّع بصوتك»: resumable upload → our-server ASR (tarteel-ai/whisper-base-ar-quran, whisper.cpp q8_0, RTF ≈ 0.6–0.85) → word alignment → provisional «آلي» per part → human review (tap word = jump, toggle, tajweed, free score, memory replay); consent, 30-day retention, daily quota; quality gate recall 1.00 / precision 0.83.
- W8 crawler for the «أنا» record, perf gate green, ASR does not slow web requests (nice 10), UPDATE-01/02/03 e2e battery re-run.

## 1.3.0 — 2026-11-12 (UPDATE-03)
- UPDATE-02 ADD1: no raw 419 page — back to the form with an Arabic hint, CSRF keep-alive, Livewire 419 hook, 30-day «افتكرني», expired-session message.
- W1 background-safe playback: one continuous server-built track per session (ffmpeg concat, timing map, cache) + per-ayah fallback (blob prefetch, silent-mp3 pauses), Media Session lock-screen controls; hidden-page proof 4/4 with all timers throttled.
- W2 Mushaf: one page by default; «صفحتين جنب بعض» only when the reading area ≥ 900 px; no shrinking.
- W3 public Mushaf without login (all reading/listening features; guest guard rails: short-lived signed audio, no hotlinking, rate limits, usage on the owner dashboard).
- W4 «ابدأ لوحدك»: individual learner (16+) — personal group, self record, «سمّع لنفسك» (hidden text, «ذاتي»), «حسابي» (progress, garden toggle, join/leave groups keeping the record, export, delete).
- W5 reminders: web push (VAPID) + in-app bell, bundled only-undone reminders, quiet hours, daily cap, group defaults, «خُطا» chime + banner, tap tracking.
- W6 fonts: Cairo (UI + PDFs), Digital Khatt (ayat, Amiri fallback), King Fahd Complex surah band/title/basmala/juz-hizb marks (original files), rights page.
- W7 new UI: shell (child chips, 5-item nav with raised سمّع, tablet rail), home hero + task cards, one-ayah tasmee card, surah map cards, player dock.
- W8: rich Mushaf fonts only on good connections (perf gate green on 3G / CPU ×4), crawler for individual + guest, full suite 145.

## 1.2.0 — 2026-11-11 (UPDATE-02)
- W1 the six real accounts first: `khota:onboard-group` (idempotent, temp password 14 d, forced change, protected), «+ أضف طفل» (age → approx birth, PIN + wa.me), «حافظ إيه قبل كده؟» prior balance (no achievement/badges, counts for retention/goal, plan continues), protected-group guard (all seeders blind, writes throw), `khota:export-group` / `khota:import-group` (dry-run, ids remapped) + nightly protected-group archive.
- W2 groups (أسرة / مسجد / دار) = permission teams: active group + switcher, isolation scope, sub-groups with responsible people, one child record shared across groups, per-group goals/plans/evaluations/reports/rubric/deed items/settings, multi-membership without cross-group password resets, owner «المجموعات». Staging data moved: «دار النور» (demo), «عائلة عادل» (protected), TEST-W1.
- W3 public «اطلب مجموعة» (honeypot, rate limits) with owner approve/reject + wa.me replies, per-group recording quota (2 GB) + upload rate limit, owner «استهلاك السيرفر» + 80 % disk alert, fees module removed, platform settings owner-only.
- W4 route crawler per role per group (cross-group 404/403, no leaks), perf gate green, UPDATE-01 flows re-checked.

## 1.1.1 — 2026-11-11 (HOTFIX-01)
- Login: password input normalised (Arabic-Indic digits → Western, trim, bidi marks stripped) — raw input still tried first. Same rule when setting a password (invite / change).
- `khota:demo-accounts --rotate`: phone-friendly passwords (lowercase + digits, no look-alikes), password last on each line, atomic write in one transaction. Demo accounts re-rotated; Playwright proof that every account logs in (`scripts/e2e-login-all.mjs`).

## 1.1.0 — 2026-11-11 (UPDATE-01)
- W1 demo passwords rotated (`khota:demo-accounts --rotate`). W2 player rebuilt as a singleton with a session token: reciters/settings can never mix (8/8 e2e scenarios, 0 wrong plays).
- W3 audio integrity: `quran:audio-verify [--repair]` (decode + duration vs source + sha256), nightly, reciter selectable only at 100 %; retry 1/3/6 s, quality fallback, «حاول تاني», error log; Slow-3G + 403/500/hang e2e green.
- W4 Mushaf = real Madani pages (604), spread ≥ 1024 px, swipe/keys, auto-fit + zoom, follow-the-recitation with «ارجع للآية اللي بتتقري». W5 word fill highlight.
- W6 goal wizard (3 steps, any guardian, juz ranges, days per week). W7 «طاعاتي» (deeds checklist, parent confirm, badges, optional monthly component weight 0).
- W8 «هوية البرنامج» (owner), W9 rename to «خُطا» (old spelling replaced everywhere), W10 dedication line on every page and PDF, W11 day/night mode (contrast ≥ 4.5).
- W12 UX simplification: glossary, plan checklist + progress, surah map legend/search/weak strip/bottom sheet, guided 4-step tasmee with draft autosave, «؟» help with pictures, first-time tour per role, 48 px targets, child plan with pictures, actionable empty states.

## 1.0.0 — 2026-11-10 (ALL_DONE)
- Audio library (EveryAyah packs, pack-level loudness, quran-align word timings), signed Range route, shared player, «كرّر واحفظ» (buildQueue), listening tasks + log, offline audio, lite mode.
- Parent home, child garden + badges + streak, kid plan/mushaf, weekly parent report (signed link, wa.me, Cloud API sender), notifications list.
- PWA (service worker, icons, install), fees module, security pass (HSTS, Permissions-Policy, private disk, optional admin TOTP), help sheets + guides, about/credits, deploy-live.sh.

## 0.5.0 — 2026-11-10 (Milestone 4)
- Rubric admin (bands, weights, levels) with queued recalc of unlocked evaluations; evaluation tab (prototype); admin evaluations (calc/comment/lock).
- Percentiles (age/halaqa/dar, min group 5), visibility rules.
- Admin dashboard; PDFs (child report, halaqa report, attendance sheet, certificate) via mPDF; Excel exports on every list.

## 0.4.0 — 2026-11-10 (Milestone 3)
- Recitation service: per-segment scoring, review state machine, manual adjustment (limits, permissions, window) with stability replay; adjusted-scores report.
- Tasmee screen (Alpine): ayah/part blocks, word precision, kind, notes, adjust stepper + reasons, IndexedDB offline queue (idempotent offline_uuid).
- Daily plan (03:00), goals + forecast + alerts, plan screen; attendance sheet; home recordings + review queue; demo history (3 months).
- Evaluation service (§5.5) + monthly job (Phase 4 screens next).

## 0.3.0 — 2026-11-10 (Milestone 2)
- Segment builder (even distribution, manual, word-level ayah splits), strength model (§5.2), inherit-weakest re-segmentation, nightly strength snapshot.
- Surah map + selected-surah card + segmentation panel («مين بيحدد»), split editor with waqf-based suggestions.
- Mushaf reader: surah (chunked) / page views, juz/hizb jump, surah search, overlay, ayah sheet, last position.

## 0.2.0 — 2026-11-10 (Milestone 1)
- Quran import (Tanzil Uthmani + metadata + derived words) with integrity test and nightly verify.
- Auth (email or Egyptian mobile), lockout, forced password change, roles & permissions, route-crawler tests.
- Admin shell + mobile shell, settings, halaqat, teachers, children (+ Excel import), parents & guardian links (family teacher),
  invites (72 h, wa.me), privacy consent per child, child PIN / kid mode, child data export + permanent delete.
- Staging demo seed (people).

## 0.1.0 — 2026-11-10
- Phase 0: server, DNS, SSL, Laravel 12 skeleton, tooling, backups, perf gate.
