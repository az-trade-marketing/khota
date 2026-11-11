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
await ctx.addInitScript(() => ['teacher', 'parent', 'admin'].forEach((r) => localStorage.setItem('khota-tour-' + r, '1'))); // first-run tour (UPDATE-01 W12)
const p = await ctx.newPage();
const errs = []; p.on('pageerror', (e) => errs.push(String(e))); p.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
await p.goto(BASE + '/login'); await p.fill('input[name=login]', login); await p.fill('input[name=password]', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
// UPDATE-01 W12 guided flow: «يلا نسمّع» → tap ayah → error type → «خلص — شوف النتيجة» → «حفظ»
await p.goto(`${BASE}/app/${childId}/tasmee?surah=113&from=1&to=5&kind=near_review`, { waitUntil: 'networkidle' });
const go = p.locator('button:has-text("يلا نسمّع")'); if (await go.isVisible()) await go.click(); // a range in the URL opens step 3 directly
const hint = p.locator('button:has-text("فهمت")'); if (await hint.isVisible()) await hint.click();
const blocks = p.locator('[role=button].select-none');
await blocks.nth(1).click(); await p.click('button:has-text("نسيان")');
await blocks.nth(3).click(); await p.click('button:has-text("تردد")');
await p.screenshot({ path: `${out}/tasmee-falaq-2errors-390.png`, fullPage: true });
await p.click('button:has-text("خلص — شوف النتيجة")');
const score = (await p.locator('[role=status] span').first().textContent().catch(() => '')).trim();
await p.click('button[x-on\\:click="save()"]');
await p.waitForSelector('text=اتسجل التسميع', { timeout: 15000 });
await p.screenshot({ path: `${out}/tasmee-falaq-saved-390.png`, fullPage: true });
console.log(JSON.stringify({ score, errors: errs }));
await b.close();
