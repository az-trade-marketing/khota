# UPDATE-06 W0 — baseline (measured 2026-11-12, no code changes)

Reference device: Playwright Chromium, 360×800 mobile, **CPU 4× slowdown**, network **Slow 4G** (150 ms RTT, 1.6 Mbps) and **3G** (562 ms RTT, 1.44 Mbps).
Login as the demo parent (child 1). Cold = brand-new device (no HTTP cache, no service worker). Warm = immediate repeat visit.
Raw JSON: `baseline-<version>-<net>.json` (script: `scripts/perf-baseline.mjs`). Old versions ran from their git tags in worktrees
(`php artisan serve`, same DB, own cache prefix) — that server sends JS/CSS/HTML **uncompressed and without cache headers**, so
for v1.2–v1.4 the text bytes and «warm» columns are not comparable; fonts (binary), DOM and CPU are. Gzip sizes of each
version's own bundle are listed separately.

## Mushaf page (the screen Nasser uses most) — Slow 4G, cold

| | v1.2.0 | v1.3.0 | v1.4.1 | current 1.5.1 |
|---|---|---|---|---|
| font bytes | **166 KB** | **1 977 KB** | **1 977 KB** | **1 476 KB** |
| load (s) | 2.7 | 12.0 | 12.2 | 8.4 |
| long tasks (CPU, ms) | 641 | 1 354 | 1 744 | 1 979 (warm 1 410) |
| DOM nodes | 413 | 493 | 875 | 1 208 |
| JS heap (MB) | 7.7 | 7.6 | 11.4 | 14.0 |
| flip page | 1 Livewire round-trip, 44 KB | 47 KB | 59 KB | 14 KB |
| play 8 s of audio | 182 KB | 309 KB | 320 KB | 262 KB |

Current on **3G** (rich fonts correctly skipped): Mushaf cold 218 KB (fonts 117 KB), load 2.7 s, long tasks 1.3 s (warm 0.9 s).

## Other daily screens — current 1.5.1, Slow 4G

| screen | cold KB (js / css / font / html) | warm KB | requests | TTFB ms | load cold / warm (s) | long tasks ms | DOM |
|---|---|---|---|---|---|---|---|
| home / plan | 149 (69 / 7.5 / 57 / 16) | 16 | 9 | 198 | 1.4 / 0.5 | 189 | 621 |
| surah map | 152 (69 / 7.5 / 56 / 19) | 19 | 9 | 264 | 2.3 / 0.8 | 439 | 919 |
| Mushaf | 1 576 (69 / 7.4 / 1 476 / 24) | 24 | 14 | 164 | 8.4 / 0.7 | 1 979 | 1 208 |
| tasmee | 433 (74 / 7.5 / 331 / 20) | 20 | 14 | 150 | 3.3 / 0.7 | 517 | 999 |
| evaluation | 148 (69 / 7.5 / 57 / 14) | 14 | 10 | 151 | 1.3 / 0.4 | 213 | 457 |

Bundle gzip (own build): app.js 69.5 KB (v1.2.0) → 71.5 (v1.3.0) → 72.0 (v1.4.1) → 72.6 KB (now) — includes Livewire + Alpine; CSS 6.4 → 8.2 KB.
JS is NOT the regression (+3 KB in five versions).

## What made it heavy (in order of impact)
1. **Quran fonts since v1.3.0 (UPDATE-03 W6)** — KFGQPC surah-name colour font **1.1 MB TTF**, surah-header 386 KB, symbols 173 KB, Digital Khatt 218 KB. The
   1.1 MB surah-name font is used in the **page header of EVERY Mushaf page**, not only at a surah start. The «rich fonts only on a
   good connection» rule (v1.3.0 W8) uses `navigator.connection.effectiveType`: a real 4G phone (even a slow one) reports «4g» → it
   downloads all of it; and nothing caches it «forever» explicitly (a cleared cache / SW update = again).
2. **CPU on the Mushaf page**: long tasks 0.6 s → 2.0 s. Causes: DOM ×3 (glued markers, per-ayah Alpine bindings, sheets/search/
   nav sheet markup always in the DOM), the fit-to-screen loop (up to 15 full re-layouts of Arabic text with Digital Khatt
   shaping, each one a long task on a slow CPU), justifyLast measuring, the flip animation.
3. **Every interaction is a server round-trip** (Livewire): flip page, mark a step, open a sheet — on 3G each is ≥ 0.6 s and fails offline.
4. **No offline-first**: repeat visits still fetch HTML (14–24 KB) + revalidate 9–14 requests; nothing works in airplane mode except
   downloaded audio.
5. Audio: 8 s of playback = 262 KB (std quality continuous track) — fine on Wi-Fi, heavy on cellular data.

Not the cause: wire:navigate/@persist (0 extra bytes), ASR polling (only on the voice screens, 3 s while waiting), notification
polling (none; the «التسميعات» list polls every 10 s only on that list — to be removed in W1).

---

# AFTER — v1.6.0 (UPDATE-06 W6, measured 2026-11-13, same script / device / account)
Raw: `baseline-v1.6.0-slow4g.json`, `baseline-v1.6.0-3g.json`. «warm» here = a repeat visit WITHOUT the service worker (as in W0);
the real repeat visit (installed app, service worker) is in the gate: 0 KB of app shell from the network (gate-w6.txt).

## Mushaf — Slow 4G, cold
| | 1.5.1 (W0) | **1.6.0** |
|---|---|---|
| transferred | 1 576 KB | **225 KB** |
| font bytes | 1 476 KB | **117 KB** (rich fonts only from «حمّل المصحف», once) |
| load | 8.4 s | **2.1 s** |
| long tasks (CPU) | 1 979 ms | **878 ms** |
| DOM nodes | 1 208 | 1 161 |
| JS heap | 14.0 MB | 15.8 MB |
| flip page | 1 Livewire round-trip, 14 KB, ≥ 0.6 s on 3G | **0 requests at the tap, ~85 ms at 4× CPU** (≈ 3 KB fetched afterwards in the background for the next pages) |
| play 8 s of audio | 262 KB | 257 KB (std); with «توفير البيانات» the 32 kbps files, one ayah ahead |

## Other daily screens — Slow 4G, cold (KB / load)
| screen | 1.5.1 | 1.6.0 |
|---|---|---|
| home / plan | 149 KB / 1.4 s | 156 KB / 1.4 s (JS +7 KB gzip: outbox, data saver, Mushaf module — cached once) |
| surah map | 152 KB / 2.3 s | 158 KB / 1.5 s |
| tasmee | 433 KB / 3.3 s | **223 KB / 1.8 s** |
| evaluation | 148 KB / 1.3 s | 154 KB / 1.4 s |

## 3G, Mushaf cold (3 quiet runs)
1.5.1: 218 KB, load 2.7 s, long tasks 1.3 s → 1.6.0: 222 KB, load 2.9–3.0 s, long tasks 0.7–0.8 s. (One run during server load gave 9.2 s — discarded, noted.)

## Interactions (W1 gate, CPU 4×)
| | 1.5.1 | 1.6.0 |
|---|---|---|
| mark a plan step (server 2 s away) | 2.2 s (waits for the server) | **≈ 20 ms** (local, synced later) |
| repeat visit — app shell from the network | 9–14 revalidations | **0 KB** |
| 20 s idle | polling on «التسميعات» | 0 requests |
| airplane mode | nothing but downloaded audio | plan, map, Mushaf (+flip), tasmee, recording, worship, downloaded audio — synced once online |
