// UPDATE-08 W4 proof (live): the guardian opens «حساب للطفل» → the child scans the QR on ANOTHER device → garden; the device
// stays signed in; the child ticks a plan step → «مستني … يأكّدها»; the guardian sees «مستني تأكيدك» → «أكّد ✓».
// Child pages: no links out. Screens light + dark, 360 / 768 → docs/evidence/update-08/w4-*.png. Demo child #1 only; marks undone after.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const HOST = new URL(BASE).host;
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-08/'; fs.mkdirSync(EV, { recursive: true });
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const CID = 1;
const b = await chromium.launch({ channel: 'chromium' });
const shots = async (p, ctx, url, tag) => {
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024]]) {
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]); await p.setViewportSize({ width: w, height: h });
    await p.goto(url, { waitUntil: 'networkidle' }); await p.waitForTimeout(400);
    await p.screenshot({ path: `${EV}w4-${tag}-${w}-${theme}.png`, fullPage: true });
  }
  await ctx.addCookies([{ name: 'khota_theme', value: 'light', url: BASE }]);
};
try {
  const init = () => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); };
  // ---- the guardian
  const actx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await actx.addInitScript(init);
  const a = await actx.newPage(); const errs = []; a.on('pageerror', (e) => errs.push(String(e)));
  await a.goto(`${BASE}/login`); await a.fill('#login', login); await a.fill('#password', pw);
  await Promise.all([a.waitForNavigation(), a.click('button[type=submit]')]);
  await a.goto(`${BASE}/app/${CID}/kid-account`, { waitUntil: 'networkidle' });
  if (await a.locator('button:has-text("افتح حساب")').count()) { await a.click('button:has-text("افتح حساب")'); await a.waitForTimeout(1500); }
  check('«حساب للطفل» open: QR + username shown', await a.locator('#kid-card svg').count() > 0 && await a.locator('text=اسم الدخول:').count() > 0);
  const tok = php(`echo 'R:'.App\\Services\\Kid\\KidAccount::token(App\\Models\\Child::withoutGlobalScopes()->find(${CID}))."\\n";`);
  check('token readable for the QR', tok.length >= 40);
  // ---- the child on ANOTHER device (scans the QR)
  const kctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await kctx.addInitScript(init);
  let k = await kctx.newPage(); k.on('pageerror', (e) => errs.push(String(e)));
  await k.goto(`${BASE}/kid/q/${tok}`, { waitUntil: 'networkidle' });
  check('QR → the child\'s «النهارده» (UPDATE-09)', /\/kid\/home\/?$/.test(new URL(k.url()).pathname), k.url());
  const ck = (await kctx.cookies()).find((c) => c.name === 'khota_kid');
  check('device cookie kept ~180 days', ck && ck.expires * 1000 > Date.now() + 150 * 864e5);
  // «browser closed»: drop the session cookie only — the device cookie signs the child back in
  await kctx.clearCookies(); await kctx.addCookies([ck]);
  await k.close(); k = await kctx.newPage(); k.on('pageerror', (e) => errs.push(String(e)));
  await k.goto(`${BASE}/kid`, { waitUntil: 'networkidle' });
  check('reopened → still signed in', /\/kid\/home/.test(k.url()), k.url());
  // child ticks the first open step
  await k.goto(`${BASE}/kid/home/plan`, { waitUntil: 'networkidle' });
  const btn = k.locator('button:has-text("خلصتها ✓"):visible').first();
  if (await btn.count()) {
    await btn.click(); await k.click('button:has-text("أيوه ✓"):visible');
    await k.waitForTimeout(600);
    check('child sees «مستني … يأكّدها»', await k.locator('text=يأكّدها >> visible=true').count() > 0);
    for (let i = 0; i < 20; i++) { await k.waitForTimeout(500); if (php(`echo 'R:'.DB::table('plan_marks')->where('child_id', ${CID})->where('day', today()->toDateString())->where('marked_role', 'child')->whereNull('undone_at')->count()."\\n";`) !== '0') break; }
  } else check('an open step to tick', false, 'none open today');
  await shots(k, kctx, `${BASE}/kid/home/plan`, 'kid-plan');
  // guardian: pending card + notification
  await shots(a, actx, `${BASE}/app/${CID}/plan`, 'adult-pending');
  await a.goto(`${BASE}/app/${CID}/plan`, { waitUntil: 'networkidle' });
  check('guardian sees «مستني تأكيدك»', await a.locator('text=مستني تأكيدك').count() > 0);
  const notif = php(`echo 'R:'.App\\Models\\User::withoutGlobalScopes()->where('mobile', '${login.replace(/\D/g, '')}')->first()->notifications()->where('created_at', '>=', now()->subMinutes(5))->get()->filter(fn ($n) => str_contains($n->data['text'] ?? '', 'محتاج تأكيدك'))->count()."\\n";`);
  check('guardian notified', Number(notif) >= 1, notif);
  await a.click('button:has-text("أكّد ✓")'); await a.waitForTimeout(1500);
  check('confirmed → counts', php(`echo 'R:'.DB::table('plan_marks')->where('child_id', ${CID})->where('day', today()->toDateString())->where('marked_role', 'child')->whereNotNull('confirmed_at')->count()."\\n";`) !== '0');
  // other child screens + no links out
  for (const [u, tag] of [['/kid/home/voice', 'kid-voice'], ['/kid/home/medals', 'kid-medals'], ['/kid/home/garden', null], ['/kid/home/mushaf?surah=112', null]]) {
    await k.goto(BASE + u, { waitUntil: 'networkidle' });
    const ext = await k.evaluate((h) => [...document.querySelectorAll('a[href]')].map((x) => x.href).filter((x) => /^https?:/.test(x) && new URL(x).host !== h), HOST);
    check(`${u} 200, no links out`, /\/kid\/home/.test(k.url()) && ext.length === 0, ext.join(' '));
    if (tag) await shots(k, kctx, BASE + u, tag);
  }
  await shots(a, actx, `${BASE}/app/${CID}/kid-account`, 'kid-account');
  check('no page errors', errs.length === 0, errs.slice(0, 2).join(' | '));
} finally {
  php(`DB::table('plan_marks')->where('child_id', ${CID})->where('day', today()->toDateString())->where('marked_role', 'child')->whereNull('undone_at')->update(['undone_at' => now()]); echo "R:ok\\n";`);
  await b.close();
}
console.log(`${out.filter(Boolean).length}/${out.length} PASS`); process.exit(out.every(Boolean) ? 0 : 1);
