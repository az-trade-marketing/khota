// UPDATE-09 visual check: the v2 screens on TEST clones (khota:ux-fixtures), light + dark, 360 / 412 / 768 → docs/evidence/update-09/
// Usage: node scripts/shots-v2.mjs [persona=a] [widths=412] [themes=light]
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const OUT = process.env.OUT || ROOT + 'docs/evidence/update-09/'; fs.mkdirSync(OUT, { recursive: true });
const persona = process.argv[2] || 'a';
const widths = (process.argv[3] || '412').split(',').map(Number);
const themes = (process.argv[4] || 'light').split(',');
const FX = JSON.parse(execSync(`cd ${ROOT} && php artisan khota:ux-fixtures create`).toString().split('\n').find((l) => l.startsWith('R:')).slice(2));
const b = await chromium.launch({ channel: 'chromium' });
const errs = [];
try {
  for (const theme of themes) for (const w of widths) {
    const ctx = await b.newContext({ viewport: { width: w, height: w >= 768 ? 1024 : 844 }, isMobile: w < 768, hasTouch: true, locale: 'ar-EG', colorScheme: theme === 'dark' ? 'dark' : 'light' });
    await ctx.addInitScript((t) => { try { localStorage.setItem('khota-theme', t); } catch (e) {} }, theme);
    const p = await ctx.newPage(); p.on('pageerror', (e) => errs.push(String(e))); p.on('console', (m) => { if (m.type() === 'error') errs.push(m.text()); });
    const tag = `${persona}-${w}-${theme}`;
    await p.goto(`${BASE}/login`); await p.fill('#login', FX[persona].login); await p.fill('#password', FX[persona].password);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
    const shot = async (n) => { await p.waitForTimeout(600); await p.screenshot({ path: `${OUT}v2-${n}-${tag}.png` }); };
    await shot('today');
    const cid = FX[persona].children[0];
    await p.goto(`${BASE}/app/${cid}/session`); await p.waitForLoadState('networkidle'); await shot('listen');
    await p.click('[data-v2-screen="listen"] [data-primary]'); await shot('memorise');
    await p.click('[data-v2-screen="memorise"] [data-primary]');
    await p.locator('[data-w].v2-w').nth(3).click(); await shot('recite');
    await p.click('[data-v2-screen="recite"] [data-primary]'); await shot('result');
    await p.goto(`${BASE}/app/${cid}/schedule`); await p.waitForLoadState('networkidle'); await shot('schedule');
    await p.locator('[data-day-row][data-tomorrow], [data-day-row][data-future]').first().click(); await shot('editday');
    await p.goto(`${BASE}/more`); await p.waitForLoadState('networkidle'); await shot('more');
    await ctx.close();
  }
} finally {
  execSync(`cd ${ROOT} && php artisan khota:ux-fixtures purge`);
  await b.close();
}
console.log(errs.length ? 'ERRORS:\n' + [...new Set(errs)].join('\n') : 'no page errors');
