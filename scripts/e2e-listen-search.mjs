// UPDATE-05-ADD1 proof: free listening + search for EVERY account and guests — owner (TEST clone), group manager, supervisor,
// teacher, guardian, adult «أنا» (TEST clone), individual (TEST clone), guest. Each: ▶ in the top bar · ayah tap → «استمع
// للآية دي بس» · ▶ of a surah in the index · search «الحي القيوم» → ▶ of the result. Clones removed at the end.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-05/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const acc = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n');
const cred = (f) => { const [, a, b] = acc.find(f).match(/login: (\S+) \| password: (\S+)/); return [a, b]; };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mob = () => '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const [mo, ma, mi] = [mob(), mob(), mob()];
const ids = php(`App\\Support\\GroupContext::set(1);
$o = App\\Models\\User::create(['name' => 'TEST مالك', 'mobile' => '${mo}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]);
app(Spatie\\Permission\\PermissionRegistrar::class)->setPermissionsTeamId(0); $o->assignRole('owner'); App\\Support\\GroupContext::set(1);
$a = App\\Models\\User::create(['name' => 'TEST أنا', 'mobile' => '${ma}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $a->assignRole('parent');
$ac = app(App\\Services\\Individual\\IndividualAccount::class)->enableSelf($a, ['gender' => 'boy']);
App\\Support\\GroupContext::reset();
$i = app(App\\Services\\Individual\\IndividualAccount::class)->create(['name' => 'TEST فردي', 'mobile' => '${mi}', 'email' => null, 'password' => '${pw}', 'gender' => 'girl', 'birth_date' => now()->subYears(30)->toDateString()]);
echo 'R:'.$o->id.':'.$a->id.':'.$ac->id.':'.$i['user']->id.':'.$i['child']->id."\\n";`).split(':');
const [oid, aid, acid, iid, icid] = ids;
const roles = [
  ['owner', [mo, pw], '/app/1/mushaf?page=2'],
  ['group manager', cred((l) => l.includes('role: admin') && !l.includes('عادل')), '/app/1/mushaf?page=2'],
  ['supervisor', cred((l) => l.includes('role: supervisor')), '/app/1/mushaf?page=2'],
  ['teacher', cred((l) => l.includes('role: teacher') && l.includes('محمود')), '/app/1/mushaf?page=2'],
  ['guardian', cred((l) => l.includes('role: parent') && l.includes('أحمد')), '/app/1/mushaf?page=2'],
  ['adult «أنا»', [ma, pw], `/app/${acid}/mushaf?page=2`],
  ['individual', [mi, pw], `/app/${icid}/mushaf?page=2`],
  ['guest', null, '/mushaf/2'],
];
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
const playing = async (p, s, a) => { for (let i = 0; i < 40; i++) { const st = await p.evaluate(() => { const x = Alpine.store('player'); return x && x.m ? { on: x.on, playing: x.playing, s: x.m.surah, k: x.current() } : null; }); if (st && st.playing && (!s || st.s === s) && (!a || st.k === s + ':' + a)) return st; await sleep(250); } return null; };
const stopP = (p) => p.evaluate(() => Alpine.store('player').close());
try {
  for (const [label, c, path] of roles) {
    const ctx = await b.newContext({ viewport: label === 'guest' || label === 'owner' ? { width: 1280, height: 860 } : { width: 412, height: 915 }, isMobile: !(label === 'guest' || label === 'owner'), hasTouch: true });
    await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-mz', '0'); });
    const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
    if (c) { await p.goto(`${BASE}/login`); await p.fill('#login', c[0]); await p.fill('#password', c[1]); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); }
    await p.goto(BASE + path, { waitUntil: 'networkidle' });
    const r = { idle: await p.locator('[data-khota-idle] button').isVisible() };
    if (label === 'guest' || label === 'owner') {
      // UPDATE-07 W2: the surah head is frame A (inline SVG, no font needed) — visible with or without the Quran pack
      r.band = await p.evaluate(() => { const b = document.querySelector('.khota-sf'); return !!b && b.getBoundingClientRect().height >= 40 && !!b.querySelector('svg path'); });
      await p.screenshot({ path: `${EV}add1-mushaf-1280-${label === 'guest' ? 'guest' : 'owner'}.png` });
    }
    // 1 top bar ▶
    await p.click('[data-khota-topbar] button[aria-label="استمع من الصفحة دي"]'); r.top = !!(await playing(p, 2)); await stopP(p); await sleep(300);
    // 2 ayah tap → «استمع للآية دي بس»
    await p.locator('[data-k="2:5"]').click(); await p.click('button:has-text("استمع للآية دي بس")'); r.ayah = !!(await playing(p, 2, 5)); await stopP(p); await sleep(300);
    // 3 ▶ of a surah in the index
    await p.click('[data-khota-topbar] button[aria-haspopup=dialog]'); await p.fill('[aria-label="انتقل في المصحف"] input[x-ref=sq]', 'الملك');
    await p.click('[aria-label="انتقل في المصحف"] button[aria-label="استمع لسورة الملك"]'); r.surah = !!(await playing(p, 67)); await stopP(p); await sleep(300);
    // 4 search → result ▶
    await p.click('[data-khota-topbar] button[aria-label="ابحث في المصحف"]'); await p.fill('[aria-label="ابحث في المصحف"] input[type=search]', 'الحي القيوم');
    await p.waitForSelector('[aria-label="ابحث في المصحف"] button[aria-label^="استمع البقرة 255"]', { timeout: 15000 });
    if (label === 'guardian') await p.screenshot({ path: `${EV}add1-search-412-light.png` });
    await p.click('[aria-label="ابحث في المصحف"] button[aria-label^="استمع البقرة 255"]'); r.search = !!(await playing(p, 2, 255)); await stopP(p);
    check(`${label}: idle bar + top ▶ + ayah «استمع للآية دي بس» + surah ▶ + search ▶${r.band !== undefined ? ' + KFGQPC band on desktop' : ''}`, r.idle && r.top && r.ayah && r.surah && r.search && r.band !== false && errs.length === 0, JSON.stringify(r) + (errs[0] ? ' ' + errs[0] : ''));
    await ctx.close();
  }
} finally {
  php(`foreach ([${aid}, ${iid}] as $uid) { $u = App\\Models\\User::withoutGlobalScopes()->find($uid); $c = App\\Services\\Individual\\IndividualAccount::selfChild($u); $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u);
  if ($c) app(App\\Services\\ChildDataService::class)->purge($c, $uid);
  if ($gid) { App\\Models\\Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $gid)->forceDelete(); DB::table('model_has_roles')->where('team_id', $gid)->delete(); DB::table('groups')->where('id', $gid)->delete(); } }
foreach ([${oid}, ${aid}, ${iid}] as $uid) { DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $uid)->delete(); DB::table('sessions')->where('user_id', $uid)->delete(); App\\Models\\User::withoutGlobalScopes()->find($uid)?->forceDelete(); } echo "R:cleaned\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
