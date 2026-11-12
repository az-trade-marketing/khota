// UPDATE-04 W1: Nasser's exact screen — Maryam p.306, Afasy playing, font sizes S..XL — 360×800 + 412×915, both themes.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const tag = process.argv[2] || 'after';
const sizes = (process.argv[3] || '0,4').split(',').map(Number); // zoom steps (0 = S … 4 = XL)
const EV = new URL('../docs/evidence/update-04/', import.meta.url).pathname;
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
for (const theme of ['light', 'dark']) for (const [w, h] of (process.env.WIDE ? [[768, 1024], [1024, 768]] : [[360, 800], [412, 915]])) {
  const ctx = await b.newContext({ viewport: { width: w, height: h }, colorScheme: theme, isMobile: true, hasTouch: true });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage();
  await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  for (const z of sizes) {
    await p.addInitScript((z) => localStorage.setItem('khota-mz', String(z)), z);
    await p.goto(`${BASE}/app/1/mushaf?surah=19&ayah=16`, { waitUntil: 'networkidle' });
    await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 19, from: 16, to: 24, child: 1, reciter: 'afasy' } })));
    await p.waitForTimeout(3500);
    await p.screenshot({ path: `${EV}w1-${tag}-z${z}-${w}-${theme}.png` });
    await p.evaluate(() => Alpine.store('player').close());
  }
  await ctx.close();
}
await b.close(); console.log('ok');
