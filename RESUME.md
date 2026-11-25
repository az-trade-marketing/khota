# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.9.0 released (UPDATE-09 W0–W7 done), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production parked. Never run artisan optimize/config:cache on staging. «عائلة عادل» untouched. Never touch user #1.

## 2026-11-25 — UPDATE-09 DONE → HANDOVER-UPDATE-09.md, VERSION 1.9.0, tag v1.9.0.
«خُطى v2»: 3 tabs (النهارده · الجدول · المصحف) + /more · V2Controller (/today, /app/{c}/today|session|schedule|schedule/day|schedule.pdf, /more, /prefs/v2, /kid/home(+/session)) ·
ScheduleService (projection + schedule_days overrides; PlanService::build honours the day's override) · TodayCard · config/v2.php (rating bands, thresholds, help) ·
resources/js/v2.js (khotaSession, khotaSchedule, size labels) · tasmee store `rating` (band, no adjust limit) · sync type «sched» · W5 audio_sizes + khota:audio-sizes (weekly) + /audio-sizes, audio-cache cap/LRU (RangeTrack::nightly 04:50).
Proof scripts (TEST clones via `php artisan khota:ux-fixtures create|purge`): e2e-usability (MODE=before|after) 12/12, e2e-copy-check, e2e-v2-offline 8/8, shots-v2. Old e2e scripts updated to the v2 landing (kid-account, plan-setup, mushaf-deeplink).
Note: perf-gate-w1 marks today's plan steps on demo child #1 (أحمد) — undo before running e2e-mushaf-deeplink; gate runs are load/login sensitive (rerun on a quiet box).
Open (Nasser): real-guardian usability test without explanation; help copy review; optional prior-balance step; Menshawi 32/16 upstream folders unverified; earlier items in BLOCKED.md.

---

# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.8.0 released (UPDATE-08 W0–W10 done; W6 = licence research only, waiting for Nasser), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production parked. Never run artisan optimize/config:cache on staging. «عائلة عادل» untouched.

## 2026-11-16 — UPDATE-08 DONE → HANDOVER-UPDATE-08.md, VERSION 1.8.0, tag v1.8.0.
W0 deep links (MushafLink, .khota-hl-range, play + repeat sheet), back/home everywhere · W1 Minshawy murattal (6236/6236) + repeat ×7 / «رقم تاني» · W2 mailboxes no-reply@ / support@khota.app (DKIM), Notifier, OtpService, /password/forgot · W3 open sign-up /start (+ /start/verify), owner «تسجيلات جديدة» · W4 child account (KidAccount service: username + PIN / QR token hash + encrypted copy, 180-day device cookie bound to PIN+token, kid_marks_need_confirm group switch, «أكّد ✓», child voice by_child → needs_review, /kid/home/voice + medals, no links out in kid mode) · W5 /feedback (+ outbox type `feedback`, owner inbox /admin/owner/feedback) · W6 docs/research/W6-MADANI-LAYOUT-LICENCE.md (DigitalKhatt MIT recommended; BLOCKED on Nasser — no import) · W7 «علّم ولوّن» (highlights table, GET /hl, outbox hl_save / hl_del, lazy highlights.js chunk) · W8 legal pages /privacy /terms /rights /contact /account/delete (AccountDeletion, 7-day grace, nightly 03:40) + docs/store (Android TWA app.khota.twa + .staging signed with the upload key in /home/nasser/.secrets/khota-android/, assetlinks on khota.app + test; iOS Capacitor app.khota.ios; screenshots; listing / data-safety / families) · W9 suite 237, crawlers, battery green, real mail delivered, perf gate GREEN.
Fixed on the way: outbox status must be `ok` (not `applied`); feedback dir 0770/0660 (backup user); default queue-worker watchdog pattern in crontab (was matching the ASR worker).
Toolchain (home only): ~/android (JDK 17, Android SDK 35/36), ~/.bubblewrap/config.json, bubblewrap 1.27 (npm -g), ~/.local/share/fonts/NotoColorEmoji.ttf (headless screenshots).
Open (Nasser, BLOCKED.md / HANDOVER «مفتوح»): W6 DigitalKhatt OK; store uploads + Play App-signing SHA-256 into assetlinks; Mac/Codemagic + APNs .p8 for iOS (native push not wired); lawyer review of legal drafts; public pages show the platform dar_name; back up the Android key folder; earlier items (WhatsApp numbers/templates, launch on khota.app, BACKUP_REMOTE, surah-title font).

---

# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.7.0 released (UPDATE-07 W0–W7 done + the «خُطى» rename), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production stays parked. Never run artisan optimize/config:cache on staging. Protected group «عائلة عادل» untouched. NEVER touch user #1 (Nasser's own owner login, his mobile — never in git/docs).

## 2026-11-13 — UPDATE-07 DONE → HANDOVER-UPDATE-07.md, VERSION 1.7.0, tag v1.7.0.
Rename «خُطى» (Brand::DEFAULT_NAME; IdentityTest guards against «خُطا»; SW pages cache v2) · W0 owner panel (/admin/owner/users|users/{id}|groups/{id}|children, /admin/features; force logout = force_logout_at pref vs session auth_at in EnsurePasswordChanged; admin layout with x-admin-group-chip) · W1 Mushaf per-surah runs (.khota-flow per surah, data-end centred) + waqf marks U+202F · W2 x-surah-frame (SVG frame A; surah-header.ttf dropped; title in the Quran text font — SN 1.1 MB font NOT shipped, open question for Nasser) · W3 PlanSetup (/app/{child}/plan-setup; child prefs plan_days → Calendar + review_only plan days; GoalWizard removed) · W4 SplitSimple (/app/{child}/split-simple[/{surah}]; SegmentationService remainingStarts / cutRemaining / 'weighted'; SplitDefaults) · W5 MedalService + config/medals.php + certificates table + pdf/certificate-{formal,kids} (title = resources/pdf/cert-title.png pre-rendered: mPDF cannot shape Aref Ruqaa / Amiri), /app/{child}/medals, /c/{code}, admin «الأوسمة والشهادات», nightly 04:25 · W6 regression (w6-regression.txt).
Proof scripts (TEST clones / temporary TEST owner, cleaned): e2e-owner-panel, e2e-plan-setup, e2e-split-simple, shots-surah-start, shots-medals + the UPDATE-06 offline battery. Perf gate flips are load-sensitive — measure on a quiet box (load < 1).
Open (Nasser, BLOCKED.md): link a child to the «عائلة عادل» member who has none; surah-title font decision; earlier items (real-phone offline/push/voice tests, launch, «عائلة عادل» move, BACKUP_REMOTE, WhatsApp numbers, GPU box).

---

# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.6.0 released (UPDATE-06 W0–W7 done), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production stays parked. Never run artisan optimize/config:cache on staging. Protected group «عائلة عادل» untouched.

## 2026-11-13 — UPDATE-06 DONE → HANDOVER-UPDATE-06.md, VERSION 1.6.0, tag v1.6.0.
W0 baseline (docs/evidence/update-06/baseline.md, BEFORE + AFTER tables) · W1 hard budgets `node scripts/perf-gate-w1.mjs` (exit 1 on breach; run it after every UI change) + Quran pack (config/quran-pack.php, /quran-pack/*) · W2 SW network-first 2.5 s → cached page, update banner, warm daily screens (3 at a time, «warm-done» marker) · W3 IndexedDB outbox + POST /sync (sync_events, idempotent) + offline voice + sync chip · W4 instant Mushaf flip (renderless `pagesHtml`, partial livewire/app/partials/mushaf-page, state in resources/js/mushaf.js — root x-data must stay render-invariant), auto «وضع خفيف» (layouts/partials/lite-auto) · W5 «توفير البيانات» (resources/js/datasaver.js, per device), data used (SW + Resource Timing), compact audio manifest `?k=1` (per-surah token, AudioController::surahToken; files accept token OR signature), stateless immutable routes, vhost /build immutable (backup storage/app/vhost.conf.bak-update06-w5) · W6 offline battery `scripts/e2e-offline-battery.mjs` 13/13, Mushaf pages + surah manifests kept on the phone, segment-build cache lock (deadlock fix).
Proof scripts: e2e-offline-battery, e2e-airplane, e2e-offline-sync, e2e-data-saver, e2e-instant-flip, e2e-auto-lite, e2e-quran-pack (all TEST clones, cleaned). Perf gate flips are load-sensitive — rerun on a quiet box before calling a breach.
Open (Nasser, BLOCKED.md): real-phone offline run (HANDOVER-UPDATE-06 «مفتوح»), plus the earlier items (push + «سمّع بصوتك» on real phones, launch decision, «عائلة عادل», BACKUP_REMOTE, WhatsApp numbers, optional GPU box); dynamic brotli is a server-wide LSWS choice (not changed).

---

# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.5.1 released (UPDATE-05 W0–W7 + ADD1 done), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production stays parked. Never run artisan optimize/config:cache on staging. Protected group «عائلة عادل» untouched.

## 2026-11-12 — UPDATE-05-ADD1 DONE (v1.5.1): free listening (top ▶, idle bar, ayah sheet, surah/juz ▶ chain) + /quran-search (ayah_search index, SearchIndex::ensure) + ayah-sheet root-balance fix. Proof scripts/e2e-listen-search.mjs 8/8.

---

# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.5.0 released (UPDATE-05 W0–W7 done), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production stays parked. Never run artisan optimize/config:cache on staging. Protected group «عائلة عادل» untouched.

## 2026-11-12 — UPDATE-05 DONE → HANDOVER-UPDATE-05.md, VERSION 1.5.0, tag v1.5.0. W0 push per-device panel · W1 plan_marks (button / covering tasmee only) · W2 ChildPolicy::guardianTeaches (switch or no teacher) · W3 «التسميعات» (/app/{child}/tasmeeat, /tasmeeat inbox, TasmeeReady notification) · W4 one-page Mushaf (flowOpt off, justify both edges) · W5 temp password (Users::tempPassword) · W6 battery + perf green (persist player, own-record Livewire group, toast click-through).
Open (Nasser, BLOCKED.md): real-phone push test (steps in HANDOVER §4), «سمّع بصوتك» on Android + iPhone, launch decision, «عائلة عادل» move/delete, BACKUP_REMOTE, WhatsApp numbers, optional GPU box.

---

# RESUME

**ACTIVE INSTRUCTION:** TERMINAL — v1.4.1 released (UPDATE-04 W0–W9 + ADD1 + ADD2 done), ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Staging only; production stays parked. Never run artisan optimize/config:cache on staging. Protected group «عائلة عادل» untouched.

---

# RESUME.md — Khota autopilot state


## State
- 2026-11-10: kickoff run. Machine IP verified 209.74.95.30. State files created.
- Phase 0 done (P0.6 push resolved 2026-11-11).
- Phase 1 DONE → MILESTONE_1.flag, HANDOVER-PHASE-1.md, VERSION 0.2.0. From now: ADDITIVE migrations only, never migrate:fresh on MySQL.
- Phase 2 DONE → MILESTONE_2.flag, v0.3.0. Segmentation owner rule («مين بيحدد») = child.prefs.seg_owner (DECISIONS D013).
- Phase 3 DONE → MILESTONE_3.flag, v0.4.0. Demo history seeded (2766 recitations); evaluations 2026-08..11 calculated.
- Phase 4 DONE → MILESTONE_4.flag, v0.5.0. PDF evidence: `php artisan khota:render-pdfs /tmp --period=YYYY-MM` then pdftoppm.
- Phase 5 DONE → MILESTONE_5.flag, HANDOVER.md, VERSION 1.0.0, tag v1.0.0, ALL_DONE.flag (2026-11-10).
- UPDATE-04 DONE (2026-11-12) → HANDOVER-UPDATE-04.md, VERSION 1.4.0, tag v1.4.0, ALL_DONE.flag. Staging only. W0 forced change (double submit), W1 Mushaf compact bar + «قراءة متصلة» + immersive, W2 word highlight (lite gate) + QS marks, W3 pause in seconds, W4 «ملفي أنا» (personal group, SetActiveGroup follows own record), W5 combined tasmee (one recitation per part), W6 goal edit in place + «أعد التقسيم» (memorised untouched; resegment keeps unchanged rows), W7 automatic tasmee (whisper.cpp q8_0 in /opt/khota-asr, scripts/asr-install.sh, queue redis-asr worker cron line, khota:asr-eval, voice_tasmees), W8 regression green.
  Open (Nasser, BLOCKED.md): real-phone «سمّع بصوتك» (Android + iPhone), screen-off playback re-check, optional GPU box decision.
- UPDATE-03 DONE (2026-11-12) → HANDOVER-UPDATE-03.md, VERSION 1.3.0, tag v1.3.0, ALL_DONE.flag. Staging only.
  Playback: continuous track (/audio-range, storage/app/audio-cache 0770, pruned 04:50) + per-ayah fallback; proof scripts/e2e-background.mjs (hidden + timers ≥ 60 s). Public Mushaf /mushaf (guest guard rails, public_usage). Individual learner /start, /me, /join/{token}. Reminders /reminders (webpush VAPID in .env, khota:reminders every 5 min, push proven via mock push service + CDP delivery; headless Chromium can't subscribe to FCM). Fonts: Cairo (PDF build «Cairo PDF» in resources/fonts), Digital Khatt, KFGQPC originals in public/fonts/kfgqpc (sha256-tested); rich fonts only when html.fx-rich (good connection) — perf gate green.
  Open (Nasser, BLOCKED.md): real-phone screen-off playback test (tab + PWA), real-phone push test. Old e2e scripts were refreshed for the W7 card UI (e2e-tasmee).
  Avoid `pkill -f <pattern>` in tool commands — the pattern matches the tool's own shell (killed three runs).
- UPDATE-02 DONE (2026-11-11) → HANDOVER-UPDATE-02-EARLY.md (+ UPDATE02_EARLY.flag) and HANDOVER-UPDATE-02.md, VERSION 1.2.0, tag v1.2.0, ALL_DONE.flag. Staging only.
  Groups = spatie permission teams (team 0 = platform owner). Groups on staging: 1 «دار النور» (demo), 2 TEST-W1 (throw-away clones), 3 «عائلة عادل» (protected; 6 real members from /home/nasser/.secrets/khota-onboard.env, never copy it).
  Proofs: e2e-login-all (32/32, paced for the login throttle), e2e-onboard-w1 (38/38), e2e-shots-w2 (needs a TEMPORARY owner — create/delete, never Nasser's), Pest 119 incl. W4 crawler per role per group + protected-seeder test (~220 s), perf gate green.
  Nightly 03:40 `khota:export-group --protected` → storage/backups/groups (keep 14). Hourly `khota:disk-check`. Migrations before MySQL-only DDL: rehearse on a dump copy (W2 incident in DECISIONS).
  Open (Nasser): go-live + move/delete «عائلة عادل» (`khota:export-group 3` here → `khota:import-group <file>` dry-run then `--commit` on production).
- HOTFIX-01 DONE (2026-11-11) → login fix, VERSION 1.1.1, HOTFIX-01.md, demo accounts re-rotated; proof `node scripts/e2e-login-all.mjs`.
- UPDATE-01 DONE (2026-11-11) → HANDOVER-UPDATE-01.md, VERSION 1.1.0, tag v1.1.0 (pushed), ALL_DONE.flag. Staging only; production still parked (go-live: GO_LIVE=yes bash scripts/deploy-live.sh v1.1.0).
  Evidence: DECISIONS.md (W2 e2e 8/8 both orders, W3 delete→repair + Slow-3G resilience, W4 follow 4/4, W12 audit + tap counts); docs/evidence/update-01/.
  All 6 reciters 100 % verified (nightly quran:audio-verify 04:40). E2E scripts: e2e-player.mjs, e2e-audio-resilience.mjs, e2e-follow.mjs (run from /opt/khota-playwright).
  GitHub push WORKS now (repo + deploy key added by Nasser) — push after every commit.
  php -l segfaults with CLI opcache on this box → use `php -d opcache.enable_cli=0 -l`.
- Background: audio packs (afasy, abdulbasit x2, shatri, ajmi) importing via scripts/audio-import-all.sh (hourly cron `17 * * * *`, flock). Check storage/logs/audio-import.log.
- Open (Nasser): BACKUP_REMOTE, WhatsApp Cloud API number/templates, go-live decision (GO_LIVE=yes bash scripts/deploy-live.sh v1.1.0), real old-Android test.
- A5 note: StagingDemoSeeder seeds people only; DemoHistorySeeder (segments/recitations/attendance/evals, 3 months) must be
  written in Phase 3 and is auto-called by StagingDemoSeeder when the class exists.
- Staging https://test.khota.app serves Laravel 12 login (LE cert). Playwright+Chromium+Lighthouse in /opt/khota-playwright.
- Tools: perf gate `node scripts/perf-check.mjs` (screens in scripts/perf-screens.json); screenshots: see scripts/shot.mjs.
- PHP = /usr/local/lsws/lsphp83/bin/php ; tests: `php vendor/bin/pest` (sqlite :memory: guard).

## Checklist
### Phase 0 — Server & skeleton
- [x] P0.1 Staging + parked production sites verified; docRoot app/public; headers; LSWS restarted
- [x] P0.2 DNS zone + A records; NS check
- [x] P0.3b Performance tooling (browserslist, Vite chrome80, eslint-plugin-compat, stylelint gate, perf-check.mjs, ffmpeg)
- [x] P0.3 Laravel scaffold, packages, Tailwind 3.4 tokens, self-hosted fonts, Pest, TestCase guard
- [x] P0.4 DBs khota_test + khota_prod; .env never committed
- [x] P0.5 Redis, queue worker watchdog, scheduler cron, nightly backup with sanity
- [x] P0.6 GitHub repo + deploy key flow (resolved 2026-11-11, push works)
- [x] P0.7 SSL test + prod (retry cron)
- [x] P0.ACC Acceptance: login page on staging; queue job; Arabic mPDF PNG; backup sanity; perf-check green
### Phase 1 — Quran data, auth, roles, people → MILESTONE_1
- [x] Q1 Quran import + integrity test (ayah_words derived too — M1b import part done)
- [x] A1 Auth, forced password change, roles & permissions, route-crawler tests, Gate::before
- [x] A2 Layouts admin shell + mobile shell; AZ footer + VERSION
- [x] A3 Settings pages
- [x] A4 Halaqat, teachers, children (+Excel import), parents & guardian links, child PIN, child view
- [x] A4b Invites, set-password, mobile login, rate limits, consent, child export/delete
- [x] A5 Staging demo seed
- [x] P1.ACC Acceptance + HANDOVER-PHASE-1.md + MILESTONE_1.flag
### Phase 2 — Surah map, segmentation, Mushaf → MILESTONE_2
- [x] M1 Segments service + unit tests
- [x] M1b ayah_words import + split editor
- [x] M2 Strength service + tests + nightly snapshot
- [x] M3 خريطة السور screen
- [x] M4 Re-segmentation inherit-weakest + test
- [x] M5 Mushaf reader
- [x] P2.ACC Acceptance + HANDOVER-PHASE-2.md + MILESTONE_2.flag
### Phase 3 — Tasmee, plans, goals → MILESTONE_3
- [x] T1 Tasmee screen + per-segment scoring test
- [x] T1b Word-precision errors + split-ayah part blocks
- [x] T1c Manual score adjustment (+ replay, report, 4 tests)
- [x] T2 Offline queue (IndexedDB, offline_uuid)
- [x] T3 Daily plan + scheduler 03:00
- [x] T4 Goals + forecast + alerts
- [x] T5 Attendance
- [x] T6 Home recordings + review queue
- [x] P3.ACC Acceptance + HANDOVER-PHASE-3.md + MILESTONE_3.flag
### Phase 4 — Evaluation & reports → MILESTONE_4
- [x] E1 Admin rubric pages
- [x] E2 Monthly calc job + evaluation screen + worked test
- [x] E3 Peer percentiles + visibility
- [x] E4 Admin dashboard
- [x] E5 PDFs
- [x] E6 Excel exports
- [x] P4.ACC Acceptance + HANDOVER-PHASE-4.md + MILESTONE_4.flag
### Phase 5 — Parents, garden, notifications, PWA → MILESTONE_5 / ALL_DONE
- [x] AU1 Audio library + import + signed route + admin page
- [x] AU2 Mini player + sync
- [x] AU3 Repeat mode + buildQueue tests
- [x] AU4 Entry points, listening tasks + log
- [x] AU5 Offline audio + وضع خفيف
- [x] N1 Parent home
- [x] N2 Child garden + streak + badges
- [x] N3 Weekly parent report + WhatsApp
- [x] N4 PWA manifest/install/offline shell/icons
- [x] N5 Fees module
- [x] N6 Security pass
- [x] N6b Help sheets + quick guides + privacy page
- [x] N6c Performance pass (numbers in DECISIONS.md)
- [x] N7 scripts/deploy-live.sh (do not run)
- [x] P5.ACC HANDOVER.md, VERSION 1.0.0, tag v1.0.0, ALL_DONE.flag

## Next step
None (terminal). On a new UPDATE: read docs/inbox/UPDATE-*.md, execute in order, bump MINOR version, recreate ALL_DONE.flag.