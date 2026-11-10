// E2E (staging): tasmee Al-Falaq with 2 errors → 8.5; then an offline save that syncs once on reconnect.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = 'https://test.khota.app';
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: teacher') && l.includes('محمود'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const childId = process.argv[2] || '1';
const out = process.argv[3] || 'docs/evidence/phase-3';
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 390, height: 844 }, locale: 'ar-EG' });
const p = await ctx.newPage();
const errs = []; p.on('pageerror', (e) => errs.push(String(e))); p.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
await p.goto(BASE + '/login'); await p.fill('input[name=login]', login); await p.fill('input[name=password]', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
await p.goto(`${BASE}/app/${childId}/tasmee?surah=113&from=1&to=5`, { waitUntil: 'networkidle' });
const blocks = p.locator('[role=button].select-none');
await blocks.nth(1).click(); await p.click('button:has-text("نسيان")');
await blocks.nth(3).click(); await p.click('button:has-text("تردد")');
const score = (await p.locator('[role=status] span').first().textContent()).trim();
await p.screenshot({ path: `${out}/tasmee-falaq-2errors-390.png`, fullPage: true });
await p.click('button:has-text("حفظ التسميع")');
await p.waitForSelector('text=اتسجل التسميع', { timeout: 15000 });
await p.screenshot({ path: `${out}/tasmee-falaq-saved-390.png`, fullPage: true });
// offline save
await p.click('button:has-text("تسميع جديد")');
await blocks.nth(0).click(); await p.click('button:has-text("لحن خفي")');
await ctx.setOffline(true);
await p.click('button:has-text("حفظ التسميع")');
await p.waitForSelector('text=هيتبعت أول ما النت يرجع', { timeout: 10000 });
await p.screenshot({ path: `${out}/tasmee-offline-queued-390.png`, fullPage: true });
await ctx.setOffline(false);
await p.evaluate(() => window.dispatchEvent(new Event('online')));
await p.waitForTimeout(3000);
// second online event must not duplicate
await p.evaluate(() => window.dispatchEvent(new Event('online')));
await p.waitForTimeout(2000);
console.log(JSON.stringify({ score, errors: errs }));
await b.close();
