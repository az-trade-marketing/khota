# UPDATE-09 W0 — usability baseline (old UI, v1.8.0) — 2026-11-24

Script: `MODE=before node scripts/e2e-usability.mjs` (fixtures `php artisan khota:ux-fixtures create|purge`, TEST clones in TEST-W1 +
one individual group; 412 px; tours pre-dismissed). Raw: usability-before.json; screens: before-<persona>-<flow>-{home,end}.png.
"choices" = visible buttons/links inside <main> on each screen (the decision load); old UI has no `data-primary` (0 everywhere).

| Persona | Flow | Taps | Screens (path) | Choices per screen | Result |
|---|---|---|---|---|---|
| a guardian, 1 child | tasmee saved | 6 | /parent → plan → tasmee (4 wizard steps inside) | 10 / 16 / 22 | saved |
| a | tomorrow's amount | 3 | /parent → plan-setup | 10 / 24 | only the pace of EVERY day (no per-day edit exists) |
| b guardian-teacher, 3 | tasmee saved | 6 | /parent → plan → tasmee | 26 / 16 / 22 | saved — but for the 3rd child (سلمى), not the first: the screen does not make the selected child obvious (script counted child 1 → "not done") |
| b | tomorrow's amount | 3 | /parent → plan-setup | 26 / 24 | pace of every day only |
| c teacher, sub-group of 4 | tasmee saved | — | /app/198 (surah map lands first) | 14 | NOT reached: home is the surah map + empty-plan card; no list of the children's parts; the script (and a newcomer) did not find the start |
| c | tomorrow's amount | 4 | /app/199 → menu → plan-setup | 14 / 28 | pace of every day only |
| d individual adult | tasmee saved | 5 | plan → tasmee | 16 / 23 | saved |
| d | tomorrow's amount | — | /app/201/plan → «القائمة» sheet (22 entries) | 13 | NOT reached: «حدد هدف» is one of 22 equal tiles in the menu sheet |
| e child account | tasmee | 2 | garden → plan | 32 / 7 | no tasmee for the child — only ticks the step |
| e | tomorrow's amount | — | garden | 32 | not possible (by design) |

## Findings that drive W1–W4
1. No screen has ONE obvious action: 10–32 choices on the first screen; up to 28 on the plan screen.
2. "Change tomorrow's amount" does not exist — only the whole plan's daily pace (every day), through the goal/plan wizard.
3. Teacher home opens the surah map; the day's work per child is not listed.
4. Multi-child guardian: which child is active is easy to miss (the save went to another child).
5. The tasmee is a 4-step wizard (مين؟ · هيسمّع إيه؟ · اسمع وعلّم الأخطاء · النتيجة والحفظ) with error types + numeric score + adjust
   stepper on the main path; jargon on the path: «تقسيم», «مقطع», «تعديل الدرجة», «درجة».

W6 targets (same scripts, MODE=after): tasmee saved ≤ 6 taps from home with no screen having > 1 primary button; tomorrow's amount
changed ≤ 4 taps from any tab; no banned glossary term on the main path.
