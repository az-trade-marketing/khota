# RESUME

**DO THIS NOW:** execute docs/inbox/UPDATE-01.md items W0→W13 in order (read docs/inbox/update-01-ref/ too). This OVERRIDES any ALL_DONE/terminal state below. Staging only, production stays parked. Never run artisan optimize/config:cache on staging. Commit+push per item. When W13 is done: write HANDOVER-UPDATE-01.md, VERSION 1.1.0, tag, rewrite this file, recreate ALL_DONE.flag.

**UPDATE-01 progress:** W0–W12 done. W2 e2e 8/8 (both orders), W3 resilience PASS, ajmi+afasy+husary 100 %, W4 follow 360 light/dark PASS. RUNNING: husary delete→verify→repair test (/tmp/w3-delete.log), verify of abdulbasit-murattal/shatri/abdulbasit-mujawwad (storage/logs/audio-verify.log), follow 1440 runs. HANDOVER-UPDATE-01.md drafted (__RECITERS__ placeholder). Next: finish those, then W13 (VERSION 1.1.0, tag, RESUME rewrite, ALL_DONE.flag).

---

# RESUME.md — Khota autopilot state

**ACTIVE INSTRUCTION:** TERMINAL — v1.0.0 released, ALL_DONE.flag set. Invent no new work. Only act on a new UPDATE in docs/inbox/ (or an instruction prepended above this line). Never run artisan optimize/config:cache on staging. Never type Quran text.

## State
- 2026-11-10: kickoff run. Machine IP verified 209.74.95.30. State files created.
- Phase 0 done except P0.6 push (deploy key pending).
- Phase 1 DONE → MILESTONE_1.flag, HANDOVER-PHASE-1.md, VERSION 0.2.0. From now: ADDITIVE migrations only, never migrate:fresh on MySQL.
- Phase 2 DONE → MILESTONE_2.flag, v0.3.0. Segmentation owner rule («مين بيحدد») = child.prefs.seg_owner (DECISIONS D013).
- Phase 3 DONE → MILESTONE_3.flag, v0.4.0. Demo history seeded (2766 recitations); evaluations 2026-08..11 calculated.
- Phase 4 DONE → MILESTONE_4.flag, v0.5.0. PDF evidence: `php artisan khota:render-pdfs /tmp --period=YYYY-MM` then pdftoppm.
- Phase 5 DONE → MILESTONE_5.flag, HANDOVER.md, VERSION 1.0.0, tag v1.0.0, ALL_DONE.flag (2026-11-10).
- Background: audio packs (afasy, abdulbasit x2, shatri, ajmi) importing via scripts/audio-import-all.sh (hourly cron `17 * * * *`, flock). Check storage/logs/audio-import.log.
- Open (Nasser): GitHub repo + deploy key (BLOCKED.md), BACKUP_REMOTE, WhatsApp Cloud API number/templates, go-live decision (GO_LIVE=yes bash scripts/deploy-live.sh v1.0.0), real old-Android test.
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
- [~] P0.6 GitHub repo + deploy key flow (key generated, BLOCKED until Nasser adds it; retry push each run)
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