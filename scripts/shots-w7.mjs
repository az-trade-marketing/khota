// UPDATE-03 W7: the new UI — main screens at 360 / 768 / 1024 in both themes (viewport shots, fixed nav visible).
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-03/', import.meta.url).pathname;
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const screens = [['home', '/app/1/plan'], ['map', '/app/1'], ['tasmee', '/app/1/tasmee?surah=113&from=1&to=5'], ['mushaf', '/app/1/mushaf'], ['parent', '/parent']];
const widths = (process.argv[2] || '360,768,1024').split(',').map(Number);
const b = await chromium.launch(); const errs = [];
for (const theme of ['light', 'dark']) for (const w of widths) {
  const ctx = await b.newContext({ viewport: { width: w, height: w < 700 ? 800 : 900 }, colorScheme: theme });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-hint-tasmee', '1'); });
  const p = await ctx.newPage(); p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  for (const [n, path] of screens) {
    await p.goto(BASE + path, { waitUntil: 'networkidle' }); await p.waitForTimeout(400);
    await p.screenshot({ path: `${EV}w7-${n}-${w}-${theme}.png` });
  }
  await ctx.close();
}
await b.close();
console.log('done', errs.length ? 'JS errors: ' + errs.slice(0, 3).join(' | ') : 'no JS errors');
