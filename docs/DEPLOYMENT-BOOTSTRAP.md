# DEPLOYMENT-BOOTSTRAP.md — server-first setup (Phase 0)

Server: 209.74.95.30 (verify with `cat /etc/cyberpanel/machineIP`). User `nasser`, passwordless sudo.
The installer (`install-khota.sh`) already tried to create both websites, the DNS A records
(`@`, `www`, `test`), both databases (users/password from the secrets file) and both SSL certificates;
its summary is printed to Nasser — re-check each item yourself and complete what is missing. Check, then
complete what is missing. Rules: no chmod 777, back up any config before editing, scope every
process command to THIS project's folder (other AZ systems run on this server: az-eg.net, erp, guardian,
agent, kashier, vault, elshater — never touch them).

## 1. CyberPanel CLI (auto-detect python)
```
for PY in /usr/local/CyberCP/bin/python /usr/local/CyberPanel/bin/python python3; do
  sudo $PY /usr/local/CyberCP/cli/cyberPanel.py listWebsitesJson >/dev/null 2>&1 && { echo "CP_PY=$PY"; break; }; done
```
Working forms: `createWebsite --package Default --owner admin --domainName X --email admin@X --php 8.3`,
`createDNSRecord`, `createDatabase --databaseWebsite X --dbName Y --dbUsername Z --dbPassword P`,
`issueSSL --domainName X`. If SSL says `/usr/local/CyberCP/bin/python: not found`:
`sudo ln -s /usr/local/CyberPanel/bin/python /usr/local/CyberCP/bin/python; sudo ln -s /usr/local/CyberPanel/bin/python3 /usr/local/CyberCP/bin/python3`.
If the CLI cannot create a site → BLOCKED.md («اعمل الموقع ده من لوحة CyberPanel: …») and continue on
what exists.

## 2. Sites, folders, permissions
- Staging `test.khota.app` → `/home/test.khota.app/app` (the installer put this package there).
  Production `khota.app` → `/home/khota.app/app` (empty until go-live).
- Site files owned `<siteuser>:nobody` (dirs 750, files 644) — find siteuser with `stat -c %U /home/test.khota.app/public_html`.
  ACL for nasser on `/home/test.khota.app` AND the app dir: `sudo setfacl -R -m u:nasser:rwx -m d:u:nasser:rwx <dir>`;
  storage + bootstrap/cache writable by both users (default ACLs).
- docRoot: edit `/usr/local/lsws/conf/vhosts/test.khota.app/vhost.conf` → `docRoot $VH_ROOT/app/public`
  (backup first), add `context / { extraHeaders <<<END ... END }` with
  `X-Robots-Tag noindex, nofollow`, `X-Content-Type-Options nosniff`, `X-Frame-Options SAMEORIGIN`,
  `Referrer-Policy strict-origin-when-cross-origin` (headers in .htaccess are ignored by OLS),
  then `sudo /usr/local/lsws/bin/lswsctrl restart`.

## 3. DNS
Zone for `khota.app` on this server's PowerDNS (CyberPanel → DNS). Records: `@`, `www`, `test` A →
209.74.95.30; NS ns1/ns2.az-eg.online; SOA primary ns1.az-eg.online. Verify
`dig +short test.khota.app @8.8.8.8`. If NS at the registrar is not yet ns1/ns2.az-eg.online → BLOCKED
line for Nasser and continue. Note: a hosts-file line alone does NOT make the site usable for him —
.app requires a valid certificate, which Let's Encrypt only issues once public DNS resolves.

## 4. Toolchain
lsphp83 with extensions (mbstring, intl, gd, zip, bcmath, redis, pdo_mysql, exif), composer, node 20+,
redis-server enabled and bound to 127.0.0.1. Install anything missing with dnf (sudo).

## 5. Laravel
`laravel new` (or composer create-project) INTO the existing app dir without deleting the package
files (scaffold in /tmp then rsync, preserving CLAUDE.md, docs/, reference/, scripts/). .env from the
secrets file; APP_URL http(s)://test.khota.app; TIMEZONE Africa/Cairo; QUEUE redis; CACHE redis.
Packages per CLAUDE.md §2. Fonts in public/fonts (download IBM Plex Sans Arabic + Amiri Quran from
their official GitHub releases; commit them; OFL license files alongside).

## 6. Background processes (user crontab of nasser)
- Queue worker watchdog (anchored):
```
W='/usr/local/lsws/lsphp83/bin/php /home/test.khota.app/app/artisan queue:work redis --queue=high,default --timeout=600 --sleep=3 --tries=3'
LINE="* * * * * pgrep -f '^/usr/local/lsws/lsphp83/bin/php /home/test.khota.app/app/artisan queue:work' >/dev/null || (cd /home/test.khota.app/app && nohup $W >> storage/logs/worker.log 2>&1 &)"
crontab -l 2>/dev/null | grep -q "test.khota.app/app/artisan queue:work" || (crontab -l 2>/dev/null; echo "$LINE") | crontab -
```
- Scheduler: `* * * * * cd /home/test.khota.app/app && /usr/local/lsws/lsphp83/bin/php artisan schedule:run >> /dev/null 2>&1`
- Backup: `scripts/backup.sh` nightly 02:30 Cairo, keeps 14, sanity checks (CLAUDE.md §10).

## 7. Verification checklist (must pass before Phase 1)
Login page loads on the staging URL (not panel 404) · `php artisan migrate` ok · queue processes a job
· scheduler fires (log line) · Arabic mPDF test PDF rasterised → joined letters · backup written and
sanity OK · `curl -I` shows the noindex header.
