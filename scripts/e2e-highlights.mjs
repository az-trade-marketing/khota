// UPDATE-08 W7 proof (live) «علّم ولوّن»: a guardian marks a word → colour + own note → stays after reload; offline mark → sent when
// back online; marks survive the word-by-word playback; the teacher's GROUP layer is seen in the child view (read-only).
// Notes start with «TEST» and are deleted after. Screens light/dark 360/768 → docs/evidence/update-08/w7-*.png.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-08/'; fs.mkdirSync(EV, { recursive: true });
const acc = (re) => fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => re.test(l)).match(/login: (\S+) \| password: (\S+)/).slice(1);
const [plogin, ppw] = acc(/role: parent.*أحمد/); const [tlogin, tpw] = acc(/role: teacher.*الشيخ محمود/);
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
const init = () => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-mz', '0'); };
const loginAs = async (ctx, l, pw) => { const p = await ctx.newPage(); await p.goto(`${BASE}/login`); await p.fill('#login', l); await p.fill('#password', pw); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); return p; };
const tapWord = async (p, k, frac) => { const box = await p.locator(`[data-k="${k}"] [data-t]`).first().boundingBox(); await p.mouse.click(box.x + box.width * frac, box.y + Math.min(box.height / 2, 20)); };
const markMode = async (p) => { await p.click('button[aria-label="حجم الخط"]'); await p.click('button:has-text("علّم ولوّن"), button:has-text("العلامات")'); await p.waitForSelector('.khota-hl-bar'); };
const dbCount = (where) => php(`echo 'R:'.DB::table('highlights')->whereNull('deleted_at')->where('note', 'like', 'TEST%')${where}->count()."\\n";`);
const errs = [];
try {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await ctx.addInitScript(init);
  const p = await loginAs(ctx, plogin, ppw); p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/app/1/mushaf?surah=112`, { waitUntil: 'networkidle' }); await p.waitForTimeout(800);
  await markMode(p);
  await tapWord(p, '112:1', 0.85);
  await p.waitForSelector('.khota-hl-sheet'); check('tap a word → selection + sheet', await p.locator('.khota-mk-sel').count() > 0);
  await tapWord(p, '112:2', 0.2); // extend to the next ayah
  await p.click('.khota-hl-dot[aria-label="أزرق"]'); await p.fill('.khota-hl-sheet input', 'TEST معنى من عندي');
  await p.screenshot({ path: `${EV}w7-sheet-360-light.png` });
  await p.click('.khota-hl-btn:has-text("احفظ")'); await p.waitForTimeout(1500);
  check('coloured on the page', await p.locator('.khota-mk-3').count() >= 2);
  check('saved on the server', dbCount("->where('surah_no', 112)->whereNull('group_id')") === '1');
  await p.reload({ waitUntil: 'networkidle' }); await p.waitForTimeout(1200);
  check('after reload still coloured (+ note marker)', await p.locator('.khota-mk-3.khota-mk-note').count() >= 1);
  // playback word-by-word, then the marks are back
  await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 112, from: 1, to: 2, child: 1 } })));
  let sawWord = false; for (let i = 0; i < 60 && !sawWord; i++) { await p.waitForTimeout(100); sawWord = await p.locator('.khota-word').count() > 0; }
  await p.waitForTimeout(6000); await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-stop'))).catch(() => {});
  await p.waitForTimeout(1500);
  check('marks survive the word-by-word playback', sawWord && await p.locator('.khota-mk-3').count() >= 1, `word seen: ${sawWord}`);
  // offline
  await markMode(p).catch(() => {});
  await ctx.setOffline(true);
  await tapWord(p, '112:4', 0.5); await p.waitForSelector('.khota-hl-sheet');
  await p.click('.khota-hl-dot[aria-label="وردي"]'); await p.fill('.khota-hl-sheet input', 'TEST offline');
  await p.click('.khota-hl-btn:has-text("احفظ")'); await p.waitForTimeout(500);
  check('offline: coloured at once, not on the server yet', await p.locator('.khota-mk-4').count() >= 1 && dbCount("->where('note', 'TEST offline')") === '0');
  await ctx.setOffline(false); await p.evaluate(() => window.dispatchEvent(new Event('online')));
  let n = '0'; for (let i = 0; i < 20 && n === '0'; i++) { await p.waitForTimeout(700); n = dbCount("->where('note', 'TEST offline')"); }
  check('back online → saved', n === '1', n);
  await p.waitForTimeout(800);
  check('no «مشكلة» sync chip (every write accepted)', await p.evaluate(() => JSON.parse(localStorage.getItem('khota-sync-failed') || '[]').length) === 0);
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024]]) {
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]); await p.setViewportSize({ width: w, height: h });
    await p.goto(`${BASE}/app/1/mushaf?surah=112`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1200);
    await p.screenshot({ path: `${EV}w7-marks-${w}-${theme}.png` });
  }
  await ctx.addCookies([{ name: 'khota_theme', value: 'light', url: BASE }]);
  // teacher → group layer
  const tctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await tctx.addInitScript(init);
  const t = await loginAs(tctx, tlogin, tpw); t.on('pageerror', (e) => errs.push(String(e)));
  await t.goto(`${BASE}/app/1/mushaf?surah=113`, { waitUntil: 'networkidle' }); await t.waitForTimeout(800);
  await markMode(t); await tapWord(t, '113:1', 0.5); await t.waitForSelector('.khota-hl-sheet');
  const opts = await t.locator('.khota-hl-sheet select option').count();
  check('teacher can share with his group', opts >= 2, `${opts} options`);
  if (opts >= 2) await t.selectOption('.khota-hl-sheet select', { index: 1 });
  await t.click('.khota-hl-dot[aria-label="أخضر"]'); await t.fill('.khota-hl-sheet input', 'TEST للمجموعة');
  await t.click('.khota-hl-btn:has-text("احفظ")'); await t.waitForTimeout(1500);
  check('group mark saved', dbCount("->whereNotNull('group_id')") === '1');
  // the child view (QR from W4) sees it, read-only
  const tok = php(`echo 'R:'.App\\Services\\Kid\\KidAccount::token(App\\Models\\Child::withoutGlobalScopes()->find(1))."\\n";`);
  const kctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await kctx.addInitScript(init);
  const k = await kctx.newPage(); k.on('pageerror', (e) => errs.push(String(e)));
  if (tok) {
    await k.goto(`${BASE}/kid/q/${tok}`, { waitUntil: 'networkidle' });
    await k.goto(`${BASE}/kid/home/mushaf?surah=113`, { waitUntil: 'networkidle' }); await k.waitForTimeout(1500);
    check('child view shows the group mark', await k.locator('.khota-mk-2').count() >= 1);
    check('child view shows NOT the guardian\'s personal marks', await k.locator('.khota-mk-3, .khota-mk-4').count() === 0);
    await k.screenshot({ path: `${EV}w7-kid-group-360-light.png` });
  } else check('child account token (W4)', false);
  check('no page errors', errs.length === 0, errs.slice(0, 2).join(' | '));
} finally {
  php(`DB::table('highlights')->where('note', 'like', 'TEST%')->delete(); echo "R:ok\\n";`);
  await b.close();
}
console.log(`${out.filter(Boolean).length}/${out.length} PASS`); process.exit(out.every(Boolean) ? 0 : 1);
