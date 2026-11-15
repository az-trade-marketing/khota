// UPDATE-08 W2 live: TEST account (e-mail = support@khota.app, created + removed) → «نسيت كلمة السر» → the queued mail is
// DELIVERED to the support mailbox on this server → code read from the Maildir → new password → login works.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const uid = php(`App\\Support\\GroupContext::set(13); $u = App\\Models\\User::create(['name' => 'TEST نسيت', 'mobile' => '${mobile}', 'email' => 'support@khota.app', 'password' => 'old'.Str::random(10).'9', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent'); echo 'R:'.$u->id."\\n";`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const newest = () => execSync(`sudo sh -c 'ls -t /home/vmail/khota.app/support/Maildir/new/ | head -1'`).toString().trim();
const before = newest();
const b = await chromium.launch({ channel: 'chromium' });
try {
  const p = await (await b.newContext({ viewport: { width: 360, height: 800 } })).newPage();
  await p.goto(`${BASE}/login`); check('login offers «غيّرها برمز»', await p.locator('a:has-text("غيّرها برمز")').count() === 1);
  await p.click('a:has-text("غيّرها برمز")'); await p.fill('#login', mobile); await p.click('button:has-text("ابعت الرمز")');
  await p.waitForURL(/forgot\/code/); check('masked destination shown', (await p.locator('body').innerText()).includes('@khota.app'));
  let f = before; for (let i = 0; i < 40 && f === before; i++) { await p.waitForTimeout(1500); f = newest(); }
  check('the code mail is DELIVERED to the mailbox (queue → SMTP → dovecot)', f !== before, f.slice(0, 20));
  const eml = execSync(`sudo cat "/home/vmail/khota.app/support/Maildir/new/${f}" | (zcat 2>/dev/null || cat)`).toString('utf8');
  check('mail is DKIM-signed by khota.app, from «خُطى» <no-reply@>', /DKIM-Signature:[^]*d=khota\.app/.test(eml) && /no-reply@khota\.app/.test(eml));
  const body = eml.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (m, h) => String.fromCharCode(parseInt(h, 16)));
  const code = (body.match(/(?:الرمز|letter-spacing:8px[^>]*>)\D{0,40}?(\d{6})/) || body.match(/\b(\d{6})\b/) || [])[1];
  check('code found in the mail', !!code, code ? '••••' + code.slice(-2) : '');
  await p.fill('#code', code || '000000'); await p.fill('#password', 'NewPass2026x'); await p.fill('#password_confirmation', 'NewPass2026x');
  await p.click('button:has-text("غيّر كلمة السر")'); await p.waitForURL(/\/login/);
  await p.fill('#login', mobile); await p.fill('#password', 'NewPass2026x'); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  check('login with the new password works', !/\/login/.test(new URL(p.url()).pathname), p.url());
} finally {
  php(`DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${uid})->delete(); DB::table('otp_codes')->where('user_id', ${uid})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${uid})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const fl = out.filter((x) => !x).length; console.log(`\n${out.length - fl}/${out.length} PASS`); process.exit(fl ? 1 : 0);
