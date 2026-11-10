# PERFORMANCE-BUDGET.md — "very light" is a hard requirement (BINDING)

The app must run on the oldest, weakest Android phones still in use. These numbers override any
looser statement elsewhere. A screen that breaks a budget is NOT done.

## 1. Support floor
- Android 5+ with Chrome / Android System WebView **80 or newer** (Feb 2020), 1 GB RAM, 4-core
  1.3 GHz CPU, 2G/3G network, 480×800 screen.
- Below Chrome 80 or with the service worker unavailable: login, surah map, Mushaf reading, tasmee and
  reports still work online (progressive enhancement); offline queue / install / audio offline are extras.
- TLS: phones older than Android 7.1.1 do not trust Let's Encrypt certificates. If
  `/home/nasser/Uploads/khota/ssl/` contains a commercial certificate (cert + key + chain), install
  THAT on both sites instead of Let's Encrypt; otherwise use Let's Encrypt and state in HANDOVER that
  the effective floor is Android 7.1.1+ until Nasser supplies one.

## 2. Build rules
- Tailwind **3.4** (NOT v4 — v4 needs Chrome 111+). PostCSS autoprefixer with
  `browserslist: ["chrome >= 80", "android >= 5", "ios >= 13", "firefox >= 78"]`.
- Vite `build.target: 'chrome80'`. No top-level await, no private class fields in shipped code unless
  transpiled.
- CSS forbidden: `:has()`, container queries, `color-mix()`, CSS nesting, `@layer` in shipped CSS,
  `aspect-ratio` without fallback, `gap` on FLEX containers (Chrome < 84) — use Tailwind `space-x-*` /
  `space-y-*` or grid (`gap` on grid is fine), `inset` shorthand (use top/right/bottom/left),
  `backdrop-filter`, large `box-shadow` blur on scrolling lists, `position: sticky` inside tables.
- JS forbidden on teacher/parent/child screens: chart libraries, animation libraries, moment/lodash,
  date pickers libraries (use native inputs), icon fonts (inline SVG only), Web Audio API.
- Lint gates in the test suite: `eslint-plugin-compat` and `stylelint-no-unsupported-browser-features`
  against the browserslist above → zero errors.

## 3. Budgets per teacher / parent / child screen (gzip, first load, cold cache)
| Item | Budget |
|---|---|
| HTML document | ≤ 40 KB |
| CSS total | ≤ 25 KB |
| JS total (Livewire + Alpine + app) | ≤ 110 KB |
| UI font | 2 weights only (400, 600), Arabic subset, woff2, ≤ 70 KB each, `font-display: swap` |
| Mushaf font (Amiri Quran) | loaded ONLY on Mushaf / tasmee / split editor |
| Images above the fold | ≤ 30 KB total; child photos 96×96 webp ≤ 8 KB (initials avatar by default) |
| Requests on first load | ≤ 14 |
| DOM nodes | ≤ 1,200 (≤ 1,800 on the Mushaf page view) |
| Livewire round-trip payload | ≤ 15 KB; no polling anywhere (use events / manual refresh) |
| Server time (TTFB) | ≤ 300 ms on staging for every main screen with the demo data |
Admin desktop pages: JS ≤ 250 KB gzip (a small chart lib allowed there only, lazy-loaded).

## 4. Rendering rules
- Surah map: default filter = one juz (never all 114 surahs at once); «كل السور» is paged by juz with
  lazy loading on scroll (IntersectionObserver with a plain "المزيد" button fallback).
- Mushaf: one surah section or one page in the DOM at a time; previous/next loaded on demand; ayah
  words are NOT wrapped in per-word elements unless the split editor / word-precision tasmee / word
  highlight is active for THAT ayah (wrap on demand, unwrap after).
- Lists use server pagination (20 rows) — no client-side tables with hundreds of rows.
- No CSS/JS animations longer than 200 ms; respect `prefers-reduced-motion`; garden trees are static SVG.
- Tap response: every tap shows feedback within 100 ms (Alpine local state first, then Livewire).
- «وضع خفيف» (per user, auto-suggested when `navigator.deviceMemory <= 1` or `saveData`): no photos,
  no strength overlay tint on the Mushaf (dots instead), no word highlight, audio 32 kbps, no preloading.

## 5. Offline storage discipline
Service worker precache ≤ 600 KB (shell + fonts). Quran text cached per surah on first open (not all
at once). IndexedDB only for the tasmee queue and small prefs. Audio offline cap per AUDIO.md §7.

## 6. How it is verified (evidence in docs/evidence/perf/, numbers in DECISIONS.md)
- `scripts/perf-check.mjs` (Playwright + Chromium in /opt): CPU throttle 6×, network "Slow 3G"
  (400 kbps, 400 ms RTT), viewport 360×640, for each main screen and role → records transfer sizes,
  request count, DOM node count, time to interactive; FAILS the run when a budget is exceeded.
- Lighthouse mobile performance ≥ 90 on: login, surah map, Mushaf, tasmee, plan, garden, parent home.
- Compatibility smoke: run the same flows in a Chromium 80 build if obtainable on the server; if not,
  rely on the lint gates and say so in HANDOVER («محتاج تجربة على موبايل قديم حقيقي») — Nasser tests on
  a real old phone before go-live.
- The check runs at the end of EVERY phase (acceptance line), not only at the end of the project.
