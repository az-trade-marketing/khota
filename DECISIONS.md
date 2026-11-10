# DECISIONS.md — autonomous choices (what + why)

- 2026-11-10 D001: State files created at kickoff; checklist mirrors BUILD-PLAN item IDs, plus a per-phase ACC line.
- 2026-11-10 D002 (P0.1): staging vhost docRoot → $VH_ROOT/app/public (backup vhost.conf.bak-*); `context /` adds nosniff, SAMEORIGIN, Referrer-Policy. X-Robots-Tag is NOT set in the vhost because CLAUDE.md §10 requires the login page to be indexable — it is added by a Laravel middleware on every response except /login (conflict with DEPLOYMENT-BOOTSTRAP §2 resolved in favour of CLAUDE.md).
- 2026-11-10 D003 (P0.2): khota.app zone existed in the PowerDNS DB but pdns answered REFUSED (stale zone cache) → `pdns_control rediscover/purge`. NS records changed ns1/ns2.khota.app → ns1/ns2.az-eg.online, SOA primary ns1.az-eg.online; removed the `www` CNAME that conflicted with the `www` A record. Backup of records: /tmp/pdns-records-backup-202611101655.sql. `dig NS khota.app @8.8.8.8` = ns1/ns2.az-eg.online; test.khota.app resolves publicly.
- 2026-11-10 D004 (P0.7): Let's Encrypt issued for test.khota.app and khota.app via CyberPanel CLI (no commercial cert in Uploads/khota/ssl → effective TLS floor Android 7.1.1+, to be stated in HANDOVER). Auto-renew is CyberPanel's; no retry cron needed.
- 2026-11-10 D005 (P0.3): Laravel 12 pinned (`laravel/laravel:^12`) although the default skeleton is now 13 — CLAUDE.md §2 fixes 12; keeps Livewire 3 / spatie compatibility.
- 2026-11-10 D006: scripts/az-auto-claude.sh was edited on disk by Nasser (sources ~/.secrets/claude-oauth.env) — kept as-is and committed.
