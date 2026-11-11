# CLAUDE.md — «خُطا» Khota — Quran Memorization Management System (single Dar)

Built by AZ For Trade & Marketing. Single-tenant system for ONE Quran memorization house (دار تحفيظ)
for children. Web + PWA. Arabic-first (RTL), English optional later.

**Branding:** product name «خُطا» (Latin: Khota), tagline «خُطا — حفظ القرآن خطوة بخطوة». Domain
khota.app. The Dar's own name + logo (settings) appear next to the product name in the header,
login page, PWA splash and reports («خُطا · دار النور»). PWA name «خُطا», short_name «خُطا».
No product logo exists yet: use a text wordmark «خُطا» in the UI font, weight 600, deep colour,
with a small footsteps icon (inline SVG) — Nasser may replace it later via settings.

READ ORDER for every session: docs/AUTOPILOT-PROTOCOL.md → RESUME.md → docs/BUILD-PLAN.md → this file
→ docs/UI-DESIGN-CONTRACT.md → docs/PERFORMANCE-BUDGET.md → docs/QURAN-DATA.md → docs/AUDIO.md →
docs/DEPLOYMENT-BOOTSTRAP.md.

## 1. Product in one paragraph
The Dar manages halaqat (circles), teachers (محفظين), children, and parents. Instead of tracking
"pages memorised", the core is a **Surah Map**: every surah is split into **segments** (مقاطع); each
segment of each child has a live **memorisation strength** that decays with time and rises with good
recitations. The system builds a daily plan (new + near review + far review), tracks goals with a
forecast, records recitations (تسميع) error-by-error in seconds, evaluates children monthly with an
age-aware, admin-configurable rubric and peer comparison, includes a full Mushaf reader, and shows
children a motivating "garden" view. A parent can also act as the teacher for his own children.

## 2. Stack (fixed)
Laravel 12 (or latest 11.x if 12 unavailable), PHP 8.3 (lsphp83), MariaDB, Redis (queue+cache),
Livewire 3 + Alpine, Tailwind 3.4 — NOT v4, see docs/PERFORMANCE-BUDGET.md — (tokens from UI contract), spatie/laravel-permission,
spatie/laravel-activitylog, maatwebsite/excel, mpdf/mpdf (NEVER dompdf — Arabic shaping),
simplesoftwareio/simple-qrcode, Pest. PWA: manifest + service worker (Workbox or hand-written).
Fonts self-hosted in public/fonts: "IBM Plex Sans Arabic" (UI, OFL) and "Amiri Quran" (Mushaf, OFL).
No Google Fonts CDN in production.

## 3. Roles & access
| Role (key) | Arabic | Sees / does |
|---|---|---|
| owner | مالك النظام | everything; created by installer; Gate::before = true |
| admin | إدارة الدار | everything inside the Dar: settings, rubric, users, halaqat, reports |
| supervisor | مشرف | all halaqat read + evaluations; no settings |
| teacher | محفظ | only children in his halaqat: map, mushaf, tasmee, plans, goals, attendance, notes |
| parent | ولي أمر | only his own children: map, plan, reports, home recordings; if `family_teacher=true` on a child link he ALSO gets teacher actions for that child (tasmee, segmentation, goals) — "وضع الأسرة" |
| child | طفل | own garden, own plan, own badges, mushaf; NEVER peer comparison |

- A user may hold several roles (teacher who is also a parent).
- Children may exist WITHOUT a halaqa (family-only learner taught by the parent).
- Child login: from the parent account ("switch to child view") and optionally a 4-digit child PIN on
  a shared device. Children have no email.
- Onboarding without email: admin adds a teacher/parent by name + Egyptian mobile (normalised,
  unique) → the system creates a one-time invite link (72 h) that the admin sends with a wa.me
  button; the user sets his own password. Login = mobile + password. Forgot password = admin (or the
  teacher for his parents) issues a new invite link; when WhatsApp Cloud API is configured the link is
  sent automatically. Rate-limit logins; lock after 8 failures for 15 min.
- First login of a guardian: must accept the privacy notice for each child (`consents` row) before
  any child data is shown. Admin can export or permanently delete one child's data (with audit).
- A child moved to another halaqa keeps all history; the old teacher loses access immediately.
- Permission seeder runs on every deploy and syncs owner+admin with ALL permissions.
- Route-crawler test per role: owner zero 403/500; teacher cannot open another halaqa's child by URL;
  parent cannot open another family's child by URL (404/403, no data leak).

## 4. Domain model (tables — additive migrations only once Milestone 1 exists)
- `settings` (key/value JSON): dar_name, dar_logo, dar_phone, default_segment_size (10),
  short_surah_threshold (segment_size+4 ayat → single segment), daily caps, week start (Saturday),
  timezone Africa/Cairo, whatsapp config, report day.
- `halaqat`: name, teacher_id, schedule (days + time), gender (boys/girls/mixed), active.
- `children`: code (CH-0001), name, birth_date, gender, photo, halaqa_id nullable, joined_at,
  status, notes, child_pin_hash nullable.
- `guardians` (parent ↔ child pivot): user_id, child_id, relation, is_primary, `family_teacher` bool.
- Quran reference (read-only, imported once — see docs/QURAN-DATA.md): `surahs` (1..114: name_ar,
  ayat_count, revelation, page_start, juz_start), `ayat` (6236 rows: surah_no, ayah_no, text_uthmani,
  page, juz, hizb_quarter).
- `ayah_words` (read-only, derived at import — docs/QURAN-DATA.md): surah_no, ayah_no, word_no (1..n),
  text, char_start, char_end. Used for word-level splitting, word-level errors and the "pages" measure.
- `segment_plans`: child_id, surah_no, mode (`size`|`manual`), segment_size, set_by_user_id,
  set_by_role (teacher|parent|admin), updated_at. Absent row → dar default.
- `ayah_splits` (word-level split of ONE ayah, per child): child_id, surah_no, ayah_no,
  split_after_words (json array of word_no, ascending, e.g. [31,64,97]), set_by_user_id, set_by_role.
- `segments`: child_id, surah_no, idx, ayah_from, word_from, ayah_to, word_to (word_* always filled:
  1 and the ayah's last word for whole-ayah boundaries), status (`none`|`learning`|`memorised`),
  memorised_at, stability_days (float), last_quality (0..1), last_reviewed_at.
  Re-segmenting rule: when a plan or split changes, new segments are built; each new segment inherits
  the WEAKEST strength among old segments it overlaps by (ayah, word) position (never inflate); keep
  old rows soft-deleted.
- `segment_reviews` (history, enables recalculation): segment_id, recitation_id, score_used,
  stability_before, stability_after, reviewed_at.
- `recitations` (تسميع): child_id, recorded_by, role_context (teacher|parent), kind
  (`new`|`near_review`|`far_review`|`test`), surah_no, ayah_from, word_from, ayah_to, word_to,
  segment_ids (json), `auto_score` (0..10, computed from errors), `final_score` (0..10, what every
  calculation uses; = auto_score unless adjusted), adjusted_by, adjusted_role, adjust_reason,
  adjusted_at, grade (from final_score), duration_sec nullable, notes,
  source (`halaqa`|`home`|`audio_review`), recorded_at, offline_uuid (unique, PWA sync idempotency).
- `recitation_errors`: recitation_id, ayah_no, word_no nullable (set when the teacher taps a word or
  when the ayah is split), error_type_id, note.
- `consents`: guardian user_id, child_id, policy_version, accepted_at, ip. `invites`: user_id,
  token hash, channel, expires_at, used_at.
- `error_types` (admin-editable): name_ar, cost, color, sort. Seed: نسيان 1.0 #B4310A · تردد 0.5 #8A5A0B ·
  لحن جلي 1.0 #6B2E8F · لحن خفي 0.25 #2C5E8A · تنبيه 0 #55645D.
- `grade_scale` (admin-editable, for one recitation score): ممتاز ≥9 · جيد جدًا ≥7.5 · جيد ≥6 · يعاد <6.
- `goals`: child_id, title, target_type (`surah_range`|`juz`|`segments`|`whole_quran`),
  target payload, start_date, due_date, status, created_by.
- `attendance`: halaqa_id, child_id, date, status (present|late|absent|excused), note.
- `home_recordings`: child_id, uploaded_by, surah_no, ayah_from, ayah_to, file path (storage, private),
  duration, status (`pending`|`reviewed`), reviewed_recitation_id.
- Evaluation config (admin-editable): `age_bands` (name, min_age, max_age, expected_pages_month,
  expected_new_segments_month nullable), `eval_components` (key, name_ar, weight, active) with keys
  `quality`, `achievement`, `retention`, `commitment`; `eval_levels` (name_ar, min_score, color).
  Seed: ٥–٧: 2 pages · ٨–١٠: 6 · ١١–١٣: 10 · ١٤+: 15; weights 40/30/20/10; levels ممتاز ≥90,
  جيد جدًا ≥80, جيد ≥65, يحتاج متابعة <65.
- `evaluations` (monthly snapshot): child_id, period (YYYY-MM), age_band_id, component scores json,
  weights json (copy at time of calc), final_score, level, percentile_age, percentile_halaqa,
  percentile_dar, teacher_comment, locked_at, locked_by.
- `fees` (simple, optional module toggle): child_id, period, amount, paid_amount, paid_at,
  method (cash|instapay|wallet|other), receipt_no, collected_by. No online gateway in phase 1.
- Audio library tables (`reciters`, `ayah_audio`, `ayah_audio_words`, `listening_tasks`,
  `listening_log`) — docs/AUDIO.md §2.
- `badges` + `child_badges`, `notifications`, `whatsapp_numbers`, `message_log`, activity log.

## 5. Core algorithms (implement EXACTLY; unit-test every formula with fixed numbers)
### 5.1 Segmentation
Three levels: surah → segments (groups of ayat) → optional parts of a single long ayah (by words).
- **Size mode**, applied to a run of n consecutive whole ayat:
  if n ≤ segment_size + 4 → one segment. Else count = ceil(n / segment_size), base = floor(n / count),
  r = n mod count → the first r segments get base+1 ayat, the rest get base (even distribution).
  Examples (size 10): Al-Fatiha 7 → 1 segment; Al-Mulk 30 → 3 × 10; Al-Baqarah 286 → 29 segments
  (25 of 10 ayat then 4 of 9 ayat).
- **Manual mode**: user picks the start ayah of each segment; validate contiguous full coverage.
- **Ayah split (word level)**: any ayah can be split into parts at chosen word boundaries
  (`ayah_splits`). Each part of a split ayah is ITS OWN segment (never merged with neighbours), and the
  ayat before/after it are segmented as separate runs. Example: Al-Baqarah size 10 with 2:282 split
  into 4 parts → run 1–281 = 29 segments (20 of 10 then 9 of 9), + 4 part-segments, + run 283–286 = 1
  segment → 34 segments.
  - Split editor (Mushaf or surah card → "قسّم الآية"): the ayah is shown word by word; tap the gap
    after a word to add/remove a cut. Offer "تقسيم مقترح": for an ayah longer than
    `long_ayah_words` (setting, default 40 words) propose cuts at the waqf (pause) marks closest to
    equal parts of ≈ `ayah_part_words` (default 30). Minimum part = 3 words. Never cut inside a word.
  - Parts are labelled «آية ٢٨٢ — جزء ٢ من ٤ (كلمة ٣٢–٦٤)» and show their own strength.
- Who may set plans and splits: admin, teacher of the child's halaqa, or a guardian with
  family_teacher=true. Every change is audited (who, role, old→new). Plans/splits are per child.
- The prototype's `segsOf()` uses an older formula — THIS section wins.

### 5.2 Strength (memory model)
```
quality      = segment score of the last review / 10            (0..1)
elapsed_days = now - last_reviewed_at (fractional days)
strength     = (0.4 + 0.6 * quality) * 0.75 ^ (elapsed_days / stability_days)     (0..1)
   → stability_days = how many days a perfectly recited segment stays "متين".
On a new recitation covering the segment with segment score q (0..10):
  q >= 9.5 → stability *= 2.5
  q >= 8   → stability *= 2.2
  q >= 6   → stability *= 1.3
  q <  6   → stability  = max(2, stability * 0.5)
  clamp stability to [2, 180]; first time memorised: stability = 3 (no multiplier on the first review)
  last_quality = q/10, last_reviewed_at = recorded_at; write a segment_reviews row.
Category: strength ≥ 0.75 متين (#1E6B47) · ≥ 0.5 يراجَع (#E3A53A) · > 0 بيتنسي (#B4310A) · none لسه (#DDD9CE)
```
Fixed-number tests (tolerance 0.001): q 10, stability 3, elapsed 3 → 0.750; elapsed 7.2 → 0.501;
q 7, elapsed 0 → 0.820; q 7, stability 3, elapsed 1 → 0.745; q 8.5, stability 6.6, elapsed 2 → 0.834;
q 5, elapsed 0 → 0.700 (a failed recitation is never "متين").

Per-segment score: errors are attributed to the segment containing their (ayah, word) position
(an error without word_no on an unsplit ayah belongs to that ayah's segment; a split ayah is shown as
separate part blocks in tasmee so every error has a part). segment auto score = 10 − Σ cost of its
errors (min 0); overall auto_score = 10 − Σ all costs (min 0). Test: 3 segments, 2 errors in seg 2
(1 + 0.5) → overall 8.5; seg1 10, seg2 8.5, seg3 10.
If the recitation is adjusted (§5.6) by delta = final_score − auto_score, every segment score is
shifted by the same delta and clamped to 0..10.

### 5.3 Daily plan (per child, computed at 03:00 Cairo by scheduler + on demand)
- New: next ayat after the furthest memorised point along the child's goal direction (default from
  An-Nas backwards to Al-Baqarah = "من الناس للبقرة"; admin can set "from Al-Fatiha forward" per child),
  amount = goal daily pace (5.4) or the child's age-band default converted to ayat.
- Near review (ربط): all segments memorised in the last 7 days.
- Far review: the N weakest memorised segments not in near review, N = `far_review_daily`
  (setting, default 3, editable per child). Ties → oldest last_reviewed_at.
- Plan items are clickable → open Mushaf at that range → "سمّع" button.

### 5.4 Goals & forecast
- remaining_ayat for the target; days_left = working days (halaqa schedule days, or 6/7 if no halaqa)
  until due_date; daily_pace = ceil(remaining/days_left) shown as ayat and ≈ pages (use `ayat.page`).
- actual pace = new ayat memorised per working day over the last 28 days (min 7 days of data, else
  "لسه بدري نتوقع").
- forecast_date = today + remaining / actual_pace working days. Status: on_track if forecast ≤ due,
  at_risk if ≤ due + 14 days, behind otherwise. Behind/at_risk → notification to teacher + parent.

### 5.5 Monthly evaluation (calculated on the 1st for the previous month, recalc allowed until locked)
- quality = average recitation `final_score` in the period × 10 (0..100).
- achievement = min(100, pages_memorised_in_period / band.expected_pages_month × 100); pages measured
  by words: Σ over Madani pages (words newly memorised on the page / words on the page), so parts of
  a split ayah count proportionally. Age = age at period end.
- retention = average strength of all memorised segments at period end × 100.
- commitment = attended sessions / scheduled sessions × 100 (excused counts as attended; family-only
  children: days with any recitation / expected days).
- final = Σ(score × weight) / Σ(active weights), rounded; level from eval_levels.
- Percentiles: % of children in the same group with a lower final (age band / halaqa / whole dar),
  computed only when the group has ≥ 5 children, else "مجموعة صغيرة".
- Worked test: quality 88, achievement 100 (7 pages vs 6 expected), retention 84, commitment 92,
  weights 40/30/20/10 → 35.2 + 30 + 16.8 + 9.2 = 91.2 → 91 → ممتاز.
- Admin can change bands, weights, levels any time; locked evaluations keep their stored copies.
- Children never see peers. Parents see percentiles for their own child only (no names).

### 5.6 Manual adjustment of a recitation score (المحفظ أو ولي الأمر)
The computed score is a suggestion; the human may correct it.
- On the tasmee screen (before or after saving) a stepper «تعديل الدرجة» changes `final_score` in
  steps of 0.25 within 0..10; the badge shows the final score and, when adjusted, a small «آلي ٧».
  Optional reason chips: «أداء أحسن من الأخطاء المسجلة» · «تجويد ممتاز» · «تشجيع» · «أخطاء لم تُسجَّل» · «أخرى» (+ note).
- Who: the user who recorded the recitation (teacher, or a guardian with family_teacher=true / a
  parent on a home recitation he recorded), the child's halaqa teacher, supervisor, admin. A parent
  can NOT change a score recorded by the halaqa teacher.
- Limit: setting `max_manual_adjust` (default 2.0 points up or down from auto_score; admin may set
  0 = disabled or null = unlimited). Admin/supervisor are not limited.
- Window: until the month's evaluation of that child is locked.
- Effects: grade recomputed from final_score; segment scores shifted (§5.2); stability recalculated
  by REPLAY: for each affected segment take `stability_before` of that review from segment_reviews,
  re-apply the multiplier with the new segment score, then re-apply every later review of that
  segment in order. Unlocked evaluations recalc. Everything audited (old → new, who, role, reason).
- Transparency: lists and reports show a «معدّل» tag; admin report "الدرجات المعدّلة" (per teacher /
  parent: count, average delta) so the Dar can spot systematic inflation.
- Tests: auto 7 → adjust to 8.5 within limit OK; to 9.5 rejected for a teacher (delta 2.5 > 2) but
  allowed for admin; adjusting 5.5 → 6.5 on the latest review changes stability from ×0.5 to ×1.3 of
  stability_before; parent adjusting a teacher's recitation → 403.

## 6. Screens (map to prototype tabs — see UI contract)
Teacher/parent mobile-first app (PWA) — bottom nav: السور · المصحف · تسميع · التقييم; header =
current child (child switcher sheet: my halaqa list / my children).
1. **خريطة السور** (prototype tab السور): filters (جزء عمّ / تبارك / قد سمع / كل السور / by juz picker),
   4 count tiles, surah rows with segment cells, selected-surah card with segment bars, segmentation
   panel (size pills + manual editor + "who decides"), "افتح في المصحف".
2. **المصحف**: full Mushaf (§7) with strength overlay toggle, ayah tap info, "سمّع", listen +
   «كرّر واحفظ» repeat mode with the docked mini player (docs/AUDIO.md).
3. **تسميع**: ayah list for the chosen range (a split ayah appears as one block per part), tap ayah
   or part → error type buttons; optional word precision: long-press an ayah to expand it word by word
   and tap the wrong word. Live score/grade, undo, score adjust stepper (§5.6), kind selector
   (new / near / far / test), notes, save. Works offline (queued, offline_uuid).
4. **التقييم**: monthly card, components with weights (read-only for teacher/parent; editable on the
   admin settings page — the prototype's +/- buttons are a DEMO of the admin page), age-band table,
   peer comparison strip with group pills.
5. **الهدف وخطة اليوم**: goal card + forecast + 3 plan blocks (from first prototype iteration).
6. **بستان الطفل** (Garden artboard): trees per surah (size/colour by average segment strength),
   streak, encouragement line (self-comparison: this week vs last week), badges.
Admin web (desktop-first, responsive): dashboard (today's sessions, attendance, at-risk children,
halaqa comparison), halaqat, teachers, children (+ import from Excel template), parents & links,
attendance sheet per session, evaluations (calculate, review, comment, lock, print), settings (dar
profile, segmentation defaults, error types, grade scale, age bands, weights, levels, plan caps,
WhatsApp numbers, fees toggle), reports (per child PDF, per halaqa, export Excel), certificates,
home-recordings review queue, audit log, users & roles.
Parent: children cards → each child's map/plan/goal/evaluation, upload home recording (in-browser
recorder, max 10 min, m4a/webm/mp3, stored private), weekly report history.

## 7. Mushaf reader (requirements)
- Text: Tanzil Uthmani (verbatim, see docs/QURAN-DATA.md), font Amiri Quran self-hosted.
- Views: by surah (default, continuous) and by Madani page (604) using `ayat.page`; juz/hizb jump;
  surah search with Arabic normalisation; last position remembered per user.
- Ayah markers ﴿n﴾ with Arabic-Indic digits; basmala shown before every surah except At-Tawbah;
  Al-Fatiha's basmala is ayah 1 (do not duplicate).
- Overlay (toggle): ayah background tint from the child's segment strength.
- Tap ayah → sheet: strength, last review, errors history on this ayah, "سمّع من هنا".
- Text is NEVER typed or generated — only rendered from the imported table. A guard test asserts
  6236 rows and the per-surah counts in docs/QURAN-DATA.md.
- Footer attribution on the Mushaf screen: "نص المصحف: مشروع تنزيل tanzil.net — نُسخ كما هو بدون تعديل".
- Reciter audio, text–audio sync and the «المصحف المعلم» repeat mode: docs/AUDIO.md (self-hosted
  per-ayah library imported from packs Nasser provides; nothing is fetched from third-party sites at runtime).

## 8. Notifications & WhatsApp
- In-app notifications always. Weekly parent report (configurable day, default Thursday 18:00):
  memorised this week, recitation average, strength summary, plan for next week, teacher note.
- WhatsApp via Meta Cloud API (AZ standard: Coexistence; «ربط واتساب» admin page supporting several
  numbers each assigned to services: reports / alerts / OTP). Template messages need Meta approval →
  until a number + approved template exist, the report page offers "إرسال عبر واتساب" using a
  wa.me link with the prefilled Arabic text + a signed report link (expires 14 days). Log every send.
- Report link page: public, signed, read-only, child's own data only, noindex.

## 9. PDFs (mPDF, Arabic shaping verified by rasterising)
Child monthly report, halaqa report, certificate (surah / juz completed; admin-designed title text,
dar logo), attendance sheet. A4 footer: `نظام من تصميم وتنفيذ AZ · az-eg.net · vX.Y.Z`.

## 10. Non-functional
- docs/PERFORMANCE-BUDGET.md is BINDING (old/weak Android phones) and overrides any looser number here.
- Arabic-Indic digits in UI via one helper; dates Hijri+Gregorian toggle (display only, store Gregorian).
- RTL everywhere; 390px first for teacher/parent screens; admin works at 390 and 1440.
- Children's data is private: storage private disk for photos/audio, signed URLs, no indexing
  (X-Robots-Tag noindex on everything except the login page), activity log on every data change.
- Passwords: owner/admin forced change on first login; TOTP optional for admin (setting).
- One shared form normaliser (''→null, numeric strings → numbers, "on" → bool) before every DTO.
- No native alert/confirm/prompt (grep test). One searchable select with Arabic normalisation.
- Backups: nightly mysqldump + storage tar, 14 days, sanity check (non-empty, size ≥ 50 % of
  previous) → BLOCKED.md + admin notification on failure. Off-server copy: `scripts/backup.sh` pushes
  the encrypted dump with rclone when `BACKUP_REMOTE` is set in .env (Nasser supplies the remote
  later); until then HANDOVER lists it as an open go-live item.
- Home recordings: max 10 min / 15 MB each, auto-deleted `audio_retention_days` (default 90) after
  review; storage usage shown on the admin dashboard.
- Performance on old Android phones: Mushaf renders one surah/page at a time (never 6236 ayat in
  the DOM), surah map virtualises rows, every teacher screen usable on a 3G connection (< 150 KB JS
  per screen after gzip, fonts preloaded and cached by the service worker).
- In-app help: one short Arabic "إزاي أستخدم الشاشة دي" sheet per main screen and a printable
  2-page quick guide per role (admin, teacher, parent) generated as PDF.
- tests/TestCase.php guard: refuse unless sqlite :memory: / APP_ENV=testing / no cached config.
  NEVER run `artisan optimize` / `config:cache` on staging.
- AZ credit footer + version on every page/login/PWA about: `تصميم وتنفيذ AZ For Trade & Marketing · az-eg.net`
  (link https://az-eg.net, new tab) + `الإصدار vX.Y.Z · <build date>` (click → "ما الجديد"). Not hideable.
  SemVer from `VERSION` file; first ALL_DONE = v1.0.0.

## 11. Seed data
- Staging: demo story from the prototype — Dar "دار النور لتحفيظ القرآن" (demo name), halaqa "حلقة الفجر"
  with teacher "الشيخ محمود", child "يوسف أحمد" (9 years) + 23 more children across 3 halaqat and all
  age bands, 2 family-only children taught by their parent, 3 months of recitations so maps, plans,
  goals, evaluations and percentiles all show real variety. Demo logins listed in HANDOVER files.
- Production: EMPTY except the owner account, settings defaults, error types, scales, bands, Quran
  tables. First admin login opens a short setup wizard (dar name, logo, phone, halaqat, teachers).

## 12. Out of scope (phase 1) — do not build, no stubs
Multi-tenant / subscriptions / online payments; native store apps; AI recitation correction;
automatic alignment of a CHILD's own recording with the text; Egyptian e-invoicing.
