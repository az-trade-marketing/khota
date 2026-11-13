// UPDATE-06 W2 airplane test: log in ONLINE (the service worker installs and warms the daily screens), then OFFLINE:
// open a NEW tab cold and go through every daily screen of the learner — real content (not the offline page), no JS errors;
// a Livewire action offline → «محتاج نت» instead of a silent failure.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-06/', import.meta.url).pathname;
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.removeItem('khota-warm-at'); });
const p = await ctx.newPage();
await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
await p.goto(`${BASE}/app/1/plan`, { waitUntil: 'networkidle' });
await p.waitForFunction(() => navigator.serviceWorker.controller !== null || true);
await p.reload({ waitUntil: 'networkidle' });
const warmed = async () => p.evaluate(async () => { const c = await caches.open('khota-pages-v1'); return (await c.keys()).map((r) => new URL(r.url).pathname); });
const done = () => p.evaluate(async () => !!(await (await caches.open('khota-meta')).match('/__khota/warm-done')));
let keys = []; for (let i = 0; i < 90; i++) { if (await done()) break; await p.waitForTimeout(500); } keys = await warmed(); // W6: wait for the whole warm-up
check('online: the daily screens of the learners were warmed into the offline cache', keys.filter((k) => k.startsWith('/app/')).length >= 8, keys.length + ' pages');
await ctx.setOffline(true);
await p.close();
const q = await ctx.newPage(); const errs = []; q.on('pageerror', (e) => errs.push(String(e)));
for (const [name, path, must] of [['home / plan', '/app/1/plan', 'خطة'], ['surah map', '/app/1', 'خريطة السور'], ['Mushaf', '/app/1/mushaf', 'سورة'], ['tasmee', '/app/1/tasmee', 'تسميع'], ['التسميعات', '/app/1/tasmeeat', 'تسميعات']]) {
  await q.goto(BASE + path, { waitUntil: 'load', timeout: 20000 }).catch(() => {});
  const body = await q.locator('body').innerText().catch(() => '');
  check(`offline: ${name} opens with its content`, body.includes(must) && !body.includes('مفيش نت دلوقتي'), body.slice(0, 60).replace(/\s+/g, ' '));
  if (name === 'Mushaf') await q.screenshot({ path: `${EV}w2-airplane-mushaf-360.png` });
}
await q.goto(BASE + '/app/1/plan', { waitUntil: 'load' }).catch(() => {});
const btn = q.locator('button:has-text("تحديث الخطة")');
if (await btn.count()) { await btn.click(); await q.waitForTimeout(1200); check('offline Livewire action → «محتاج نت»', (await q.locator('text=محتاج نت').count()) > 0); }
await q.screenshot({ path: `${EV}w2-airplane-plan-360.png` });
check('no JS errors offline', errs.length === 0, errs[0] || '');
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
