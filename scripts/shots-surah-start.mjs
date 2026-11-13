// UPDATE-07 W1/W2 evidence: public Mushaf pages 1, 2, 50, 235 (Hud end + Yusuf start), 604 at 360 / 768 / 1280, with the
// «حمّل المصحف» pack installed (rich fonts), light (+ dark with DARK=1). Usage: node scripts/shots-surah-start.mjs <label>
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const LABEL = process.argv[2] || 'now';
const EV = new URL('../docs/evidence/update-07/', import.meta.url).pathname;
const themes = process.env.DARK ? ['light', 'dark'] : ['light'];
const b = await chromium.launch({ channel: 'chromium' });
const ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
await ctx.addInitScript(() => { try { sessionStorage.setItem('khota-pack-later', '1'); } catch (e) {} });
const p = await ctx.newPage();
await p.goto(`${BASE}/mushaf/2`, { waitUntil: 'networkidle' });
await p.evaluate(() => window.khotaPack.install(() => {})); await p.waitForTimeout(500);
const out = [];
for (const theme of themes) {
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  for (const [w, h] of [[360, 800], [768, 1024], [1280, 900]]) {
    await p.setViewportSize({ width: w, height: h });
    for (const pg of [1, 2, 50, 235, 604]) {
      await p.goto(`${BASE}/mushaf/${pg}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(900);
      const card = p.locator('[data-page]').first();
      const f = `${EV}w1-${LABEL}-p${pg}-${w}-${theme}.png`;
      await card.screenshot({ path: f }); out.push(f);
    }
  }
}
console.log(out.length + ' shots');
await b.close();
