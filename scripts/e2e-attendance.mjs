// E2E: teacher marks attendance for a 15+ child halaqa in < 30 s (T5).
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: teacher') && l.includes('محمود'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const b = await chromium.launch(); const p = await (await b.newContext({ viewport: { width: 390, height: 844 } })).newPage();
await p.goto('https://test.khota.app/login'); await p.fill('input[name=login]', login); await p.fill('input[name=password]', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
const date = process.argv[2] || '2026-11-14';
await p.goto(`https://test.khota.app/attendance/1?date=${date}`, { waitUntil: 'networkidle' });
const t0 = Date.now();
await p.click('button:has-text("الكل حاضر")'); await p.waitForLoadState('networkidle');
const rows = p.locator('[wire\\:key^=att-]');
const n = await rows.count();
for (const [i, s] of [[1, 'غايب'], [3, 'متأخر'], [5, 'بعذر']]) { await rows.nth(i).locator(`button:has-text("${s}")`).click(); }
await p.waitForLoadState('networkidle');
const ms = Date.now() - t0;
await p.screenshot({ path: 'docs/evidence/phase-3/attendance-390.png', fullPage: true });
console.log(JSON.stringify({ children: n, ms }));
await b.close();
