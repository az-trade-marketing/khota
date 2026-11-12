// UPDATE-05 W5 proof: the demo group manager makes a temporary password for a TEST member (created + removed here) from
// «المستخدمين» → shown once (copy / WhatsApp) → the member logs in with it → forced change WITHOUT the current password → home.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-05/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const admin = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: admin') && !l.includes('عادل'));
const [, aLogin, aPw] = admin.match(/login: (\S+) \| password: (\S+)/);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const uid = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST نسي كلمة السر', 'mobile' => '${mobile}', 'password' => 'unknown'.Str::random(8), 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent'); echo 'R:'.$u->id."\\n";`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  for (const theme of ['light', 'dark']) {
    const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, colorScheme: theme, isMobile: true, hasTouch: true });
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
    const p = await ctx.newPage();
    await p.goto(`${BASE}/login`); await p.fill('#login', aLogin); await p.fill('#password', aPw);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(`${BASE}/admin/users?q=${encodeURIComponent('TEST نسي')}`, { waitUntil: 'networkidle' });
    const row = p.locator('tr:has-text("TEST نسي كلمة السر")');
    await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), row.locator('button:has-text("اعمل كلمة سر مؤقتة")').click()]);
    await p.waitForSelector('[aria-label="كلمة سر مؤقتة"]');
    const pw = (await p.locator('[aria-label="كلمة سر مؤقتة"] [dir=ltr]').innerText()).trim();
    if (theme === 'light') check('shown once: 8 chars, no look-alikes, «ابعتها واتساب»', /^[a-hjkmnp-z2-9]{8}$/.test(pw) && await p.locator('a:has-text("ابعتها واتساب")').isVisible(), pw.replace(/./g, '•'));
    await p.screenshot({ path: `${EV}w5-temp-dialog-412-${theme}.png` });
    if (theme === 'light') {
      const ctx2 = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
      const q = await ctx2.newPage();
      await q.goto(`${BASE}/login`); await q.fill('#login', mobile); await q.fill('#password', pw);
      await Promise.all([q.waitForNavigation(), q.click('button[type=submit]')]);
      check('member logs in with it → «غيّر كلمة السر» without the current one', new URL(q.url()).pathname === '/password/change' && (await q.locator('#current_password').count()) === 0, q.url());
      const np = 'nw' + Math.random().toString(36).slice(2, 9) + '7';
      await q.fill('#password', np); await q.fill('#password_confirmation', np);
      await Promise.all([q.waitForNavigation(), q.click('button[type=submit]')]);
      check('new password saved → home', new URL(q.url()).pathname !== '/password/change', q.url());
      await ctx2.close();
    }
    await ctx.close();
  }
  await (async () => { const ctx = await b.newContext({ viewport: { width: 412, height: 915 } }); const p = await ctx.newPage(); await p.goto(`${BASE}/login`); await p.click('summary:has-text("نسيت كلمة السر؟")'); check('login «نسيت كلمة السر؟» explains the path', (await p.locator('text=كلمة سر مؤقتة').count()) > 0); await p.screenshot({ path: `${EV}w5-login-forgot-412-light.png` }); await ctx.close(); })();
} finally {
  php(`DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${uid})->delete(); DB::table('sessions')->where('user_id', ${uid})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${uid})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
