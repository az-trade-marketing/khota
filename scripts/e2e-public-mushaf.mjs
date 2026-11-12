// UPDATE-03 W3: the public Mushaf, LOGGED OUT — every feature + no child data + other routes → login. Screenshots 5 widths × 2 themes.
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
import fs from 'node:fs';
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-03/', import.meta.url).pathname;
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const out = [];
const check = (name, ok, extra = '') => { out.push({ name, ok }); console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? ' — ' + extra : ''}`); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const ctx = await b.newContext({ viewport: { width: 412, height: 900 } });
const p = await ctx.newPage();
const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
const res = await p.goto(`${BASE}/login`);
check('login page has «افتح المصحف من غير تسجيل»', await p.getByText('افتح المصحف من غير تسجيل').isVisible());
await Promise.all([p.waitForNavigation(), p.click('text=افتح المصحف من غير تسجيل')]);
await p.waitForLoadState('networkidle');
check('public Mushaf opens logged out', new URL(p.url()).pathname === '/mushaf' && await p.locator('[data-page]').count() === 1);
check('header: product + «دخول»', await p.locator('header a:has-text("دخول")').isVisible());
const body0 = await p.locator('body').innerText();
check('no child data / no strength overlay', !/يوسف|ثبات الحفظ:/.test(body0));
// navigation
await p.click('[data-khota-topbar] button[aria-haspopup=dialog]'); await p.click('[aria-label="انتقل في المصحف"] button:text-is("صفحة")'); await p.fill('input[aria-label="اذهب لصفحة"]', '٥٠'); await p.press('input[aria-label="اذهب لصفحة"]', 'Enter'); await sleep(1200);
check('go to page (Arabic digits) → 50', (await p.locator('[data-page]').first().getAttribute('data-page')) === '50');
await p.click('[data-khota-topbar] button[aria-haspopup=dialog]'); await p.click('[aria-label="انتقل في المصحف"] button:text-is("جزء")'); await p.click('[aria-label="انتقل في المصحف"] button:text-is("٣٠")'); await sleep(1200);
check('juz 30 jump → page 582', (await p.locator('[data-page]').first().getAttribute('data-page')) === '582');
await p.click('[data-khota-topbar] button[aria-haspopup=dialog]'); await sleep(600);
const search = p.locator('input[x-ref=sq]');
if (await search.isVisible()) { await search.fill('الملك'); await sleep(300); await p.locator('[aria-label="انتقل في المصحف"] button:has-text("الملك")').first().click().catch(() => {}); await sleep(1200); }
check('surah search «الملك» → page 562', (await p.locator('[data-page]').first().getAttribute('data-page')) === '562');
const before = await p.locator('[data-page]').first().getAttribute('data-page');
await p.click('button[x-on\\:click="manual(() => $wire.flip(1))"]').catch((e) => console.log(String(e).slice(0, 120))); await sleep(1500);
check('flip to next page', +(await p.locator('[data-page]').first().getAttribute('data-page')) === +before + 1);
// playback + highlight + follow, «كرّر واحفظ», speed
await p.goto(`${BASE}/mushaf/surah/114`, { waitUntil: 'networkidle' });
const t0 = await p.evaluate(() => performance.now());
await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 114, from: 1, to: 6, child: null, preset: { each: 2, range: 1, pause: 0.25 } } })));
await p.waitForFunction(() => window.khotaAudio && !window.khotaAudio.paused, null, { timeout: 30000 }).catch(() => {});
await p.evaluate(() => Alpine.store('player').set('speed', 2));
await sleep(16000);
const log = await p.evaluate((t) => window.khotaPlayLog.filter((x) => x.t > t), t0);
check('guest playback with «كرّر واحفظ» ×2 + speed', log.length >= 3 && log.every((x) => x.k.startsWith('114:')), `${log.length} items, engine ${[...new Set(log.map((x) => x.mode))].join('→')}`);
check('ayah highlight on the page', await p.locator('.khota-playing').count() === 1);
const reciters = await p.evaluate(() => (Alpine.store('player').m?.reciters || []).length);
check('reciter choice (verified only) available', reciters >= 1, `${reciters} reciters`);
await p.screenshot({ path: `${EV}w3-public-playing-412-light.png` });
await p.evaluate(() => Alpine.store('player').close());
// lite mode + offline download button present
await p.click('button:has-text("وضع خفيف")');
check('«وضع خفيف» toggles for guests', (await p.evaluate(() => document.documentElement.dataset.lite)) === '1');
await p.click('button:has-text("وضع خفيف")');
check('offline download per surah offered', await p.locator('button:has-text("نزّل")').count() + await p.locator('button:has-text("حمّل")').count() > 0 || await p.locator('text=بدون نت').count() > 0);
// other routes → login, no child data
for (const u of ['/app', '/parent', '/admin', '/app/1', '/notifications']) {
  await p.goto(BASE + u);
  check(`logged-out ${u} → login`, new URL(p.url()).pathname === '/login');
}
check('no JS errors', errs.length === 0, errs.slice(0, 2).join(' | '));
await ctx.close();
// screenshots 5 widths × 2 themes
for (const theme of ['light', 'dark']) for (const w of [360, 412, 768, 1024, 1440]) {
  const c = await b.newContext({ viewport: { width: w, height: 900 }, colorScheme: theme });
  await c.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  const q = await c.newPage(); await q.goto(`${BASE}/mushaf/surah/67`, { waitUntil: 'networkidle' }); await sleep(500);
  await q.screenshot({ path: `${EV}w3-public-mushaf-${w}-${theme}.png` });
  await c.close();
}
await b.close();
fs.writeFileSync(`${EV}w3-public-e2e.json`, JSON.stringify(out, null, 2));
const failed = out.filter((x) => !x.ok).length;
console.log(`\n${out.length - failed}/${out.length} PASS`);
process.exit(failed ? 1 : 0);
