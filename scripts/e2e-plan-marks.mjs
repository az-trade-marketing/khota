// UPDATE-05 W1 proof on a TEST clone's own record (created + removed): the plan stays «لسه» after waiting + listening;
// «علّمت إنها خلصت ✓» → done with «علّمها …»; «رجّع» → back. 360 / 412 / 768, light + dark.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-05/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const [u, self] = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST خطة', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]);
$u->assignRole('parent'); $c = app(App\\Services\\Individual\\IndividualAccount::class)->enableSelf($u, ['gender' => 'boy']); echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
try {
  let first = true;
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [412, 915], [768, 1024]]) {
    const ctx = await b.newContext({ viewport: { width: w, height: h }, colorScheme: theme, isMobile: w < 600, hasTouch: true });
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
    const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
    await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(`${BASE}/app/${self}/plan`, { waitUntil: 'networkidle' });
    if (first) {
      // listen + wait: nothing completes
      await p.click('button:has-text("اسمع")').catch(() => {});
      await p.waitForTimeout(8000);
      await p.evaluate(() => { try { Alpine.store('player').close(); } catch (e) { /* page still loading */ } });
      await p.reload({ waitUntil: 'networkidle' });
      check('after listening + waiting: still «لسه» (0 / n)', (await p.locator('[role=img][aria-label^="خلصت 0"]').count()) === 1);
    }
    await p.screenshot({ path: `${EV}w1-before-${w}-${theme}.png` }); 
    await p.locator('button:has-text("علّمت إنها خلصت ✓")').first().click();
    await p.waitForSelector('[role=img][aria-label^="خلصت 1"]', { timeout: 30000 }).catch(() => {}); // wait for the RESULT, not a network event
    // UPDATE-06 W3: the tap is LOCAL first («علّمتها دلوقتي ✓»); once synced, a reload shows who / when («علّمها …»)
    const drain = async () => { for (let i = 0; i < 30; i++) { if ((await p.evaluate(async () => (await window.khotaOutbox.status()).pending)) === 0) return; await p.waitForTimeout(500); } };
    if (first) {
      const local = (await p.locator('body').innerText()).includes('علّمتها دلوقتي ✓');
      await drain(); await p.reload({ waitUntil: 'networkidle' });
      const txt = await p.locator('body').innerText();
      check('button → done instantly, and after sync «علّمها …» on the card', local && txt.includes('علّمها') && (await p.locator('[role=img][aria-label^="خلصت 1"]').count()) === 1);
    }
    await p.screenshot({ path: `${EV}w1-after-${w}-${theme}.png` });
    await p.locator('button:text-is("رجّع")').first().click();
    await p.waitForSelector('[role=img][aria-label^="خلصت 0"]', { timeout: 30000 }).catch(() => {});
    if (first) check('«رجّع» → back to «لسه»', (await p.locator('[role=img][aria-label^="خلصت 0"]').count()) === 1);
    await drain(); // the undo reaches the server before this device is thrown away
    if (first) check('no JS errors', errs.length === 0, errs[0] || '');
    first = false;
    await ctx.close();
  }
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->find(${u}); $c = App\\Services\\Individual\\IndividualAccount::selfChild($u); $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u);
if ($c) { DB::table('plan_marks')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, $u->id); }
if ($gid) { App\\Models\\Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $gid)->forceDelete(); DB::table('model_has_roles')->where('team_id', $gid)->delete(); DB::table('groups')->where('id', $gid)->delete(); }
DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $u->id)->delete(); DB::table('sessions')->where('user_id', $u->id)->delete(); $u->forceDelete(); echo "R:cleaned\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
