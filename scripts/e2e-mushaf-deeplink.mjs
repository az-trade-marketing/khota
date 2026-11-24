// UPDATE-08 W0: «افتح في المصحف» / ▶ open the Mushaf AT the ayat, marked, playing with the repeat sheet (see + hear) —
// from the «السور» row ▶ (Ash-Shams), the surah sheet «اسمع», today's plan card «اسمع»; back button + home everywhere.
// Demo parent (read-only screens; playing writes nothing). Screenshots 360 / 768, light + dark.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-08/';
fs.mkdirSync(EV, { recursive: true });
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); sessionStorage.setItem('khota-pack-later', '1'); });
const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
const state = () => p.evaluate(() => ({ path: location.pathname, hl: [...document.querySelectorAll('.khota-hl-range')].map((e) => e.dataset.k), on: !!(window.Alpine && Alpine.store('player') && Alpine.store('player').on), open: !!(window.Alpine && Alpine.store('player') && Alpine.store('player').open) }));
// 1 «السور» row ▶ (Ash-Shams = 91)
await p.goto(`${BASE}/app/1`, { waitUntil: 'networkidle' });
await p.screenshot({ path: `${EV}w0-map-rows-360-light.png` });
await p.locator('a[aria-label^="افتح سورة الشمس"]').first().click().catch(async () => { await p.evaluate(() => [...document.querySelectorAll('a')].find((a) => /surah=91&/.test(a.href)).click()); });
await p.waitForURL(/mushaf/, { timeout: 15000 }); await p.waitForTimeout(3500);
let s = await state();
check('«السور» ▶ → Mushaf at Ash-Shams, ayat marked', s.path.endsWith('/mushaf') && s.hl.includes('91:1'), JSON.stringify(s.hl.slice(0, 3)));
check('… playing with the repeat sheet open (see + hear)', s.on && s.open, JSON.stringify(s));
await p.screenshot({ path: `${EV}w0-deeplink-shams-360-light.png` });
check('back button on the Mushaf', await p.locator('[data-khota-topbar] button[aria-label="رجوع"]').count() === 1);
await p.evaluate(() => { try { Alpine.store('player').close(); } catch (e) {} });
// 2 surah sheet «اسمع» (Al-‘Alaq = 96)
await p.goto(`${BASE}/app/1?surah=96`, { waitUntil: 'networkidle' });
await p.evaluate(() => Livewire.dispatch('pick-surah', { surah: 96 })); await p.waitForTimeout(1500);
const href = await p.evaluate(() => [...document.querySelectorAll('#surah-card a')].find((a) => a.textContent.trim() === 'اسمع')?.href);
check('surah sheet «اسمع» is a Mushaf deep link (surah 96, play)', !!href && /surah=96/.test(href) && /play=1/.test(href), href || '');
// 3 plan card «اسمع»
await p.goto(`${BASE}/app/1/plan`, { waitUntil: 'networkidle' });
const ph = await p.evaluate(() => [...document.querySelectorAll('a')].find((a) => a.textContent.trim().endsWith('اسمع') && /mushaf/.test(a.href))?.href);
check('plan card «اسمع» opens the Mushaf at the portion', !!ph && /ayah=\d+/.test(ph) && /to=\d+/.test(ph), ph || '');
if (ph) { await p.goto(ph, { waitUntil: 'networkidle' }); await p.waitForTimeout(3000); s = await state(); check('… range marked', s.hl.length > 0, s.hl.length + ' ayat'); }
// back + home on a sub-screen
await p.goto(`${BASE}/app/1/medals`, { waitUntil: 'networkidle' });
check('«رجوع» on a sub-screen; bottom nav still there', await p.locator('header button[aria-label="رجوع"]').count() === 1 && await p.locator('[data-khota-nav]').isVisible());
await p.goto(`${BASE}/app/1/today`, { waitUntil: 'networkidle' }); // UPDATE-09: the home root is «النهارده»
check('no «رجوع» on the home root', await p.locator('header button[aria-label="رجوع"]').count() === 0);
for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024]]) {
  await p.setViewportSize({ width: w, height: h }); await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await p.goto(`${BASE}/app/1`, { waitUntil: 'networkidle' }); await p.screenshot({ path: `${EV}w0-map-rows-${w}-${theme}.png` });
  await p.goto(`${BASE}/app/1/mushaf?surah=91&ayah=1&to=8`, { waitUntil: 'networkidle' }); await p.waitForTimeout(800);
  await p.screenshot({ path: `${EV}w0-deeplink-${w}-${theme}.png` });
}
check('no JS errors', errs.length === 0, errs[0] || '');
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
