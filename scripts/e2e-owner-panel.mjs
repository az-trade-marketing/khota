// UPDATE-07 W0: the new admin as a TEMPORARY platform owner (created + removed; never Nasser's user #1): owner panel
// screens 200 + no JS errors, group chip switches the active group and stays in the admin, screenshots of the DEMO
// group only (no real member names in evidence) at 360 / 768 / 1280, light + dark.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-07/';
execSync(`mkdir -p ${EV}`);
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const email = 'tmp-owner-' + Date.now() + '@example.test';
const id = php(`$u = App\\Models\\User::withoutGlobalScopes()->create(['name' => 'TEST مالك مؤقت', 'email' => '${email}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); setPermissionsTeamId(0); $u->assignRole('owner'); echo 'R:'.$u->id."\\n";`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', email); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle'); await p.waitForTimeout(800);
  // into the demo group (1) from the admin
  await p.goto(`${BASE}/admin`, { waitUntil: 'networkidle' }).catch(() => {}); await p.waitForTimeout(500);
  await Promise.all([p.waitForURL((u) => u.pathname === '/admin', { timeout: 20000 }).catch(() => {}), p.evaluate(async () => { const f = document.createElement('form'); f.method = 'POST'; f.action = '/group/switch'; f.innerHTML = `<input name="_token" value="${document.querySelector('meta[name=csrf-token]').content}"><input name="group_id" value="1"><input name="to" value="admin">`; document.body.appendChild(f); f.submit(); })]);
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(1000);
  check('switch from the admin stays in the admin', new URL(p.url()).pathname === '/admin', p.url());
  check('group chip shows the open group', (await p.locator('aside >> text=المجموعة المفتوحة').count()) > 0 && (await p.locator('aside >> text=دار النور').count()) > 0);
  const pages = { dashboard: '/admin', users: '/admin/owner/users?group=1', children: '/admin/owner/children?group=1', group: '/admin/owner/groups/1', features: '/admin/features?group=1', groupUsers: '/admin/users' };
  for (const [k, u] of Object.entries(pages)) {
    const r = await p.goto(BASE + u, { waitUntil: 'networkidle' }).catch(async () => { await p.waitForTimeout(1500); return p.goto(BASE + u, { waitUntil: 'networkidle' }); });
    check(`${k} ${u} → 200`, r.status() === 200, String(r.status()));
  }
  await p.goto(BASE + '/admin/owner/users?group=1', { waitUntil: 'networkidle' });
  const first = await p.locator('a[href*="/admin/owner/users/"]').first().getAttribute('href');
  const r = await p.goto(new URL(first, BASE).href, { waitUntil: 'networkidle' }); check('a member page → 200', r.status() === 200);
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024], [1280, 900]]) {
    await p.setViewportSize({ width: w, height: h });
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    for (const [k, u] of [['dashboard', '/admin'], ['users', '/admin/owner/users?group=1'], ['features', '/admin/features?group=1']]) {
      await p.goto(BASE + u, { waitUntil: 'networkidle' });
      if (w < 1024 && k === 'dashboard') { await p.click('header button[aria-label="القائمة"]').catch(() => {}); await p.waitForTimeout(300); }
      await p.screenshot({ path: `${EV}w0-${k}-${w}-${theme}.png`, fullPage: w >= 1024 });
    }
  }
  const sw = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  check('no horizontal overflow at the last width', sw <= 1, String(sw));
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->find(${id}); if ($u && str_starts_with($u->name, 'TEST')) { DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $u->id)->delete(); DB::table('activity_log')->where('causer_id', $u->id)->where('causer_type', App\\Models\\User::class)->delete(); $u->forceDelete(); } echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
