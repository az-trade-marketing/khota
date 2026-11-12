# UPDATE-04-ADD1 — Mushaf page: clean Tanzil-like layout + highlight that never hides text (Nasser 13:17, 3 screenshots)
Do it as part of UPDATE-04 W1/W2 (if W1/W2 are already committed, do it NOW as the next item, before W3).
Screenshots: docs/inbox/update-04-ref/add1/ — target-tanzil-maryam-p305.jpg (the look Nasser wants: «جميل ومتناسق
ومنظم زي كده») and current-bug-1/2-p594.jpg (our page now). VISUAL ITEM: rasterize our page next to the target for the
SAME pages (Maryam p.305, Al-Balad p.594, Al-Baqarah p.2, a page with sajda) at 360 and 412 px, all font sizes, both
themes → DECISIONS.md. Never mark done from a code test.

## Bugs in our page now
1. Words are spread with big gaps, lines look uneven; ayah markers sit detached on their own (marker ٢٠ alone on a line,
   ١٦/١٧ hanging at the right edge, half-cut markers ١٥/١٨) — the layout is not a natural text flow.
2. The ayah highlight is an opaque block + a thick underline bar; it covers the diacritics/letters of the lines above and
   below (e.g. «عَلَيْهِم» cut), the block edges stick out of the lines.
3. Big empty area under the last line of the page; a dark card peeks under the bottom nav.

## Required page layout (like the target)
- Page header row (small, muted): surah name (King Fahd title glyph) right · page number centre · «الجزء n» left
  (hizb/quarter mark only when it starts on that page). Surah band (KFGQPC) + basmala glyph at a surah start, as already shipped.
- Text = ONE natural inline flow per page: each word an inline <span> (no flex/grid, no fixed widths, no per-word
  margins/padding that change spacing), normal word spacing, text-align: justify, last line of a surah/page centred
  only when short; line-height ≈ 2.1–2.3 so marks never collide.
- Ayah end marker INLINE right after the last word of the ayah, same baseline/size as the text, glued to the word
  with a no-break wrapper (word + marker never split; a marker can never start a line or sit alone on a line).
- Page height follows its content (no forced empty area); next page separated by the thin «صفحة n» divider (keep).
- Bigger font sizes: same flow, just wraps more (no page-fixed lines) — never overflow, never horizontal scroll.

## Highlight that never hides anything
- Current ayah: translucent background (gold ~20–25 % alpha on light, ~30 % on dark) on the inline word spans with
  box-decoration-break: clone, drawn BEHIND the glyphs (no z-index above text, no opaque fill, no vertical padding that
  overlaps neighbouring lines), small radius. NO underline bars.
- Current word: text colour change (gold/brown) + optional slightly stronger background — no boxes, no size change,
  no layout shift.
- Tasmee error marks / tapped words: same technique (colour + translucent background), never covering adjacent lines.

## Keep our features, but outside the text flow
- Memorisation strength marks («العلامات اللي جنب الآيات لمواقف الحفظ», eye toggle «ثبات الحفظ»): show them as a thin
  coloured bar/dot in the page MARGIN aligned with the line where each segment starts/continues (green متين / gold
  محتاجة مراجعة / red بدأ ينساها), or a small coloured ring on the ayah marker — they must not change spacing or line
  breaks. Toggle on/off without reflow.
- Waqf / sajda / hizb marks from the font stay as they are.
- Compact top bar + mini player from W1 stay; nothing (player/nav/cards) overlaps the page text; remove the dark card
  peeking under the nav.
