# UPDATE-07 — «خُطا»: owner panel + new admin, Mushaf surah start (frame A), simple plan & split, certificates & medals → v1.7.0

Source: Nasser's notes 2026-11-12 23:49 → 2026-11-13 13:33 («نفذ القفل الابديت» = all designs below APPROVED).
Design references: docs/inbox/update-07-ref/design/*.png (+ .html for exact values; ignore /_blob font URLs there — use the
shipped font files). If UPDATE-06 is not released yet, finish it first (v1.6.0).
Standing rules: additive migrations only, never migrate:fresh/reseed, mysqldump before migrations, never artisan
optimize/config:cache on staging, protected group «عائلة عادل» untouched by seeders/tests (TEST clones only), NEVER touch
user #1 (owner — Nasser's own login), never type Quran text, KFGQPC files byte-for-byte, commit + push per item
(«UPDATE-07 Wn: …»). THE UPDATE-06 PERFORMANCE GATE IS LAW: every item must keep it green (no new heavy fonts/images,
no polling, daily screens offline-capable). Visual items: rasterize before/after (light + dark, 360 / 768 / 1280) →
DECISIONS.md; never mark done from a code test.

## W0 — Platform owner cannot see / control users across groups (Nasser 23:49)
«في المستخدمين والصلاحيات او اولياء الامور من اكونت الادمن انا مش قادر اتحكم فى الحاجات الجديده الى اتضافت و مش عارف اشوف حتى ال 6 اكونتات».
Cause (likely): admin «المستخدمين» screens are scoped to the ACTIVE group (GroupScope), the owner is not a member of
«عائلة عادل», and the new features (guardian-is-teacher, «ملفي أنا», individual accounts, temp password, tasmee review
rights, push status) have no controls in the owner's admin.
Required «لوحة المالك» (platform owner only, every action audit-logged):
- «كل المستخدمين» across ALL groups + individual accounts: search by name/mobile, filters (group, role, individual,
  adult «أنا» record, last login, never logged in, forced password change pending), columns: name, mobile, groups +
  role in each, children count, last login, status.
- User page: groups & roles per group (add/remove/change role, make group manager), children linked (guardian ↔ child,
  «ولي الأمر هو المحفظ» switch per child), «ملفي أنا» on/off + «اعرض حفظي في المجموعة», «اعمل كلمة سر مؤقتة»,
  suspend/activate, force logout, push devices status, recent activity/audit.
- Groups: list → open any group «كمالك» without being a member (read + manage), members, sub-groups, children,
  responsibles, settings; protected group «عائلة عادل» visible and manageable by the owner (that is Nasser's own group),
  never by automated tests.
- Children: «كل الأطفال» across groups with guardian(s), teacher(s), group(s); move/link/unlink.
- Feature controls per group (owner + group manager): automatic tasmee on/off + daily minutes + retention days, review
  window, guardian-is-teacher default, self sign-up rules for individuals, reminders defaults, storage quota.
- Group manager gets the same controls INSIDE his group (users, guardians, children, switches, temp password).
- Tests: owner sees and edits a member of a group he does not belong to; group manager cannot see other groups;
  crawler per role; no 403 on the owner's new screens.
- Checked 23:51: «عائلة عادل» = group #3; the owner (#1) IS a member with role admin; the six members (#44–#49) have
  role «parent» ONLY. The UPDATE-02 requirement was «أولياء أمور محفظين» each responsible for his own sub-group
  (guardian-teacher). Verify each has: own sub-group as responsible, children linked, guardian-is-teacher effective
  (UPDATE-05 W2) — if the role model needs a «guardian-teacher» role, migrate these six additively (backup, audit),
  never touching their memorisation data. Report before/after per member (no names in git — ids only).
- Make the active-group switcher obvious for the owner (he did not find the group's users): top-bar group chip with
  «بدّل المجموعة», and the owner's «كل المستخدمين» must not depend on the active group at all.
- Screenshot 23:54 (desktop, /admin): the admin area is still the OLD design (dark sidebar, «دار النور» fixed under the
  logo, old pages: الحلقات/المحفظين/الأطفال/أولياء الأمور/الحضور/تسجيلات البيت/التقييمات الشهرية/…), no visible group
  switcher, and none of the new features. Required: /admin rebuilt in the NEW design language (UPDATE-03 W7 tokens,
  Cairo, light theme default + dark), group chip + «بدّل المجموعة» at the top of the admin sidebar for the owner and
  multi-group managers, «لوحة المالك» section (all users / all groups / all children / platform settings / usage) on
  top for the owner, old «حلقات» wording replaced by groups/sub-groups wording everywhere, and links to the new feature
  controls. Dashboard cards per active group (children, sub-groups, today tasmee, «محتاج مراجعة», pending sync).
- 2026-11-13 00:12: Nasser set the platform owner (user #1) to log in with HIS real mobile + a new password (done by hand
  on the server). Never reseed / reset / overwrite user #1, never write its mobile into git/docs. ACCOUNTS-STAGING.txt:
  add a line «platform owner = user #1 (Nasser's own login, not listed)». Login must accept mobile OR email.

## W1 — Mushaf surah-start rendering bugs (Nasser 02:35, desktop screenshot, Yusuf p.235)
- QS basmala glyph (U+F023) renders horizontally stretched / squashed with lines through it → the page "fit/justify"
  logic is scaling or justifying the basmala line. Basmala and the surah band are BLOCK elements outside the justified
  text flow: no text-align justify, no scaleX/fit transform, fixed natural aspect ratio, centred, max-width ~80 % of page.
- Surah band (U+FB..) too small and not centred full-width: size it to ~90 % of the page width (font-size computed from
  width, keep aspect), centred; ▶ «استمع للسورة» button sits inside/next to it without shifting it.
- Large empty gap between band and basmala → compact vertical rhythm (band, 4–8 px, basmala, 4–8 px, first line).
- Last line of a surah (e.g. Hud ending «…عَمَّا تَعْمَلُونَ») is justified across the whole width with huge gaps →
  the last line of a SURAH is centred / natural spacing, never stretched (only page-internal lines are justified).
- Small Quranic marks that come as separate tokens in the Tanzil text (e.g. «ۦ», waqf marks) must stay attached to the
  previous word (no separate justified gap).
- Proof: pages 1, 2, 50, 235 (Hud end + Yusuf start), 604 at 360 / 768 / 1280 widths, before/after.

## W2 — Replace the KFGQPC colour surah band (Nasser 13:06: «غير متناسق مع التصميم») — DECIDED 13:25: option A (gold frame) + dark mode
Board «SurahHead.dc.html»: own lightweight SVG frame in «خُطا» colours (no image, no 386 KB Surah Header font) with the
surah title from the Surah Name font (U+FB.. per surah-map, coloured by CSS) + QS basmala. A = gold double-line frame with
8-point stars; B = deep-green ribbon with gold stars and gold title; C = minimal gold lines either side.
→ Stop loading surah-header.ttf entirely (keep the file shipped only if needed elsewhere; otherwise remove from the pack =
smaller download). Works in dark mode (frame colours via tokens). Same component in the public Mushaf and PDFs.
- DECIDED A: gold double-line frame with 8-point stars (SVG, stretches to page width, height ~54 px), surah title glyph
  centred. Light: frame #C9A04A, title #123B2E, paper #FFFCF3. Dark mode tokens: frame #D9B565 (slightly brighter gold),
  dashed inner line #8C7440, title #F1E6C8 (warm off-white), page background #14201B / card #1B2A24, basmala #E8E2D0 —
  check contrast ≥ 4.5:1 for the title and ≥ 3:1 for the frame; screenshots light + dark at 360 / 768 / 1280.

## W3 — Simple plan setup (Nasser 13:02: «تحديد خطة التحفيظ عايزه يكون أسهل وتصميم مبسط») — board «Plan.dc.html»
- ONE screen, three questions, all with big tap tiles, no jargon: (1) «يحفظ إيه؟» جزء عمّ / جزء تبارك / سورة أو أكتر /
  القرآن كله (each tile shows what he already knows, e.g. «حافظ ٢٣ من ٣٧»; continues from his position automatically);
  (2) «بسرعة قد إيه؟» هادي ٣ / متوسط ٥ / سريع ١٠ ayat per day (or «حدد تاريخ يخلص فيه» → computes the daily amount);
  (3) «أيام الحفظ» 7 day chips (unselected days = review only).
- Live summary card: «يوسف هيخلّص جزء تبارك يوم …» + «٥ آيات · ٥ أيام في الأسبوع · المراجعة تلقائي»; big «ابدأ الخطة».
- Everything else (manual split, surah order, review settings, rubric) behind «إعدادات أكتر». Split defaults come from (2).
- Same component for groups (teacher sets for several children at once: multi-select children chips on top).
- Replaces the current goal/plan creation screens; editing a goal opens the same screen pre-filled («عدّل الهدف»).
- Usability check: guardian creates a plan for a new child in ≤ 5 taps after «ضيف طفل».

## W4 — Splitting ayat is confusing and hard to find (Nasser 2026-11-13 12:59) — new simple flow (board «Split.dc.html»)
«عايز التقسيم بتاع الآيات يكون أسهل من الحالي لأنه محير جداً ومش عارف أوصله».
- Easy to reach: «قسّم» button on every surah card in «السور», on the «احفظ الجديد» plan card (⋯ → «غيّر التقسيم»), and
  in the goal screen; also when a goal is created the split step is part of it.
- ONE screen, two steps only: (1) «يحفظ كام آية في اليوم؟» big − / + stepper + presets سهل ٣ / متوسط ٥ / مكثّف ١٠
  (long ayat auto-weighted by length so a day can be a single long ayah — no units/lines/pages jargon on this screen);
  (2) live preview list of days/parts («آية ٦–١٠ · النهارده», end date), memorised parts shown greyed «محفوظ · مش هيتغير».
- One big «تمام، احفظ التقسيم». Advanced (manual cut / split a long ayah by words / by lines or pages) hidden behind
  «عايز تقص بإيدك؟» which opens the Mushaf in cut mode: tap BETWEEN two ayat to add/remove a cut (scissors marker),
  long-press a long ayah to cut at a word.
- Keep existing rules (re-split only the not-memorised part, per learner, audit). Remove the old confusing controls.
- Usability check: Playwright script «parent changes Yusuf's daily amount from 5 to 3» in ≤ 3 taps from the home screen.

## W5 — Certificates + medals (Nasser 02:35) — designs on the canvas «خُطا — التصميم الجديد» (boards Certificate, CertKids,
Medals) — APPROVED (13:33) — printable PDFs (mPDF, A4 landscape, Cairo + Amiri/Aref Ruqaa embedded),
auto-issued on achievements (surah / juz completion, streaks, perfect tasmee, retention, khatm), signed names from the
group, QR verification page /c/{code} (public, shows name initial + achievement + date only), medals in «طاعاتي» and the
learner page with locked/progress state, share/print buttons, owner/group manager can edit texts & enable/disable medals.

## W6 — Offline check of manual tasmee + regression
- Confirm the teacher/guardian MANUAL tasmee (marking errors + score) and self-tasmee work offline through the UPDATE-06
  outbox (saved locally, synced later, memory model recomputed server-side). If not, add them to the outbox now.
- Full suite + route crawler (owner across groups, group manager, guardian-is-teacher, adult «أنا», individual, guest) +
  perf gate + offline battery + background playback + word highlight + push panel all green.

## W7 — Release
VERSION 1.7.0, CHANGELOG + «ما الجديد», tag, push. HANDOVER-UPDATE-07.md (Arabic): owner panel tour (كل المستخدمين /
المجموعات / الأطفال), how to manage «عائلة عادل» members, new plan + split screens, certificates & medals (how they are
issued, print, verify QR), new surah frame. «جرب كده» per role. Rewrite RESUME.md, recreate ALL_DONE.flag.
