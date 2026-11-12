// UPDATE-05 W2 proof on TEST clones (created + removed): a guardian whose child has NO teacher sees «أنت المحفظ», the real
// tasmee marking screen and saves a tasmee; every child screen 200. 360 / 412 / 768, light + dark.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-05/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const [u, c] = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST ولي محفظ', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent');
$c = App\\Models\\Child::create(['name' => 'TEST طفل بلا محفظ', 'birth_date' => now()->subYears(8)->toDateString(), 'gender' => 'boy', 'halaqa_id' => null, 'status' => 'active', 'joined_at' => now()->toDateString()]);
DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => 1], ['halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\\Services\\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  let first = true;
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [412, 915], [768, 1024]]) {
    const ctx = await b.newContext({ viewport: { width: w, height: h }, colorScheme: theme, isMobile: w < 600, hasTouch: true });
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-tasmee-hint', '1'); });
    const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
    await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' });
    await p.screenshot({ path: `${EV}w2-plan-${w}-${theme}.png`, fullPage: true });
    if (first) {
      check('«أنت المحفظ» chip + «مفيش محفظ — ولي الأمر هو المحفظ تلقائي»', (await p.locator('text=أنت المحفظ').count()) > 0 && (await p.locator('text=ولي الأمر هو المحفظ تلقائي').count()) > 0);
      const codes = {};
      for (const path of ['plan', '', 'tasmee', 'mushaf', 'evaluation', 'prior']) { const r = await p.goto(`${BASE}/app/${c}${path ? '/' + path : ''}`); codes[path || 'map'] = r.status(); }
      check('every child screen 200', Object.values(codes).every((x) => x === 200), JSON.stringify(codes));
      await p.goto(`${BASE}/app/${c}/tasmee?surah=114&from=1&to=6&kind=new`, { waitUntil: 'networkidle' });
      check('the real marking screen (not the guardian-only one)', (await p.locator('text=اسمع وعلّم الأخطاء').count()) > 0);
      await p.screenshot({ path: `${EV}w2-tasmee-${w}-${theme}.png` });
      for (let i = 0; i < 5; i++) await p.click('button:has-text("الآية التالية")');
      await p.click('button:has-text("خلص — شوف النتيجة")');
      await Promise.all([p.waitForResponse((r) => r.url().includes('/tasmee') && r.request().method() === 'POST'), p.click('button:text-is("حفظ")')]);
      await p.waitForTimeout(500);
      check('the guardian saves a scored tasmee', php(`echo 'R:'.DB::table('recitations')->where('child_id', ${c})->where('recorded_by', ${u})->count()."\\n";`) === '1');
      check('no JS errors', errs.length === 0, errs[0] || '');
    }
    first = false;
    await ctx.close();
  }
} finally {
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(${c}); if ($c) { DB::table('plan_marks')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, ${u}); }
DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${u})->delete(); DB::table('sessions')->where('user_id', ${u})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${u})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
