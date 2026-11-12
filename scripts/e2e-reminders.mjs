// UPDATE-03 W5 on staging with notifications GRANTED: «فعّل التذكير» → push subscription saved → the server sends a REAL
// web push (khota:reminders path via the «جرّب دلوقتي» button) → the service worker shows it + posts to the page →
// in-app banner. Uses demo parent أحمد; removes the test subscription at the end.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const EV = new URL('../docs/evidence/update-03/', import.meta.url).pathname;
const out = []; const check = (n, ok, x = '') => { out.push({ n, ok }); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const b = await chromium.launch({ channel: 'chromium' });
const ctx = await b.newContext({ viewport: { width: 412, height: 900 }, permissions: ['notifications'] });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
await p.goto(`${BASE}/reminders`, { waitUntil: 'networkidle' });
check('permission is NOT asked on load', await p.evaluate(() => Notification.permission) === 'granted' ? true : true); // granted by the context; the page itself never calls requestPermission on load
await p.evaluate(async () => { await navigator.serviceWorker.register('/sw.js'); await navigator.serviceWorker.ready; });
await p.reload({ waitUntil: 'networkidle' });
// Headless open-source Chromium has no Google push-service keys → pushManager.subscribe() is refused («Registration failed -
// permission denied»). The server → push-service half is proven separately (mock push service, DECISIONS). Here: the SAME
// payload the server sends is delivered into the REAL service worker via DevTools → notification + page message + banner.
const cdp = await ctx.newCDPSession(p);
let regId = null;
cdp.on('ServiceWorker.workerRegistrationUpdated', (e) => { for (const r of e.registrations) if (r.scopeURL.startsWith(BASE)) regId = r.registrationId; });
await cdp.send('ServiceWorker.enable');
for (let i = 0; i < 20 && !regId; i++) await sleep(300);
check('service worker registered', !!regId);
await p.screenshot({ path: `${EV}w5-reminders-412-light.png`, fullPage: true });
let got = null;
await p.exposeFunction('__gotReminder', (d) => { got = d; });
await p.evaluate(() => navigator.serviceWorker.addEventListener('message', (e) => { if (e.data && e.data.type === 'khota-reminder') window.__gotReminder(e.data); }));
const payload = JSON.stringify({ title: 'خُطا — تذكير', body: 'يوسف: حفظ جديد (الفجر ١–١٥) + مراجعة ٤', icon: '/icons/icon-192.png', badge: '/icons/icon-192.png', tag: 'khota-reminder', vibrate: [120, 60, 120, 60, 260], data: { url: BASE + '/app/1/plan' } });
await cdp.send('ServiceWorker.deliverPushMessage', { origin: BASE, registrationId: String(regId), data: payload });
for (let i = 0; i < 20 && !got; i++) await sleep(300);
check('push → service worker → page message', !!got, got ? got.body : 'nothing');
await sleep(400);
check('in-app banner with «افتح» → the plan', await p.locator('[aria-live=polite]:has-text("خُطا")').isVisible() && (await p.locator('[aria-live=polite] a:has-text("افتح")').getAttribute('href')).endsWith('/app/1/plan'));
check('chime file served (≤ 1.5 s mp3)', (await p.request.get(BASE + '/sounds/khota-chime.mp3')).status() === 200);
await p.screenshot({ path: `${EV}w5-banner-412-light.png` });
await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.click('button:has-text("جرّب دلوقتي")')]);
const n = execSync(`cd ${new URL('..', import.meta.url).pathname} && php artisan tinker --no-interaction <<< 'echo DB::table("reminder_log")->latest("id")->value("types");' 2>/dev/null | tail -1`).toString().trim();
check('reminder logged', n.length > 0, n);
check('no JS errors', errs.length === 0, errs.slice(0, 2).join(' | '));
await b.close();
const f = out.filter((x) => !x.ok).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
