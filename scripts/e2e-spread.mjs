// UPDATE-03 W2: one page by default; «صفحتين جنب بعض» only when the reading area ≥ 900 px; spread keeps the single-page font size.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const EV = new URL('../docs/evidence/update-03/', import.meta.url).pathname;
const b = await chromium.launch(); const out = [];
for (const theme of ['light', 'dark']) for (const w of [360, 1024, 1440]) {
  const ctx = await b.newContext({ viewport: { width: w, height: 900 }, colorScheme: theme });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage();
  await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/1/mushaf`, { waitUntil: 'networkidle' });
  await p.click('[data-khota-topbar] button[aria-haspopup=dialog]'); await p.click('[aria-label="انتقل في المصحف"] button:text-is("صفحة")'); await p.fill('input[aria-label="اذهب لصفحة"]', '3'); await p.press('input[aria-label="اذهب لصفحة"]', 'Enter'); await p.waitForTimeout(1500);
  const pages1 = await p.locator('[data-page]').count();
  const fs1 = await p.locator('[x-ref=pages]').evaluate((e) => getComputedStyle(e).fontSize);
  const toggle = p.locator('button[aria-label="صفحتين جنب بعض"]');
  const shown = await toggle.isVisible();
  await p.screenshot({ path: `${EV}w2-mushaf-single-${w}-${theme}.png` });
  const area = await p.locator('[x-ref=pages]').evaluate((e) => e.closest('[x-data]').getBoundingClientRect().width);
  const r = { w, theme, area: Math.round(area), defaultPages: pages1, toggleShown: shown, fsSingle: fs1 };
  if (shown) {
    await toggle.click(); await p.waitForTimeout(1500);
    r.spreadPages = await p.locator('[data-page]').count();
    r.fsSpread = await p.locator('[x-ref=pages]').evaluate((e) => getComputedStyle(e).fontSize);
    r.order = await p.locator('[data-page]').evaluateAll((els) => els.map((e) => [e.dataset.page, Math.round(e.getBoundingClientRect().left)]));
    await p.screenshot({ path: `${EV}w2-mushaf-spread-${w}-${theme}.png` });
    await toggle.click(); await p.waitForTimeout(800); // back to the default for the account
  }
  // the rule is the READING AREA (≥ 900 px), not the viewport — with the W7 rail a 1024 px screen leaves ~880 px
  r.ok = r.defaultPages === 1 && (area < 900 ? !shown : shown && r.spreadPages === 2 && r.fsSpread === r.fsSingle && +r.order[0][1] > +r.order[1][1] && r.order[0][0] % 2 === 1);
  out.push(r); console.log(JSON.stringify(r));
  await ctx.close();
}
await b.close();
process.exit(out.every((x) => x.ok) ? 0 : 1);
