# Changelog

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
