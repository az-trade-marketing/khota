// UPDATE-02 ADD1 proof: an expired session/token on /login never shows «419 PAGE EXPIRED».
// open /login → delete the session (cookies) → submit → back on /login with the Arabic hint → submit again → logged in.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.startsWith('role: supervisor'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 390, height: 844 } });
const p = await ctx.newPage();
const out = {};
await p.goto(`${BASE}/login`);
await p.fill('#login', login); await p.fill('#password', pw);
await ctx.clearCookies(); // the session (and its CSRF token) is gone, like a page left open for hours
const [r1] = await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
const html = await p.content();
out.first = { path: new URL(p.url()).pathname, status: r1?.status(), hint: html.includes('الصفحة فضلت مفتوحة كتير، دوس تاني'), raw419: /PAGE EXPIRED|419/.test(await p.locator('body').innerText()), loginKept: await p.inputValue('#login') };
await p.screenshot({ path: new URL('../docs/evidence/update-03/add1-419-back-on-login-390.png', import.meta.url).pathname, fullPage: true });
await p.fill('#password', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
out.second = { path: new URL(p.url()).pathname };
out.pass = out.first.path === '/login' && out.first.hint && !out.first.raw419 && out.first.loginKept === login && out.second.path !== '/login';
console.log(JSON.stringify(out));
await b.close();
process.exit(out.pass ? 0 : 1);
