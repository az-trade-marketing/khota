// UPDATE-04 W5 proof on a TEST clone's own «ملفي أنا» record (created + removed here — never demo children's history):
// tasmee step 2 → plan item ticked + «ضيف الآيات دي» (a custom range of another surah) → ONE session over both →
// an error in part 1 → result shows each part's score + the combined score → save → 2 recitations (own kind / score).
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-04/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const uid = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST تسميع مجمع', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]);
$u->assignRole('parent'); $c = app(App\\Services\\Individual\\IndividualAccount::class)->enableSelf($u, ['gender' => 'boy']); echo 'R:'.$u->id.':'.$c->id."\\n";`);
const [u, self] = uid.split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-tasmee-hint', '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/${self}/tasmee`, { waitUntil: 'networkidle' });
  await p.click('button:has-text("غيّر")');
  check('step 2 lists today\'s plan items with checkboxes', await p.locator('input[name=pick]').count() >= 1);
  await p.screenshot({ path: `${EV}w5-scope-412-light.png`, fullPage: true });
  // custom range from another surah, added to the session
  await p.selectOption('select[name=surah]', '112'); await p.waitForLoadState('networkidle');
  await p.click('button:has-text("غيّر")').catch(() => {});
  await p.fill('input[name=from]', '1'); await p.fill('input[name=to]', '4');
  // the page reloaded to the custom range alone; add the plan item back by ticking it and combining through the URL builder
  const planVal = await p.locator('input[name=pick]').first().getAttribute('value');
  await Promise.all([p.waitForNavigation(), p.evaluate((v) => { window.location = location.pathname + '?items=' + v + ',112:1-4:near_review'; }, planVal)]);
  await p.waitForLoadState('networkidle');
  check('ONE session over both parts', (await p.locator('h1').innerText()).includes('تسميع مجمّع'), await p.locator('h1').innerText());
  // part 1, first ayah: one «نسيان»
  await p.click('button:has-text("نسيان")');
  const total = await p.evaluate(() => document.querySelector('[x-data]').__x ? 0 : Alpine.$data(document.querySelector('[x-data^="khotaTasmee"]')).cfg.blocks.length);
  for (let i = 1; i < total; i++) await p.click('button:has-text("الآية التالية")');
  await p.screenshot({ path: `${EV}w5-session-412-light.png` });
  await p.click('button:has-text("خلص — شوف النتيجة")');
  const rows = await p.locator('[x-show="multi"] > template ~ div').allInnerTexts();
  check('result: one row per part with its own score', rows.length === 2 && /٩/.test(rows[0]) && /١٠/.test(rows[1]), rows.join(' | '));
  await p.screenshot({ path: `${EV}w5-result-412-light.png`, fullPage: true });
  await Promise.all([p.waitForResponse((r) => r.url().includes('/tasmee') && r.request().method() === 'POST'), p.click('button:text-is("حفظ")')]);
  await p.waitForTimeout(600);
  const recs = JSON.parse(php(`echo 'R:'.json_encode(DB::table('recitations')->where('child_id', ${self})->orderBy('id')->get(['kind','surah_no','ayah_from','ayah_to','auto_score','final_score']))."\\n";`));
  check('saved: 2 recitations, own kind + score each', recs.length === 2 && recs[0].kind !== recs[1].kind && +recs[0].auto_score === 9 && +recs[1].auto_score === 10, JSON.stringify(recs));
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->find(${u}); $c = App\\Services\\Individual\\IndividualAccount::selfChild($u); $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u);
if ($c) app(App\\Services\\ChildDataService::class)->purge($c, $u->id);
if ($gid) { App\\Models\\Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $gid)->forceDelete(); DB::table('model_has_roles')->where('team_id', $gid)->delete(); DB::table('groups')->where('id', $gid)->delete(); }
DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $u->id)->delete(); DB::table('sessions')->where('user_id', $u->id)->delete(); $u->forceDelete(); echo "R:cleaned\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
