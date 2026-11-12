# UPDATE-06 — «خُطا» LIGHT + OFFLINE-FIRST (performance is a hard requirement again) → v1.6.0

Nasser 2026-11-12 23:09 (verbatim in docs/inbox/update-06-ref/NASSER-REQUESTS-2026-11-12d.md): the app became VERY heavy on
the same phone he used before; the core requirement was always: very light, minimum internet usage, preferably FULLY
OFFLINE, data uploaded whenever there is internet. THIS FILE WINS over earlier specs where different (incl. any
«rich only on good connection» rule). If UPDATE-05-ADD1 is not released yet, finish it first (1.5.1).
Standing rules: additive migrations only, never migrate:fresh/reseed, mysqldump before migrations, never artisan
optimize/config:cache on staging, protected group «عائلة عادل» untouched (TEST clones only), never type Quran text,
KFGQPC font files byte-for-byte (no subsetting/conversion), commit + push per item («UPDATE-06 Wn: …»).
Scope of offline: the DAILY learner / guardian / teacher flows (home + plan, Mushaf + audio, «كرّر واحفظ», marking plan
steps, manual & self tasmee, recording «سمّع بصوتك», surah map, التسميعات list, worship log). Admin / owner / group
settings / reports may stay online-only (show «محتاج نت» nicely).

## W0 — Measure first, find the regression (no code changes)
- Reference device profile: Playwright Chromium, Moto-G4-class CPU 4× slowdown, «Slow 4G» and «3G» throttling, 360×800.
- For every main screen, versions v1.2.0, v1.3.0, v1.4.1, current: transferred bytes (first visit / repeat visit), number
  of requests, JS / CSS / font / audio bytes, Livewire round-trips per typical action (open plan, mark step, flip page,
  play ayah, open tasmee), time to interactive, long tasks, JS heap, DOM node count on a Mushaf page, server TTFB.
- Table in docs/evidence/update-06/baseline.md + DECISIONS.md: which change made it heavy (fonts? per-word DOM? wire:navigate /
  @persist player? ASR polling? notification polling? images?). Fix the biggest offenders first.

## W1 — Hard budgets (enforced by a CI gate that FAILS the build)
- Repeat visit of any daily screen: 0 bytes of app shell from network (all from SW cache); data only as small JSON deltas.
- First visit (cold) of the app shell excluding Quran fonts/text pack: ≤ 250 KB transferred (gzip/br) total; JS ≤ 90 KB br
  per screen; CSS ≤ 30 KB br; no blocking web fonts (font-display swap / optional; Cairo subset already).
- Quran pack (text + page map + word timings index + Digital Khatt + KFGQPC fonts) downloaded ONCE, cached forever,
  versioned; show size and progress («تحميل المصحف للاستخدام بدون نت — ٢٫٤ م.ب»).
- Mushaf page: ≤ 1 500 DOM nodes, flip ≤ 100 ms on the reference device, no network request on flip.
- Interactions (mark step, flip, play, next ayah, tap word): no server round-trip in the UI path; < 100 ms response.
- No polling loops in the background (no Livewire wire:poll on daily screens; use push / visibility-based refresh).
- Gate: Playwright perf test on the reference profile + bundle-size check; fails on any budget breach.

## W2 — Offline-first app shell (service worker)
- Precache the shell of the daily screens + their JS/CSS + icons; navigation served from cache (stale-while-revalidate,
  versioned, «فيه تحديث جديد — حدّث» banner instead of silent reloads).
- Quran pack cached (W1); per-surah audio download stays (existing cap), plus «حمّل جزء عمّ / حمّل الخطة» buttons.
- Airplane-mode test: open the installed PWA cold with no network → every daily screen works with the learner's data.

## W3 — Local data + sync (write locally, upload when online)
- IndexedDB (small wrapper, e.g. idb-keyval or Dexie ≤ 30 KB) per signed-in user: learners he can see, their plans, segments
  + strength state, marks, tasmee sessions/results, worship log, settings, reciter choice, last page.
- Every write goes to IndexedDB first + an OUTBOX queue (uuid, type, payload, created_at, device id); sync on reconnect /
  app start / Background Sync where supported; idempotent server endpoints (uuid), batched, gzip, retries with backoff.
- Server → client: delta pull since last sync token (only changed rows), small JSON.
- Conflicts: append-only events for marks/tasmee/worship (no conflict); for editable fields last-writer-wins by timestamp +
  audit; the memory model recomputed server-side and pushed back, client shows the local estimate meanwhile.
- UI: tiny sync chip «✓ متزامن» / «⏳ ٣ مستنية نت» / «⚠ مشكلة — اضغط»; never block the user because of the network.
- Recordings («سمّع بصوتك») saved locally (opus 16–24 kbps mono, ~0.2 MB/min) and uploaded when online (chunked, resumable,
  Wi-Fi-only option); automatic evaluation runs after upload; result synced back.
- Auth offline: keep the session usable offline (long-lived device token); re-auth only when online and expired.

## W4 — Lighten the daily screens
- Replace Livewire on the HOT learner screens (home/plan, Mushaf, tasmee, map, التسميعات list) with light client rendering
  (Alpine.js + the local store from W3 + small JSON APIs). Keep Livewire/Blade for admin & settings screens.
- Mushaf: render from the cached page data; word spans only for the visible page; no re-render of the whole page per word
  highlight (toggle one class); markers/highlight with CSS only.
- Remove heavy things from daily screens: big images, animations off by default on low-end (prefers-reduced-motion,
  deviceMemory ≤ 2, Save-Data) → automatic «وضع خفيف»; flip animation only when cheap.
- KFGQPC fonts: load lazily (only when a surah band / title is on screen), cached forever; never block text rendering.

## W5 — Minimum internet usage
- «توفير البيانات» setting (auto-on when Save-Data / 2G-3G): audio 32–48 kbps option if available or per-ayah only on demand,
  no prefetch beyond the next ayah on cellular, recordings upload on Wi-Fi only, images off.
- Show monthly data used by the app in settings (approx from SW byte counts).
- HTTP: brotli, long cache headers, immutable hashed assets, HTTP/2; JSON responses minimal fields.

## W6 — Regression + offline battery
- Full suite + route crawler + background playback + word highlight + push still green.
- Offline e2e: login online → go offline → use every daily flow (mark steps, tasmee, record, flip, play cached audio, worship) →
  come back online → everything synced, server state equals local, no duplicates.
- Perf gate (W1) green on the reference profile; before/after table vs W0 in HANDOVER.

## W7 — Release
VERSION 1.6.0, CHANGELOG + «ما الجديد», tag, push. HANDOVER-UPDATE-06.md (Arabic): what was heavy and why, the numbers
before/after, how offline works («حمّل المصحف»، علامة المزامنة), توفير البيانات, what still needs internet. Rewrite RESUME.md,
recreate ALL_DONE.flag.
