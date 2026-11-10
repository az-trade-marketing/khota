// usage: node scripts/shot.mjs <url> <out-prefix> [cookieJSON]
import { chromium } from '/opt/khota-playwright/node_modules/playwright/index.mjs';
const [url, out] = process.argv.slice(2);
const b = await chromium.launch();
for (const [w, h] of [[390, 844], [1440, 900]]) {
  const p = await b.newPage({ viewport: { width: w, height: h } });
  await p.goto(url, { waitUntil: 'networkidle' });
  await p.screenshot({ path: `${out}-${w}.png`, fullPage: true });
  await p.close();
}
await b.close();
