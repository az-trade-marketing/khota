// UPDATE-04 W6 proof on a TEST clone's own «ملفي أنا» record (created + removed here): goal → «عدّل الهدف» (date, days,
// fixed daily amount, pause/resume) → «قسّم السورة» from the goal → surah card «أعد التقسيم» preset «سهل» →
// memorised part untouched (checksum before/after), the rest re-split; plan «new» = the next own portion.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-04/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const ids = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST هدف وتقسيم', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]);
$u->assignRole('parent'); $c = app(App\\Services\\Individual\\IndividualAccount::class)->enableSelf($u, ['gender' => 'boy']); $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u);
App\\Support\\GroupContext::run($gid, function () use ($c, $u) { $svc = app(App\\Services\\Memory\\SegmentationService::class); $svc->setPlan($c, 67, 'size', 10, [], $u);
  $s = $svc->segments($c, 67)->first(); $s->forceFill(['status' => 'memorised', 'memorised_at' => now()->subDays(9), 'stability_days' => 6.6, 'last_quality' => 0.85, 'last_reviewed_at' => now()->subDays(1)])->save();
  $g = App\\Models\\Goal::create(['child_id' => $c->id, 'title' => 'ختم جزء تبارك', 'target_type' => 'juz', 'target' => ['juz' => 29], 'start_date' => now()->toDateString(), 'due_date' => now()->addMonths(4)->toDateString(), 'days_per_week' => 5, 'status' => 'active', 'created_by' => $u->id]);
  app(App\\Services\\Plan\\GoalService::class)->refresh($g); });
echo 'R:'.$u->id.':'.$c->id."\\n";`);
const [u, self] = ids.split(':');
const sum = () => php(`echo 'R:'.md5(json_encode(DB::table('segments')->where('child_id', ${self})->where('surah_no', 67)->where('status', '!=', 'none')->whereNull('deleted_at')->orderBy('idx')->get(['id','ayah_from','ayah_to','status','memorised_at','stability_days','last_quality','last_reviewed_at'])))."\\n";`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/${self}/plan`, { waitUntil: 'networkidle' });
  await p.click('button:has-text("عدّل الهدف")'); await p.waitForSelector('text=احفظ التعديل');
  check('«عدّل الهدف» opens the edit panel (not a new wizard)', await p.locator('text=غيّر اللي هيحفظه').isVisible());
  await p.click('div[role=dialog] button:text-is("٦")');
  await p.click('div[role=dialog] button[aria-label="أكتر"]'); await p.waitForTimeout(300);
  await p.click('div[role=dialog] button[aria-label="أكتر"]'); await p.waitForTimeout(300);
  await p.screenshot({ path: `${EV}w6-goal-edit-412-light.png` });
  await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.click('button:has-text("احفظ التعديل")')]);
  await p.waitForTimeout(500);
  const g = JSON.parse(php(`echo 'R:'.json_encode(DB::table('goals')->where('child_id', ${self})->first(['days_per_week','daily_ayat','status']))."\\n";`));
  check('saved in place: 6 days/week, fixed 2 ayat/day', g.days_per_week === 6 && g.daily_ayat === 2 && g.status === 'active', JSON.stringify(g));
  await p.click('button:has-text("عدّل الهدف")'); await p.waitForSelector('text=وقّف الهدف مؤقتًا');
  await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.click('button:has-text("وقّف الهدف مؤقتًا")')]);
  await p.waitForTimeout(500);
  check('pause → card shows «متوقف مؤقتًا»', await p.locator('text=متوقف مؤقتًا').first().isVisible());
  await p.click('button:has-text("عدّل الهدف")'); await p.waitForSelector('text=كمّل الهدف');
  await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.click('button:has-text("كمّل الهدف")')]);
  await p.click('button:has-text("عدّل الهدف")'); await p.waitForSelector('text=قسّم السورة على قد');
  const before = sum();
  await Promise.all([p.waitForNavigation(), p.click('div[role=dialog] a:has-text("الملك")')]);
  await p.waitForLoadState('networkidle');
  check('«قسّم السورة» from the goal opens the surah card split panel', await p.locator('details#split').evaluate((d) => d.open));
  await p.screenshot({ path: `${EV}w6-split-412-light.png`, fullPage: false });
  await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.click('details#split button:has-text("سهل")')]);
  await p.waitForTimeout(600);
  const segs = JSON.parse(php(`echo 'R:'.json_encode(DB::table('segments')->where('child_id', ${self})->where('surah_no', 67)->whereNull('deleted_at')->orderBy('idx')->get(['ayah_from','ayah_to'])->map(fn ($s) => $s->ayah_from.'-'.$s->ayah_to))."\\n";`));
  check('«سهل» re-split: memorised 1–10 kept, rest by 5', JSON.stringify(segs) === JSON.stringify(['1-10', '11-15', '16-20', '21-25', '26-30']), JSON.stringify(segs));
  check('memorised segment identical (checksum before = after)', sum() === before);
  await p.screenshot({ path: `${EV}w6-split-after-412-light.png` });
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->find(${u}); $c = App\\Services\\Individual\\IndividualAccount::selfChild($u); $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u);
if ($c) { DB::table('goals')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, $u->id); }
if ($gid) { App\\Models\\Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $gid)->forceDelete(); DB::table('model_has_roles')->where('team_id', $gid)->delete(); DB::table('groups')->where('id', $gid)->delete(); }
DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $u->id)->delete(); DB::table('sessions')->where('user_id', $u->id)->delete(); $u->forceDelete(); echo "R:cleaned\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
