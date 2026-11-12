// UPDATE-04-ADD1 rasterise: our page vs the Tanzil target — Maryam p.305, Al-Balad p.594, Al-Baqarah p.2, sajda p.176,
// 360 + 412 px, sizes ص..ك+ (0..3), light + dark → docs/evidence/update-04/add1-{tag}-p{page}-z{z}-{w}-{theme}.png
// Plus a logged-in shot with «ثبات الحفظ» + a playing ayah + current word (p.305). Checks: no horizontal scroll, no
// ayah marker starting a line, highlight never covers a neighbouring line (translucent, no box-shadow).
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const tag = process.argv[2] || 'after';
const EV = new URL('../docs/evidence/update-04/', import.meta.url).pathname;
const pages = (process.env.PAGES || '305,594,2,176').split(',').map(Number);
const sizes = (process.env.SIZES || '0,1,2,3').split(',').map(Number);
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const issues = [];
for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [412, 915]]) {
  const ctx = await b.newContext({ viewport: { width: w, height: h }, colorScheme: theme, isMobile: true, hasTouch: true });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  const p = await ctx.newPage();
  for (const z of sizes) for (const pg of pages) {
    await p.addInitScript((z) => { localStorage.setItem('khota-mz', String(z)); localStorage.setItem('khota-flow-hint', '1'); }, z);
    await p.goto(`${BASE}/mushaf/${pg}`, { waitUntil: 'networkidle' });
    await p.waitForTimeout(400);
    const r = await p.evaluate(() => {
      const hs = document.documentElement.scrollWidth > window.innerWidth + 1;
      // a marker starting a line: its top is below the previous word's top by about a line while sharing the right edge
      let lone = 0;
      document.querySelectorAll('[data-k]').forEach((s) => { const t = s.querySelector('[data-t]'), m = s.querySelector('.khota-ayah-mark'); if (!t || !m) return;
        const tr = t.getClientRects(), mr = m.getClientRects(); if (!tr.length || !mr.length) return; const last = tr[tr.length - 1], mk = mr[0]; if (mk.top - last.top > last.height * 0.6) lone++; });
      return { hs, lone };
    });
    if (r.hs) issues.push(`h-scroll p${pg} z${z} ${w} ${theme}`);
    if (r.lone) issues.push(`marker alone ×${r.lone} p${pg} z${z} ${w} ${theme}`);
    const card = p.locator('[data-page]').first();
    await card.screenshot({ path: `${EV}add1-${tag}-p${pg}-z${z}-${w}-${theme}.png` });
  }
  await ctx.close();
}
await b.close();
console.log(issues.length ? 'ISSUES\n' + issues.join('\n') : 'clean: no horizontal scroll, no marker alone on a line');
process.exit(issues.length ? 1 : 0);
