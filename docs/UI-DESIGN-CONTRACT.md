# UI-DESIGN-CONTRACT.md — UI locked to the approved prototype

Source of truth: `reference/Main.dc.html` (teacher/parent app: tabs السور · المصحف · تسميع · التقييم)
and `reference/Garden.dc.html` (child garden). They are Design-Component pages: read the markup and the
`renderVals()` logic as the spec (they need a runtime to open; do not try to run them). Rebuild in
Blade + Livewire + Tailwind with the tokens below. No other UI kit, no new colours.

## Tokens
| Token | Hex | Use |
|---|---|---|
| ink | #13261F | text |
| deep | #123B2E | header, primary buttons, active pills |
| green | #1E6B47 | "متين", success, positive numbers |
| mint | #E3F0E8 | active nav item bg, success notes |
| gold | #E3A53A | "يراجَع", avatars, highlights |
| gold-ink | #8A5A0B | text on gold-ish backgrounds, warnings |
| ornament | #B7862B | ayah markers ﴿﴾, Mushaf frame |
| red | #B4310A | "بيتنسي", errors, نسيان |
| sand | #DDD9CE | "لسه" (not memorised) |
| paper | #F7F5EF | app background |
| page | #FFFDF6 | Mushaf page |
| muted | #55645D | secondary text (passes 4.5:1 on white) |
| line | #E4E1D8 | borders |
| garden-bg | #EAF3E6 | child garden background |
Error-type colours come from the `error_types` table (seed values in CLAUDE.md §4).

## Type & layout
- UI font IBM Plex Sans Arabic — ship weights 400 and 600 only (prototype's 500/700 map to 400/600); Mushaf font Amiri Quran (≥22px mobile, line-height ≥2).
- RTL, Arabic-Indic digits through ONE helper (numbers, dates, percentages, ayah markers).
- Radius: cards 14–16px, tiles 10–12px, pills 999px, buttons 12px. Touch targets ≥ 44px.
- Mobile shell (390px first): deep header with child avatar + name + "٩ سنين · حلقة · محفظ" + count
  chip; scrollable main; bottom nav 4 items (icon + label, active = mint bg + deep text).
  Child switcher = bottom sheet opened by tapping the header.
- Admin shell (desktop): RTL sidebar on deep background; main items bold white, sub-items lighter weight
  white/light (never near-black on deep); collapses to a drawer at < 1024px.

## Components (exact behaviour from the prototype)
- **count-tile** ×4 (متين/يراجَع/بيتنسي/لسه): swatch + number + label.
- **filter-pill**: active = deep bg + paper text; inactive = white + line border.
- **surah-row**: name + "رقم · n آية" (74px column) + wrap of 15px segment cells coloured by category;
  selected row mint bg.
- **selected-surah card**: deep 2px border, segment bars (range label, bar, % label coloured), segmentation
  panel (size pills ٥/١٠/١٥/٢٠ + "تقسيم يدوي" + who-decides pills + explanatory line), primary button.
- **mushaf page**: page bg, 3px double ornament border, deep surah banner with gold-tinted title, basmala
  line, justified text, tappable ayah spans, overlay tint (mint/light gold/light red).
- **tasmee ayah item**: tappable block, selected = light gold + gold inset ring, error chips under the ayah.
- **error buttons**: 2-column grid, coloured, label + cost.
- **score badge**: 64px, colour by grade (green ≥9, gold-ink ≥7.5, red otherwise); when adjusted,
  a third small line «آلي ٧».
- **score adjust row** (under the error buttons, as in the prototype): label «تعديل الدرجة», − / + buttons
  (44px, step 0.25 in the real app — the prototype steps 0.5), current delta, reset link; reason chips
  appear only when delta ≠ 0.
- **ayah split editor** (not in the prototype — build from this spec): bottom sheet titled
  «قسّم الآية ٢٨٢»; words flow RTL in Amiri Quran 22px with a 28px tappable gap between words; a cut
  shows as a gold vertical bar with a scissors icon; parts get alternating mint / light-gold
  backgrounds and a caption «جزء ٢ · ٣٣ كلمة»; buttons «تقسيم مقترح», «امسح التقسيم», primary «حفظ».
- **word-precision tasmee**: long-press an ayah block → words become tappable chips; a word with an
  error gets the error colour underline; tap elsewhere collapses back.
- **eval hero**: deep card, round score badge coloured by level, level name, age band.
- **component row**: label, score, weight (with −/+ ONLY on the admin rubric page), progress bar, note.
- **peer strip**: grey dots for peers, gold dot with deep ring for the child, 50→100 scale.
- **garden tree**: trunk + 3 leaf circles sized by strength, card amber when "عطشانة".
- **mini player** (not in the prototype — build from docs/AUDIO.md §4): 56px bar docked above the
  bottom nav, deep bg, paper text; play/pause 44px, prev/next, range label + «٣ من ٥», expand chevron.
  Playing ayah = light gold bg; current word = 2px ornament underline. Repeat sheet uses filter-pills
  for counts/pause/speed.
- **toast / status note**: mint bg, deep text, role="status".

## PROTOTYPE-ONLY — DO NOT BUILD
- The +/− weight buttons on the teacher/parent evaluation tab (real editing lives in Admin → التقييم).
- Random demo data generators (`rnd`, `segStrength`) — real data only.
- The prototype's `segsOf()` segmentation formula — CLAUDE.md §5.1 (even distribution + ayah splits) wins.
- The 3 surah pills on the Mushaf tab (real app: full surah/page/juz navigation).
- The non-diacritised demo ayat text — real Mushaf text from docs/QURAN-DATA.md.
- The phone-sized fixed frame (real app is fluid).

## AZ credit footer (mandatory, not hideable)
One muted line on every page, login and PWA About: `تصميم وتنفيذ AZ For Trade & Marketing · az-eg.net`
(link https://az-eg.net, new tab) + `الإصدار vX.Y.Z · <build date>` (click → "ما الجديد" modal).
On the mobile shell it sits at the end of the scroll content (not over the bottom nav).

## Process
Screenshot each built screen at 390 and 1440 next to the prototype, save in docs/evidence/, fix
differences before ticking the item.

## UPDATE-03 W7 — approved new UI (design/{Main,Tasmee,Map,Mushaf,Tablet}.png) — this section wins over older sections
- Colours unchanged (deep #123B2E, green #1E6B47, gold #E3A53A, paper #F4F2EC / page #FFFCF3, text #13261F, muted #55645D, warn #8A5A0B on #FBF0DA, danger #A63A12 on #F8E3DA). Font: Cairo (UI), Digital Khatt (ayat), KFGQPC (surah band/title, basmala, juz/hizb marks).
- Radii: card 22 (hero 28, ayah card 26), button 16 (big actions 18), tile 14, icon tile 18, chips/pills full. Tailwind tokens: rounded-card 22px, rounded-btn 16px, rounded-tile 14px.
- Sizes: every tap target ≥ 48 px; primary actions 52–64 px tall (hero «كمّل الخطة» 60, task «اسمع/سمّع» 56, tasmee next/prev 60); tasmee tools 76 px; icons 26–32 px, always with a text label; icon tiles 56×56.
- Shell: phone (< 600) light header «أهلًا بيك» + name + bell (badge) + menu; child chips (h 48, active = deep, avatar gold) + dashed «+»; bottom nav 5: الرئيسية · السور · سمّع (raised 64 px deep circle) · المصحف · حسابي; content padded so nothing hides behind it. ≥ 600: 112 px deep side rail (gold «خُ» logo, icon+label items, حسابي at the bottom); ≥ 1024: two columns where the board shows them (home: plan | goal + stats + tiles). Chrome 80 safe: no container queries, no :has, no nesting, no flex-gap (space-x / margins).
- Components: plan hero (deep, progress ring 120 px gold arc, gold CTA); task card (icon tile by type: new mint/check, near gold/refresh, far red/book; next task = 2 px gold border + اسمع/سمّع; done = faded + check); stats card (3 numbers, dividers); quick tiles (icon tile + label, 112 px); tasmee ayah card (words = 48 px targets in Digital Khatt, error chips with per-ayah counts, live score, 3 tools, footer السابقة / الآية التالية → «خلص — شوف النتيجة» on the last ayah); surah row card (number tile coloured by state, plain words متين / محتاجة مراجعة / بدأ ينساها / بيتحفظ دلوقتي / لسه, strength bar; the active row shows segment bars); player dock (deep rounded 24 card above the nav, title row + big controls, gold 64 px play).
- Outlined buttons use the theme-aware accent (not deep) so they stay visible in dark mode.
