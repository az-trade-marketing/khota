# Changelog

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
