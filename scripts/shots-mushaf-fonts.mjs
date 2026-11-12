// UPDATE-03 W6: rasterise sample Mushaf pages (public Mushaf) — fonts loaded check + page element screenshots.
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-03/', import.meta.url).pathname;
const pages = (process.argv[2] || '1,2,48,176,5,226,236,562,582,604').split(',').map(Number);
const themes = (process.argv[3] || 'light').split(',');
const b = await chromium.launch();
for (const theme of themes) {
  const ctx = await b.newContext({ viewport: { width: 412, height: 1100 }, colorScheme: theme, deviceScaleFactor: 2 });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  const p = await ctx.newPage();
  for (const n of pages) {
    await p.goto(`${BASE}/mushaf/${n}`, { waitUntil: 'networkidle' });
    await p.evaluate(() => document.fonts.ready);
    const loaded = await p.evaluate(() => ['Digital Khatt', 'KFGQPC SurahName', 'KFGQPC Symbols', 'KFGQPC SurahHeader', 'Cairo'].map((f) => [f, document.fonts.check(`20px "${f}"`)]));
    await p.locator('[data-page]').first().screenshot({ path: `${EV}w6-page-${n}-${theme}.png` });
    console.log(n, theme, JSON.stringify(Object.fromEntries(loaded)));
  }
  await ctx.close();
}
await b.close();
