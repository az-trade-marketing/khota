// UPDATE-02 W2 screenshots (360 + 1440, light + dark): owner «المجموعات», group switcher, sub-group responsibles.
// Needs a TEMPORARY owner (storage/app/private/e2e/owner.json, deleted right after) — never Nasser's own owner account.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const root = new URL('../', import.meta.url);
const own = JSON.parse(fs.readFileSync(new URL('storage/app/private/e2e/owner.json', root), 'utf8'));
const EV = new URL('docs/evidence/update-02/', root);
const b = await chromium.launch();
const out = [];
for (const v of [{ w: 360, theme: 'light' }, { w: 1440, theme: 'dark' }, { w: 1440, theme: 'light' }, { w: 360, theme: 'dark' }]) {
  const tag = `${v.w}-${v.theme}`;
  const ctx = await b.newContext({ viewport: { width: v.w, height: v.w < 800 ? 800 : 900 }, colorScheme: v.theme });
  await ctx.addCookies([{ name: 'khota_theme', value: v.theme, url: BASE }]);
  const p = await ctx.newPage();
  await p.goto(`${BASE}/login`); await p.fill('#login', own.login); await p.fill('#password', own.password);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.evaluate(() => localStorage.setItem('khota-tour-admin', '1'));
  const r = await p.goto(`${BASE}/admin/groups`); await p.waitForLoadState('networkidle');
  out.push({ shot: `w2-groups-${tag}`, status: r.status() });
  await p.screenshot({ path: new URL(`w2-groups-${tag}.png`, EV).pathname, fullPage: true });
  // enter «دار النور» → sub-groups page with the responsibles editor
  await p.goto(`${BASE}/admin/groups`);
  await Promise.all([p.waitForNavigation(), p.locator('form:has(input[name=group_id][value="1"]) button').click()]);
  const h = await p.goto(`${BASE}/admin/halaqat`); await p.waitForLoadState('networkidle');
  await p.locator('button:has-text("تعديل")').first().click().catch(() => {}); await p.waitForTimeout(800);
  out.push({ shot: `w2-subgroups-${tag}`, status: h.status() });
  await p.screenshot({ path: new URL(`w2-subgroups-${tag}.png`, EV).pathname, fullPage: true });
  if (v.w === 360) { // the switcher lives in the app menu on phones
    await p.goto(`${BASE}/admin`); await p.waitForLoadState('networkidle');
    await p.locator('button[aria-label="القائمة"], button:has-text("☰")').first().click().catch(() => {}); await p.waitForTimeout(500);
    await p.screenshot({ path: new URL(`w2-switcher-${tag}.png`, EV).pathname });
  }
  await ctx.close();
}
await b.close();
console.log(JSON.stringify(out));
