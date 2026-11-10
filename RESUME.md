# RESUME.md — Khota autopilot state

**ACTIVE INSTRUCTION:** Build Khota per docs/AUTOPILOT-PROTOCOL.md + docs/BUILD-PLAN.md, top to bottom, full autonomy. Never type Quran text. Never run artisan optimize/config:cache/route:cache on staging. Perf budget binding.

## State
- 2026-11-10: kickoff run. Machine IP verified 209.74.95.30. State files created.
- Phase 0 done except P0.6 push (deploy key pending).
- Phase 1 DONE → MILESTONE_1.flag, HANDOVER-PHASE-1.md, VERSION 0.2.0. From now: ADDITIVE migrations only, never migrate:fresh on MySQL.
- Phase 2 DONE → MILESTONE_2.flag, v0.3.0. Segmentation owner rule («مين بيحدد») = child.prefs.seg_owner (DECISIONS D013).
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
- [ ] T1 Tasmee screen + per-segment scoring test
- [ ] T1b Word-precision errors + split-ayah part blocks
- [ ] T1c Manual score adjustment (+ replay, report, 4 tests) — service + 4 tests DONE; UI stepper + admin report pending
- [ ] T2 Offline queue (IndexedDB, offline_uuid)
- [ ] T3 Daily plan + scheduler 03:00
- [ ] T4 Goals + forecast + alerts
- [ ] T5 Attendance
- [ ] T6 Home recordings + review queue
- [ ] P3.ACC Acceptance + HANDOVER-PHASE-3.md + MILESTONE_3.flag
### Phase 4 — Evaluation & reports → MILESTONE_4
- [ ] E1 Admin rubric pages
- [ ] E2 Monthly calc job + evaluation screen + worked test
- [ ] E3 Peer percentiles + visibility
- [ ] E4 Admin dashboard
- [ ] E5 PDFs
- [ ] E6 Excel exports
- [ ] P4.ACC Acceptance + HANDOVER-PHASE-4.md + MILESTONE_4.flag
### Phase 5 — Parents, garden, notifications, PWA → MILESTONE_5 / ALL_DONE
- [ ] AU1 Audio library + import + signed route + admin page
- [ ] AU2 Mini player + sync
- [ ] AU3 Repeat mode + buildQueue tests
- [ ] AU4 Entry points, listening tasks + log
- [ ] AU5 Offline audio + وضع خفيف
- [ ] N1 Parent home
- [ ] N2 Child garden + streak + badges
- [ ] N3 Weekly parent report + WhatsApp
- [ ] N4 PWA manifest/install/offline shell/icons
- [ ] N5 Fees module
- [ ] N6 Security pass
- [ ] N6b Help sheets + quick guides + privacy page
- [ ] N6c Performance pass (numbers in DECISIONS.md)
- [ ] N7 scripts/deploy-live.sh (do not run)
- [ ] P5.ACC HANDOVER.md, VERSION 1.0.0, tag v1.0.0, ALL_DONE.flag

## Next step
Phase 3 T1: RecitationService (score per segment §5.2, apply reviews → stability, segment_reviews rows), tasmee Livewire screen
(route app.tasmee /app/{child}/tasmee?surah=&from=), per-segment scoring test (3 segs, 2 errors in seg 2 → 8.5).
Then T1b word precision + split part blocks, T1c adjustment + replay, T2 offline queue, T3 plan, T4 goals, T5 attendance, T6 home recordings,
then DemoHistorySeeder (3 months of recitations).