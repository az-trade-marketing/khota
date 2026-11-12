// UPDATE-04 W4 «ملفي أنا» proof on a TEST clone teacher (co-teacher of «حلقة الفجر», demo dar) — never a real member.
// menu → «احفظ معاهم» → start → «حافظ إيه قبل كده؟» → chip «أنا» first in the switcher → his own Mushaf + «كرّر واحفظ» →
// back to a halaqa child (context follows) → the dar admin cannot open his record (private) → «اعرض حفظي» → admin can.
// The clone (user, personal group, record) is removed at the end.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-04/';
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().trim().split('\n').pop();
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const uid = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST محفظ ملفي', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]);
$u->assignRole('teacher'); DB::table('halaqa_responsibles')->insert(['halaqa_id' => 1, 'user_id' => $u->id, 'kind' => 'teacher', 'created_at' => now(), 'updated_at' => now()]); echo $u->id;`);
const admin = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: admin') && !l.includes('عادل'));
const [, aLogin, aPw] = admin.match(/login: (\S+) \| password: (\S+)/);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
const login = async (ctx, l, p) => { const pg = await ctx.newPage(); await pg.goto(`${BASE}/login`); await pg.fill('#login', l); await pg.fill('#password', p); await Promise.all([pg.waitForNavigation(), pg.click('button[type=submit]')]); return pg; };
let selfId = null;
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await login(ctx, mobile, pw); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/app/1`, { waitUntil: 'networkidle' });
  await p.click('button[aria-label="القائمة"]');
  check('menu offers «احفظ معاهم — ملفي أنا»', await p.locator('a:has-text("احفظ معاهم")').isVisible());
  await Promise.all([p.waitForNavigation(), p.click('a:has-text("احفظ معاهم")')]);
  await p.screenshot({ path: `${EV}w4-start-412-light.png`, fullPage: true });
  await p.fill('#by', '١٩٨٥');
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("ابدأ ملفي")')]);
  selfId = php(`echo App\\Models\\Child::withoutGlobalScopes()->where('self_user_id', ${uid})->value('id');`);
  check('record created → «حافظ إيه قبل كده؟»', /\/app\/\d+\/prior/.test(p.url()) && p.url().includes(`/app/${selfId}/`), p.url());
  await p.goto(`${BASE}/app/${selfId}/plan`, { waitUntil: 'networkidle' });
  const chips = await p.locator('[aria-label="الأطفال"] a').allInnerTexts();
  check('chip «أنا» first, then the halaqa children', chips.length > 1 && chips[0].includes('أنا'), chips.slice(0, 3).join(' | '));
  await p.screenshot({ path: `${EV}w4-chips-412-light.png` });
  await p.goto(`${BASE}/app/${selfId}/mushaf?surah=114`, { waitUntil: 'networkidle' });
  await p.evaluate((c) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 114, from: 1, to: 2, child: +c, sheet: true, preset: { each: 2 } } })), selfId);
  await p.waitForTimeout(2500);
  check('his own Mushaf + «كرّر واحفظ» plays', await p.evaluate(() => Alpine.store('player').playing));
  await p.evaluate(() => Alpine.store('player').close());
  const back = await p.goto(`${BASE}/app/1`, { waitUntil: 'networkidle' });
  check('back to a halaqa child: context follows (page opens)', back.status() === 200 && new URL(p.url()).pathname === '/app/1', back.status() + ' ' + p.url());
  // admin: private by default
  const actx = await b.newContext({ viewport: { width: 1024, height: 768 } });
  const a = await login(actx, aLogin, aPw);
  let st = (await a.goto(`${BASE}/app/${selfId}/plan`)).status();
  check('dar admin cannot open his record while private', st === 403 || st === 404, String(st));
  // share
  await p.goto(`${BASE}/me`, { waitUntil: 'networkidle' });
  await p.screenshot({ path: `${EV}w4-me-412-light.png`, fullPage: true });
  await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.click('button[role=switch]')]);
  await p.waitForTimeout(400);
  check('«اعرض حفظي في المجموعة» → ظاهر', (await p.locator('button[role=switch]').first().getAttribute('aria-checked')) === 'true');
  st = (await a.goto(`${BASE}/app/${selfId}/plan`)).status();
  check('after sharing the admin can open it', st === 200, String(st));
  check('no «امسح حسابي» for a member', !(await p.locator('text=امسح حسابي').count()));
  check('no JS errors', errs.length === 0, errs[0] || '');
  await ctx.close(); await actx.close();
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->find(${uid}); $c = App\\Services\\Individual\\IndividualAccount::selfChild($u);
if ($c) { $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u); app(App\\Services\\ChildDataService::class)->purge($c, $u->id);
  if ($gid) { App\\Models\\Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $gid)->forceDelete(); DB::table('model_has_roles')->where('team_id', $gid)->delete(); DB::table('groups')->where('id', $gid)->delete(); } }
DB::table('halaqa_responsibles')->where('user_id', $u->id)->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $u->id)->delete();
DB::table('sessions')->where('user_id', $u->id)->delete(); $u->forceDelete(); echo 'cleaned';`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
