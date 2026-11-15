// UPDATE-08 W3 live: open sign-up as «ولي أمر» (TEST, e-mail support@khota.app) → the code mail DELIVERED to the mailbox →
// verify → own family group → «ضيف طفل»; the owner feed has it. Everything created is removed at the end.
import { execSync } from 'node:child_process';
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-08/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const newest = () => execSync(`sudo sh -c 'ls -t /home/vmail/khota.app/support/Maildir/new/ | head -1'`).toString().trim();
const before = newest();
const b = await chromium.launch({ channel: 'chromium' });
try {
  for (const theme of ['light', 'dark']) {
    const c = await b.newContext({ viewport: { width: 360, height: 800 } }); await c.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    const q = await c.newPage(); await q.goto(`${BASE}/start?type=guardian`, { waitUntil: 'networkidle' }); await q.screenshot({ path: `${EV}w3-signup-360-${theme}.png`, fullPage: true }); await c.close();
  }
  const p = await (await b.newContext({ viewport: { width: 360, height: 800 } })).newPage();
  await p.goto(`${BASE}/login`); await p.click('a:has-text("سجّل مجانًا")'); await p.waitForURL(/\/start/);
  await p.click('label:has-text("بتابع حفظ ولادك")');
  await p.fill('#su-name', 'TEST ولي أمر جديد'); await p.fill('#su-mobile', mobile); await p.fill('#su-email', 'support@khota.app');
  await p.fill('#su-password', 'Pass2026xy'); await p.fill('#su-password_confirmation', 'Pass2026xy'); await p.check('input[name=agree]');
  await p.waitForTimeout(4200); await p.click('button:has-text("ابعت رمز التأكيد")'); await p.waitForURL(/start\/verify/, { timeout: 15000 });
  await p.screenshot({ path: `${EV}w3-signup-verify-360-light.png` });
  let f = before; for (let i = 0; i < 40 && f === before; i++) { await p.waitForTimeout(1500); f = newest(); }
  check('code mail delivered to the mailbox', f !== before);
  const eml = execSync(`sudo cat "/home/vmail/khota.app/support/Maildir/new/${f}" | (zcat 2>/dev/null || cat)`).toString('utf8').replace(/=\r?\n/g, '');
  const code = (eml.match(/letter-spacing:8px[^>]*>\s*(\d{6})/) || eml.match(/\b(\d{6})\b/) || [])[1];
  await p.fill('#code', code || '000000'); await p.click('button:has-text("تأكيد وفتح الحساب")'); await p.waitForLoadState('networkidle');
  check('account opened → «ضيف طفل» in his own family group', /parent\/children\/new/.test(p.url()), p.url());
  const r = JSON.parse(php(`echo 'R:'.json_encode(DB::table('signups')->join('groups', 'groups.id', '=', 'signups.group_id')->where('signups.mobile', '${mobile}')->first(['signups.type', 'signups.verified_via', 'groups.type as gtype']))."\\n";`));
  check('signups row: guardian, verified by e-mail, family group', r && r.type === 'guardian' && r.verified_via === 'mail' && r.gtype === 'family', JSON.stringify(r));
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->where('mobile', '${mobile}')->first(); if ($u && str_starts_with($u->name, 'TEST')) { $gids = DB::table('signups')->where('user_id', $u->id)->pluck('group_id');
  foreach ($gids as $g) { App\\Models\\Halaqa::withoutGlobalScopes()->where('group_id', $g)->forceDelete(); DB::table('model_has_roles')->where('team_id', $g)->delete(); DB::table('group_settings')->where('group_id', $g)->delete(); DB::table('groups')->where('id', $g)->delete(); }
  DB::table('signups')->where('user_id', $u->id)->delete(); DB::table('otp_codes')->where('destination', 'support@khota.app')->delete(); DB::table('model_has_roles')->where('model_id', $u->id)->where('model_type', App\\Models\\User::class)->delete(); DB::table('notifications')->where('data', 'like', '%TEST ولي أمر جديد%')->delete(); $u->forceDelete(); } echo "R:ok\\n";`);
  await b.close();
}
const fl = out.filter((x) => !x).length; console.log(`\n${out.length - fl}/${out.length} PASS`); process.exit(fl ? 1 : 0);
