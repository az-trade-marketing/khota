// UPDATE-04 W0 (UPDATE-03-ADD1) proof on a TEST clone, phone viewport: temp login → forced change WITHOUT «current» →
// DOUBLE TAP on «حفظ» → lands on home, no «الحالية مش صحيحة». Never a real member.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const cred = JSON.parse(fs.readFileSync(new URL('../storage/app/private/e2e/onboard-w1.json', import.meta.url), 'utf8'));
const EV = new URL('../docs/evidence/update-04/', import.meta.url).pathname;
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true, userAgent: 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36' });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
const p = await ctx.newPage(); const out = {};
await p.goto(`${BASE}/login`); await p.fill('#login', cred.members[0]); await p.fill('#password', cred.password.replace(/\d/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]));
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
out.onChangeScreen = new URL(p.url()).pathname === '/password/change';
out.asksCurrent = await p.locator('#current_password').count() > 0;
const np = 'nw' + Math.random().toString(36).slice(2, 8) + '4';
await p.fill('#password', np); await p.fill('#password_confirmation', np);
await p.click('button:has-text("اظهر") >> nth=0'); out.eyeShows = (await p.getAttribute('#password', 'type')) === 'text';
await p.screenshot({ path: `${EV}w0-forced-change-412.png`, fullPage: true });
const btn = p.locator('button[type=submit]');
await Promise.all([p.waitForNavigation(), btn.dblclick()]); // the real member's double tap
await p.waitForLoadState('networkidle');
out.landed = new URL(p.url()).pathname;
out.falseError = (await p.locator('body').innerText()).includes('كلمة السر الحالية مش صحيحة');
await p.screenshot({ path: `${EV}w0-after-save-412.png` });
out.pass = out.onChangeScreen && !out.asksCurrent && out.eyeShows && out.landed !== '/password/change' && !out.falseError;
console.log(JSON.stringify(out));
await b.close(); process.exit(out.pass ? 0 : 1);
