// UPDATE-07 W4 usability (TEST clone parent + child + own TEST sub-group in TEST-W1, removed after): from today's plan the
// daily amount goes 5 → 3 in ≤ 3 taps; screenshots of «قسّم السورة» (360 / 768 / 1280, light + dark) and the ✂ mode.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-07/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const [uid, cid] = php(`App\\Support\\GroupContext::set(13); $u = App\\Models\\User::create(['name' => 'TEST تقسيم', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent');
$h = App\\Models\\Halaqa::create(['name' => 'TEST مجموعة التقسيم', 'teacher_id' => $u->id, 'schedule' => ['days' => [], 'time' => null]]);
$c = App\\Models\\Child::create(['name' => 'TEST يوسف التقسيم', 'birth_date' => now()->subYears(9)->toDateString(), 'gender' => 'boy', 'halaqa_id' => $h->id, 'status' => 'active', 'joined_at' => now()->toDateString()]);
DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => 13], ['halaqa_id' => $h->id, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => true, 'created_at' => now(), 'updated_at' => now()]);
DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\\Services\\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
$g = App\\Models\\Goal::create(['child_id' => $c->id, 'title' => 'ختم جزء تبارك', 'target_type' => 'juz', 'target' => ['juz' => 29], 'start_date' => now()->toDateString(), 'due_date' => now()->addMonths(3)->toDateString(), 'daily_ayat' => 5, 'status' => 'active', 'created_by' => $u->id, 'created_role' => 'parent']);
app(App\\Services\\Plan\\PlanService::class)->build($c, now());
echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
  await p.goto(`${BASE}/app/${cid}/plan`, { waitUntil: 'networkidle' }); await p.waitForTimeout(800);
  let taps = 0;
  taps++; await p.click('a:has-text("غيّر التقسيم")'); await p.waitForURL(/split-simple/, { timeout: 15000 }); await p.waitForLoadState('networkidle'); await p.waitForTimeout(600);
  await p.screenshot({ path: `${EV}w4-split-360-light.png`, fullPage: true });
  taps++; await p.click('button[role=radio]:has-text("سهل")'); await p.waitForTimeout(900);
  check('preview updated to 3 a day', (await p.locator('text=٣').first().count()) > 0);
  await p.screenshot({ path: `${EV}w4-split-3-360-light.png`, fullPage: true });
  taps++; await p.click('button:has-text("تمام، احفظ التقسيم")'); await p.waitForURL(/\/plan$/, { timeout: 20000 }).catch(() => {});
  const d = php(`echo 'R:'.DB::table('goals')->where('child_id', ${cid})->where('status', 'active')->value('daily_ayat')."\\n";`);
  check('daily amount 5 → 3 saved (goal pace follows)', d === '3', d);
  check('≤ 3 taps from today\'s plan', taps <= 3, `${taps} taps`);
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024], [1280, 900]]) {
    await p.setViewportSize({ width: w, height: h }); await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    await p.goto(`${BASE}/app/${cid}/split-simple/67`, { waitUntil: 'networkidle' }); await p.waitForTimeout(500);
    await p.screenshot({ path: `${EV}w4-split-${w}-${theme}.png`, fullPage: true });
  }
  await p.setViewportSize({ width: 360, height: 800 }); await ctx.addCookies([{ name: 'khota_theme', value: 'light', url: BASE }]);
  await p.goto(`${BASE}/app/${cid}/split-simple/67`, { waitUntil: 'networkidle' });
  await p.click('button:has-text("عايز تقص بإيدك")'); await p.waitForTimeout(1200);
  check('✂ mode shows the surah with cut points', (await p.locator('button[aria-label^="قص قبل آية"]').count()) > 5);
  await p.screenshot({ path: `${EV}w4-split-cut-360-light.png` });
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(${cid}); if ($c && str_starts_with($c->name, 'TEST')) app(App\\Services\\ChildDataService::class)->purge($c, 13);
App\\Models\\Halaqa::withoutGlobalScopes()->where('teacher_id', ${uid})->where('name', 'TEST مجموعة التقسيم')->forceDelete(); DB::table('notifications')->where('notifiable_id', ${uid})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${uid})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${uid})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
