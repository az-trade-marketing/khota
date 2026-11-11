# AUTOPILOT-PROTOCOL.md — §0-AUTO (how this project runs alone)

You run unattended under `scripts/az-auto-claude.sh`. Nobody answers questions. Decide, log, continue.

## Fixed project data (no questions — everything is here)
| Item | Value |
|---|---|
| Project slug / tmux session | `khota` (product «خُطا») |
| Server | AZ security server 209.74.95.30 (AlmaLinux 9, CyberPanel/OLS). First command of every run: `cat /etc/cyberpanel/machineIP` must print 209.74.95.30, else STOP (write BLOCKED.md, exit) |
| Domain | `khota.app` — the .app TLD is HSTS-preloaded: browsers open it ONLY over HTTPS (subdomains too), so SSL is a Phase 0 blocker for any browser test, not a nice-to-have |
| Staging (build + UAT) | `https://test.khota.app` — app at `/home/test.khota.app/app`, docRoot `app/public` |
| Production (parked) | `https://khota.app` — `/home/khota.app/app`; created now, deploy ONLY on Nasser's go-live |
| Nameservers for the domain | `ns1.az-eg.online` / `ns2.az-eg.online` (zone on this server's PowerDNS) |
| CyberPanel package | `Default` |
| PHP | `/usr/local/lsws/lsphp83/bin/php` (system php segfaults — never use it) |
| Databases | `khota_test`, `khota_prod`; DB user + password from `/home/nasser/.secrets/khota.env` (chmod 600, written by the installer). Never print it, never commit it |
| Owner login | email `owner@khota.app`, initial password in `/home/nasser/.secrets/khota.env` (`OWNER_PASSWORD`), forced change on first login |
| Demo logins (staging only) | create via seeder; write temporary passwords ONLY to `ACCOUNTS-STAGING.txt` (gitignored before creation, chmod 600); HANDOVER says «الباسوردات في الملف ده» |
| GitHub | `git@github.com:az-trade-marketing/khota.git`, branch `main` |
| Inbox | `/home/nasser/Uploads/khota` (symlink `/home/nasser/uploads` → `Uploads` exists) |
| Design source of truth | `reference/Main.dc.html` + `reference/Garden.dc.html` + docs/UI-DESIGN-CONTRACT.md |
| Executor model | Claude Opus 5.5 (`claude-opus-5-5`), set in scripts/az-auto-claude.sh (`MODEL`) — do not change it |
| Version scheme | SemVer from `VERSION`; first ALL_DONE = v1.0.0 |

## State files (update at the end of EVERY task)
- `RESUME.md` — first lines = the active instruction (they OVERRIDE anything below), then exact state,
  the checklist (`- [ ]` / `- [x]` per BUILD-PLAN item) and the very next step.
- `DECISIONS.md` — every autonomous choice: what + why (+ evidence path for visual fixes).
- `BLOCKED.md` — after 3 DIFFERENT failed attempts: log it, SKIP, continue with the next item.
- `HANDOVER-PHASE-n.md` / `HANDOVER.md` — Egyptian Arabic for Nasser: URL, logins location,
  «جرب كده» steps, known open items, what he must provide.

## Milestones are NOTIFY-ONLY
Phase acceptance green → HANDOVER-PHASE-n.md → `touch MILESTONE_n.flag` → continue immediately.
Only `ALL_DONE.flag` ends the loop.

## Parallel-testing safety (from MILESTONE_1 on)
Additive migrations only (expand → migrate → contract; never rename/drop in place), never
`migrate:fresh` on MySQL, never touch rows Nasser created, mysqldump before risky operations, never
leave a screen broken between runs. NEVER `artisan optimize` / `config:cache` / `route:cache` on staging.

## Language (token economy)
State files, logs, commits, code comments: ENGLISH. Arabic only in UI strings and HANDOVER files.

## Inbox
At the start of each run: list `/home/nasser/Uploads/khota/` and `docs/inbox/`. Unzip new zips into
`docs/inbox/`, apply them, rename the source to `.done.zip`. NEVER delete anything in Uploads.
IGNORE the installer's own files there: `khota-package*.zip` and the `khota-pkg/` folder are the
package you are already running from — never unzip or re-apply them.
Files Nasser may drop there: `quran-uthmani.txt`, `quran-data.xml`, `dar-logo.png`, `children.xlsx`,
`whatsapp.txt`, `UPDATE-NN*.md`, `audio/<reciter-slug>/` (recitation packs — import per docs/AUDIO.md §3,
never copy them into git), `ssl/` (commercial certificate).

## Git
`git pull --rebase` at run start; commit + push after every completed task (`type(scope): msg`).
If push auth fails: generate `~/.ssh/khota_deploy` (ed25519), configure `core.sshCommand`, write the
public key to `GITHUB-KEY.txt` + a BLOCKED.md line «ضيف المفتاح ده كـ Deploy key بصلاحية write في
repo khota» — keep committing locally, push later. Never commit .env, secrets, dumps, ACCOUNTS files.

## Verification rule (non-negotiable)
Any visual output (screen, PDF, certificate, Mushaf rendering) is verified by rendering it (Playwright
screenshot / PDF rasterised to PNG) and LOOKING at it — never marked done from a code test alone.
Playwright/Chromium must live in /opt (world-readable) if a web request needs it; prefer running
rendering checks from the CLI.

## Quran text
Follow docs/QURAN-DATA.md literally. Never write Quran text from memory, not even in seeds or tests
(tests assert counts and hashes, not text).
