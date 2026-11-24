// UPDATE-07 W3 usability (TEST clone parent, created + removed): «ضيف طفل» → plan started in ≤ 5 taps; screenshots of
// «خطة الحفظ» at 360 / 768 / 1280, light + dark.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-07/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const uid = php(`App\\Support\\GroupContext::set(13); $u = App\\Models\\User::create(['name' => 'TEST خطة جديدة', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent'); $h = App\\Models\\Halaqa::create(['name' => 'TEST مجموعة الخطة', 'teacher_id' => $u->id, 'schedule' => ['days' => [], 'time' => null]]); echo 'R:'.$u->id."\\n";`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
let cid = null;
try {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
  await p.goto(`${BASE}/parent/children/new`, { waitUntil: 'networkidle' });
  await p.fill('[wire\\:model="name"], #f-name', 'TEST ولد الخطة');
  await p.fill('[wire\\:model="age"], #f-age', '8').catch(() => {});
  await p.check('input[wire\\:model="agree"]');
  await p.click('button:has-text("احفظ وكمّل")'); // = «ضيف طفل»
  await p.waitForSelector('text=نعمل خطة', { timeout: 15000 }); // UPDATE-09 W4: first run = the plan, the prior balance is optional
  let taps = 0;
  const tap = async (sel) => { taps++; await Promise.all([p.waitForLoadState('networkidle'), p.click(sel)]); await p.waitForTimeout(1200); };
  await tap('a:has-text("نعمل خطة")');
  check('after «ضيف طفل» → «خطة الحفظ»', /plan-setup/.test(p.url()), p.url());
  cid = (p.url().match(/app\/(\d+)\//) || [])[1];
  await p.screenshot({ path: `${EV}w3-plan-setup-360-light.png`, fullPage: true });
  await tap('button:has-text("ابدأ الخطة")'); await p.waitForURL(/\/today$/, { timeout: 15000 }).catch(() => {});
  const g = JSON.parse(php(`echo 'R:'.json_encode(DB::table('goals')->where('child_id', ${cid || 0})->where('status', 'active')->first(['target_type', 'daily_ayat']))."\\n";`));
  check('a plan exists with the default pace (متوسط ٥)', g && g.daily_ayat === 5, JSON.stringify(g));
  check(`≤ 5 taps after «ضيف طفل»`, taps <= 5, `${taps} taps`);
  check('lands on «النهارده» with the hero ready', /\/today$/.test(new URL(p.url()).pathname) && (await p.locator('[data-hero] [data-primary]').count()) === 1, p.url());
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024], [1280, 900]]) {
    await p.setViewportSize({ width: w, height: h }); await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    await p.goto(`${BASE}/app/${cid}/plan-setup`, { waitUntil: 'networkidle' }); await p.waitForTimeout(500);
    await p.screenshot({ path: `${EV}w3-plan-setup-edit-${w}-${theme}.png`, fullPage: true });
  }
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`foreach (DB::table('guardians')->where('user_id', ${uid})->pluck('child_id') as $id) { $c = App\\Models\\Child::withoutGlobalScopes()->find($id); if ($c && str_starts_with($c->name, 'TEST')) app(App\\Services\\ChildDataService::class)->purge($c, 1); }
App\\Models\\Halaqa::withoutGlobalScopes()->where('teacher_id', ${uid})->where('name', 'TEST مجموعة الخطة')->forceDelete(); DB::table('notifications')->where('notifiable_id', ${uid})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${uid})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${uid})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
