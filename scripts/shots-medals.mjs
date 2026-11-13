// UPDATE-07 W5 evidence: «أوسمة» page (demo parent, child 1) + the plan strip, light + dark at 360 / 768 / 1280.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-07/';
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const b = await chromium.launch({ channel: 'chromium' });
const ctx = await b.newContext({ viewport: { width: 360, height: 800 } });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024], [1280, 900]]) {
  await p.setViewportSize({ width: w, height: h }); await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await p.goto(`${BASE}/app/1/medals`, { waitUntil: 'networkidle' }); await p.screenshot({ path: `${EV}w5-medals-${w}-${theme}.png`, fullPage: true });
}
await p.setViewportSize({ width: 360, height: 800 }); await ctx.addCookies([{ name: 'khota_theme', value: 'light', url: BASE }]);
await p.goto(`${BASE}/app/1/plan`, { waitUntil: 'networkidle' }); await p.locator('a[href$="/medals"]').first().scrollIntoViewIfNeeded();
await p.screenshot({ path: `${EV}w5-plan-strip-360-light.png` });
const href = await p.goto(`${BASE}/app/1/medals`, { waitUntil: 'networkidle' }).then(() => p.locator('a:has-text("اطبع")').first().getAttribute('href'));
const r = await ctx.request.get(new URL(href, BASE).href); console.log('pdf', r.status(), r.headers()['content-type'], (await r.body()).length);
fs.writeFileSync('/tmp/w5-real.pdf', await r.body());
console.log('errors', errs.length, errs[0] || '');
await b.close();
