# UPDATE-02 — «خُطا»: first real users FIRST, then groups (أسرة / مسجد / دار) → v1.2.0

Source: Nasser's notes of 2026-11-11 (verbatim in docs/inbox/update-02-ref/NASSER-REQUESTS-2026-11-11b.md).
Staging only (test.khota.app). Production stays parked. THIS FILE WINS over earlier specs where different.
ORDER DECIDED BY NASSER (14:47): the six real accounts come FIRST and must be usable as early as possible;
then the groups restructure, then the rest, then regression + release. Do not reorder.
Group name (decided): «عائلة عادل», type أسرة, group manager = the platform owner (Nasser).
Standing rules: additive migrations only, NEVER migrate:fresh / reseed on MySQL, mysqldump before every
migration step, never `artisan optimize`/`config:cache` on staging, commit + push per item
(«UPDATE-02 Wn: …»), screenshots 360 + 1440 in both themes under docs/evidence/update-02/.

## W0 — Short audit (max ~30 min)
Only what W1 needs: how guardians/children/family-teacher/permissions/goals work today, and which
screens a guardian-teacher can use. Back up the DB. Log findings in DECISIONS.md. Then go straight to W1.

## W1 — The six real accounts, usable end-to-end (FIRST PRIORITY)
- Read `/home/nasser/.secrets/khota-onboard.env` (written by the installer; NEVER copy its contents
  into git, docs, logs or console output). Format: `GROUP_NAME=…`, `TEMP_PASSWORD=…`, then lines
  `MEMBER=<name>|<mobile>`.
- Idempotent artisan command `khota:onboard-group --file=…`: (BEFORE W2 exists there is no group table: store the group name from the file on the users/children as `onboard_group` + `protected=true`, W2 then creates the real group «عائلة عادل» and moves them in);
  for each MEMBER create/update the user (mobile login, normalised), set the temp password (hashed),
  force password change at first login, roles in this group: guardian + teacher («ولي أمر محفظ») and
  responsible person of their OWN new sub-group named after them («مجموعة <name>»), with permission to
  add/edit children inside their sub-group, set prior balance, goals, plans, tasmee, worship confirm.
  Each sees ONLY their own sub-group's children (the group manager sees all). Temp password expires
  after 14 days if never used (owner can re-issue from «المجموعات»).
- Child creation by these users: name, birth date (or age → approximate birth date), gender, then the
  «حافظ إيه قبل كده؟» step (prior balance, in this item), then «حدد هدف» (UPDATE-01 W6); the child's code + 4-digit PIN shown to
  the guardian with «ابعت للطفل على واتساب».
- PROTECTED GROUP: add `groups.protected = true` for this group. No seeder, test, demo reset, rotation
  command or cleanup may create, change or delete anything in a protected group (guard in the base
  seeder/command classes + a test that runs every seeder and asserts protected rows untouched).
  Nightly extra backup of this group alone. Add `khota:export-group {id}` / `khota:import-group {file}`
  (all group data incl. children's memorisation records, recordings, worship log, goals, plans; ids
  remapped; dry-run mode) so Nasser can later MOVE it to production or DELETE it — his decision then.
- Demo accounts and the demo Dar stay as they are (separate group).
- Prove with Playwright: each of the 6 logs in with the temp password (incl. Arabic-digit typing),
  is forced to change it, adds a child with prior balance + goal, and cannot see the other members'
  children or the demo Dar. Use throw-away clones of the users in a TEST group for this (never log in
  as the real accounts in automated tests — their first-login state must stay untouched for them).

- Minimum a member must be able to do in W1 (on today's single-Dar structure, before groups exist):
  log in with the temp password → forced change → «أولادي» empty state → «+ أضف طفل» (name, age/birth
  date, gender) → «حافظ إيه قبل كده؟» (prior balance, below) → «حدد هدف» → today's plan → tasmee →
  Mushaf/audio → «طاعاتي» confirm. Each member is the guardian AND family-teacher of the children they add,
  sees ONLY those children; the owner sees all of them. They must NOT see the demo Dar's children.
- Prior balance is part of W1 (they need it on day one):
A child must not start from zero. When adding a child (and later from the child page), a step
«حافظ إيه قبل كده؟»:
- Quick picks: «جزء عمّ كله», «تبارك», «قد سمع», per-juz toggles, then per-surah list with search;
  for a long surah «لحد آية …» (partial) — creates memorised segments up to that ayah.
- For each picked block a level: «متين» / «محتاج مراجعة» / «ضعيف» → initial memory state:
  متين = quality 0.9, stability 30 d · محتاج مراجعة = quality 0.75, stability 7 d · ضعيف = quality 0.6,
  stability 3 d; last_reviewed_at = entry time. Marked source «رصيد سابق» (visible on map + history).
- Prior balance does NOT count as «achievement» in any evaluation period and does not trigger
  badges for memorising; it does count for retention and for goal «remaining».
- Editable later (audit logged). Optional «اختبار تحديد مستوى»: a teacher/guardian tasmee on a few
  random segments updates the levels with real scores.
- Goals and the daily plan start from the real position after this step («يكمّل من مكانه»).
- Tests with fixed numbers: «جزء عمّ كله / متين» → all juz-30 segments memorised with quality 0.9,
  stability 30, strength right after entry = (0.4+0.6×0.9)×0.75^0 = 0.94 (CLAUDE.md §5.2); the month's
  achievement unaffected; goal «جزء تبارك» remaining unaffected; plan's «new» starts at the right place.
- When W1 is green: write HANDOVER-UPDATE-02-EARLY.md (Arabic: link https://test.khota.app, «كل واحد
  يدخل بموبايله والباسورد المؤقت ويغيّره»، steps for a member with pictures, what the owner sees) and
  touch UPDATE02_EARLY.flag (notify only) — then continue with W2 immediately.

## W2 — Groups (multi-group platform) + move the real users into «عائلة عادل»
Nasser's words: the system should contain the idea of a family; inside it a guardian with his children
or a teacher with his children, in groups, all under one family tree, or one mosque, or one Dar; the
group's manager controls everything in it and decides who is a guardian of which children, which
teacher has whom, and how they are followed up.
DECIDED (all 4 defaults approved):
- Groups («مجموعة») of type: أسرة · مسجد · دار تحفيظ (type only changes wording/icons, same features).
  Each group has one or more group managers («مسؤول المجموعة») with full control INSIDE the group:
  members, roles, sub-groups, assignments, goals, rubric, worship items, settings, reports.
- WHO CREATES GROUPS: the platform owner (Nasser) creates a group and assigns its manager.
  (Suggested to Nasser, pending: a public «اطلب مجموعة» request form the owner approves, so it scales.)
- MULTI-MEMBERSHIP: one account can belong to several groups (e.g. his family + the mosque) with
  different roles in each; a group switcher at the top; every screen is scoped to the active group.
- ONE CHILD, ONE MEMORISATION RECORD: the child's surah map, segments, recitations, strength, audio
  history and worship log belong to the CHILD and are visible to every group the child is in (each
  group can add recitations). Plans, goals, evaluations, rubrics, age bands, worship item sets,
  attendance and reports are PER GROUP. Who recorded what (group + person) always shown.
- SUB-GROUPS inside a group (e.g. «حلقة الفجر», «ولاد أحمد», «الدور الأول»): the manager creates them
  and assigns responsible people (teachers and/or guardians) and children; responsible people see and
  follow only their sub-groups' children. Replaces the current fixed «حلقات» concept (halaqat migrate
  to sub-groups of the existing Dar group).
- Manager tools: invite by mobile (wa.me link, existing invite flow), change a member's role,
  link/unlink guardian ↔ child, move children between sub-groups, remove a member (history kept),
  transfer/add managers, audit log of every change.
- Platform model: SaaS-like multi-group BUT completely FREE for everyone, no subscriptions, no
  payments, no per-group branding (one product identity «خُطا» for all; a group can only set its
  name + small logo shown inside the app). Remove/hide the fees module (or keep it as an optional
  per-group record-keeping tool with no online payment — ask Nasser if unsure → default: hide).
- Data isolation: a group never sees another group's members, plans, evaluations; the only shared
  thing is the child's own memorisation record, and only for groups the child belongs to.
  Route-crawler + policy tests per role per group (cross-group URL → 404, no data).
- Migration: the current single Dar becomes group #1 (type دار, name from settings); its admin =
  group manager; halaqat → sub-groups; all existing data kept (additive migrations, backup first).
  Platform owner gets a «المجموعات» admin: list, create, assign manager, suspend.
- Running costs (free forever): add guard rails, not payments — per-group storage quota for home
  recordings (default 2 GB, owner can change), upload rate limits, server usage dashboard for the
  owner (disk, audio bandwidth, active users per group), alerts at 80 % disk.
- DECIDED 14:33: add the public «اطلب مجموعة» request form (owner approves/rejects, notification to
  owner, requester gets the result by WhatsApp link/SMS-free) + per-group storage quota 2 GB + owner
  usage dashboard + 80 % disk alert.
- Defaults Nasser did not override: the existing demo Dar = group «دار النور» (type دار). The real group = «عائلة عادل», type أسرة; its group manager = the platform owner account (Nasser). The
  owner can rename it from the group settings.
- Implementation notes: a `group_id` on every per-group table + a global scope driven by the active
  group in session; policies check membership + role IN that group; scheduler jobs iterate per group;
  PDFs/reports show the group name; the AZ footer/dedication unchanged.
- Migration of the real users: create group «عائلة عادل» (type أسرة, protected=true, manager = owner),
  one sub-group per member named «مجموعة <name>» with that member as responsible person, move each
  member's children into their sub-group. Nothing they entered may change or be lost; prove with a
  before/after row-count + checksum report in DECISIONS.md. Their sessions must keep working.

## W3 — «اطلب مجموعة» + guard rails for a free platform
- Public page «اطلب مجموعة لعيلتك أو مسجدك أو دارك»: type, name, area, manager name + mobile, expected
  number of children; rate-limited, captcha-free honeypot. Owner sees requests in «المجموعات», approves
  (creates group + manager invite link with wa.me button) or rejects with a reason.
- Per-group storage quota for home recordings (default 2 GB, owner editable), upload rate limits.
- Owner dashboard «استهلاك السيرفر»: disk used/free, audio store size, recordings per group, active
  users per group (7/30 days), requests per day; alert to owner at 80 % disk.
- No subscriptions, payments or per-group branding anywhere (hide the fees module).

## W4 — Regression + perf
Full suite green; route-crawler per role per group (cross-group URL → 404 with no data); perf-check green;
UPDATE-01 features re-checked in both groups; protected-group guard test green.

## W5 — Release
VERSION 1.2.0, CHANGELOG + Arabic «ما الجديد», tag, push. HANDOVER-UPDATE-02.md (Arabic): the real group,
groups/switcher/sub-groups, prior balance, request form, dashboard, export/import for go-live, «جرب كده»
per role. Rewrite RESUME.md, recreate ALL_DONE.flag.
