# BUILD-PLAN.md — phases with acceptance criteria

EVERY phase acceptance also requires `scripts/perf-check.mjs` green for the screens built so far
(docs/PERFORMANCE-BUDGET.md §6) — create that script in Phase 0 together with the lint gates.

Work top to bottom. Tick items in RESUME.md's checklist. A phase is done only when ALL its acceptance
lines are verified (browser screenshot at 390 and 1440 where UI is involved, saved under
docs/evidence/phase-n/). Then: HANDOVER-PHASE-n.md (Egyptian Arabic) → MILESTONE_n.flag → continue.

## Phase 0 — Server & skeleton (DEPLOYMENT-BOOTSTRAP.md)
- [ ] P0.1 Verify staging site `test.khota.app` + parked production `khota.app` exist (installer made
      them); docRoot → `app/public` on staging; LSWS restarted.
- [ ] P0.2 DNS zone + A records (apex, www, test) → 209.74.95.30 on this server's PowerDNS; NS check
      `dig NS khota.app @8.8.8.8` = ns1/ns2.az-eg.online; if not → BLOCKED (Nasser sets nameservers).
- [ ] P0.3b Performance tooling: browserslist, Vite target chrome80, eslint-plugin-compat, stylelint
      gate, `scripts/perf-check.mjs`, ffmpeg installed (dnf) for the audio import.
- [ ] P0.3 Laravel scaffold, packages (CLAUDE.md §2), Tailwind 3.4 tokens, self-hosted fonts, Pest, TestCase guard.
- [ ] P0.4 DB `khota_test` (staging) + `khota_prod` (production, empty, created now) using the
      password in `/home/nasser/.secrets/khota.env`; .env never committed.
- [ ] P0.5 Redis, queue worker (cron watchdog, anchored pgrep), scheduler cron, nightly backup with sanity.
- [ ] P0.6 GitHub: repo `az-trade-marketing/khota`; deploy key flow (GITHUB-KEY.txt) — never block.
- [ ] P0.7 SSL for test + prod — REQUIRED before any browser check (.app = HTTPS only). The installer
      already tried; if a site has no valid cert yet, install a user cron that runs `issueSSL` for the
      missing site(s) every 6 h and removes itself after success; meanwhile verify pages with
      `curl --resolve` / Playwright `ignoreHTTPSErrors` against 127.0.0.1. When DNS resolves (commercial cert from Uploads/khota/ssl/ if present —
      PERFORMANCE-BUDGET.md §1 — else Let's Encrypt) (retry daily via a cron job that stops after success);
      until then HTTP on staging is acceptable.
Acceptance: staging URL shows the Laravel login (not the panel 404); `queue:work` processes a test job;
an Arabic test PDF via mPDF rasterised to PNG shows joined letters; backup file written + sanity OK.

## Phase 1 — Quran data, auth, roles, people  → MILESTONE_1
- [ ] Q1 Quran import + integrity test (docs/QURAN-DATA.md) — STRICT.
- [ ] A1 Auth (email or phone + password), forced password change, roles & permissions (CLAUDE.md §3),
      route-crawler tests per role, Gate::before for owner/admin.
- [ ] A2 Layouts: admin shell (RTL sidebar) + mobile shell (bottom nav, child switcher) per UI contract;
      AZ footer + VERSION.
- [ ] A3 Settings pages (dar profile, segmentation defaults, error types, grade scale, plan caps).
- [ ] A4 Halaqat, teachers, children (+ Excel import template), parents & guardian links incl.
      `family_teacher`, child PIN, child view switch.
- [ ] A4b Invite links (mobile + wa.me button), set-password page, login by mobile, rate limits,
      guardian privacy consent per child, child data export/delete (CLAUDE.md §3).
- [ ] A5 Staging demo seed (CLAUDE.md §11) — idempotent seeder.
Acceptance: each demo role logs in and sees only its scope; Quran test green (6236 / 114 / 604).

## Phase 2 — Surah map, segmentation, Mushaf  → MILESTONE_2
- [ ] M1 Segments service (CLAUDE.md §5.1, even distribution) + unit tests (Al-Fatiha 1 seg, Al-Mulk
      3 × 10, Al-Baqarah 29 = 25×10 + 4×9, Al-Baqarah with 2:282 split in 4 → 34 segments).
- [ ] M1b Ayah word-split: `ayah_words` import + reconstruction test (QURAN-DATA.md), split editor
      (tap between words, suggested cuts at waqf marks, min 3 words), part labels, audit.
- [ ] M2 Strength service (§5.2) + unit tests with fixed numbers; nightly strength snapshot table.
- [ ] M3 خريطة السور screen exactly like prototype tab "السور" (filters, tiles, rows, selected card,
      segmentation panel with size pills + manual editor + who-decides, audit).
- [ ] M4 Re-segmentation inherit-weakest rule + test.
- [ ] M5 Mushaf reader (CLAUDE.md §7): surah + page views, overlay, ayah sheet, search, last position.
Acceptance: change Yusuf's Al-Mulk to size 5 as the parent (family mode) → 6 segments, weakest inherited,
audit row shows "ولي الأمر"; Mushaf page 562 view renders; overlay toggles.

## Phase 3 — Tasmee, plans, goals  → MILESTONE_3
- [ ] T1 تسميع screen like prototype tab "تسميع" (ayah tap, error buttons, live score, undo, kind,
      notes, save) + per-segment scoring rule test (§5.2).
- [ ] T1b Word-precision errors (long-press ayah → words) and split-ayah part blocks in tasmee.
- [ ] T1c Manual score adjustment (CLAUDE.md §5.6): stepper, reasons, limit setting, permissions,
      stability REPLAY via segment_reviews, «معدّل» tag, admin report "الدرجات المعدّلة", all 4 tests.
- [ ] T2 Offline queue in PWA (IndexedDB, offline_uuid idempotent sync, "هيتبعت أول ما النت يرجع").
- [ ] T3 Daily plan (§5.3) + plan screen; scheduler 03:00.
- [ ] T4 Goals + forecast + status + alerts (§5.4) with tests on a fixed calendar.
- [ ] T5 Attendance per halaqa session (teacher marks in < 30 s for 15 children).
- [ ] T6 Home recordings: parent records/uploads, teacher review queue → creates a recitation (source audio_review).
Acceptance: record a tasmee for Al-Falaq with 2 errors → score 8.5, map colours update, plan changes the
next day; offline tasmee syncs once when back online (no duplicate).

## Phase 4 — Evaluation & reports  → MILESTONE_4
- [ ] E1 Admin rubric pages: age bands, components/weights, levels (CLAUDE.md §5.5).
- [ ] E2 Monthly calculation job + evaluation screen like prototype tab "التقييم" + worked test (91 → ممتاز).
- [ ] E3 Peer percentiles (age/halaqa/dar, min group 5), visibility rules (children never).
- [ ] E4 Admin dashboard (today, attendance, at-risk children, halaqa comparison chart with values).
- [ ] E5 PDFs: child monthly report, halaqa report, certificates, attendance sheet (rasterise + look).
- [ ] E6 Excel exports on every list.
Acceptance: change weights as admin → unlocked evaluations recalc, locked ones unchanged; child PDF
Arabic shaped correctly (PNG evidence).

## Phase 5 — Parents, child garden, notifications, PWA polish  → MILESTONE_5
- [ ] AU1 Audio library: tables, `quran:audio-import` (ffmpeg transcode, validation, timings check,
      import report), signed cacheable audio route with Range support, admin «مكتبة التلاوات» (docs/AUDIO.md §2–3).
- [ ] AU2 Shared mini player + ayah-level sync + word highlight when timings exist (§4).
- [ ] AU3 Repeat mode «كرّر واحفظ» with `buildQueue` unit tests (§5) incl. part-of-ayah and cumulative.
- [ ] AU4 Entry points (Mushaf, surah map, daily plan), listening tasks + log, garden card (§6).
- [ ] AU5 Offline audio download with cap + «وضع خفيف» behaviour (§7); acceptance §8.
- [ ] N1 Parent home: children cards, per-child map/plan/goal/evaluation (own child only).
- [ ] N2 Child garden like the "بستان الطفل" artboard + streak + badges (rules: first surah, juz 30
      complete, 10-day streak, 30-day streak, Tabarak complete — admin can add).
- [ ] N3 Weekly parent report: in-app + signed public link + wa.me share; WhatsApp Cloud API sender
      behind the «ربط واتساب» page (works when a number + approved template are configured).
- [ ] N4 PWA: manifest (dar name/logo from settings), install prompt, offline shell, icon set.
- [ ] N5 Fees module (toggle) — simple records + monthly unpaid list.
- [ ] N6 Security pass: noindex headers in vhost.conf, private storage, signed URLs, rate limits, audit.
- [ ] N6b In-app help sheets + printable quick guide PDF per role; privacy notice page (Arabic,
      plain language: what is stored about the child, who sees it, audio retention, how to delete).
- [ ] N6c Performance pass on a throttled "old Android / 3G" profile (CLAUDE.md §10) with numbers in DECISIONS.md.
- [ ] N7 Production go-live script `scripts/deploy-live.sh <tag>` (backup → migrate → seed reference
      data only → smoke) — DO NOT run it; Nasser decides go-live.
Acceptance → write final HANDOVER.md (Arabic: URLs, logins, «جرب كده» script for each role, go-live
checklist, what Nasser must still provide), set VERSION 1.0.0, tag v1.0.0, create ALL_DONE.flag.
