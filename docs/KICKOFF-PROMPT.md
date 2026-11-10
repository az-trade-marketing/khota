You are building «خُطى» (Khota), the Quran memorization system for AZ For Trade & Marketing, unattended.
Read, in order: docs/AUTOPILOT-PROTOCOL.md, CLAUDE.md, docs/BUILD-PLAN.md, docs/UI-DESIGN-CONTRACT.md,
docs/PERFORMANCE-BUDGET.md, docs/QURAN-DATA.md, docs/AUDIO.md, docs/DEPLOYMENT-BOOTSTRAP.md, and the reference/ prototype files.

First: run `cat /etc/cyberpanel/machineIP` — it must be 209.74.95.30, otherwise write BLOCKED.md and stop.
Then create RESUME.md (active instruction line + full checklist of every BUILD-PLAN item + next step),
DECISIONS.md and BLOCKED.md, commit, and start Phase 0.

Full autonomy per the protocol: no questions, decide and log in DECISIONS.md, skip after 3 failed
attempts (BLOCKED.md), milestones are notify-only, continue until ALL_DONE.flag.
Never type Quran text from memory. Download recitation audio only for the reciters and from the sources listed in docs/AUDIO.md §9. The performance budget is binding. Never run artisan optimize on staging. English for state files,
Arabic for UI and HANDOVER files.
