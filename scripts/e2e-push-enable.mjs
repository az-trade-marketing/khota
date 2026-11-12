// UPDATE-05 W0 proof on a TEST clone (created + removed here). Headless Chromium has no push-service keys, so:
// 1) «فعّل» calls Notification.requestPermission() SYNCHRONOUSLY inside the tap (user activation still active — the
//    condition for Chrome to show the prompt), then 2) with the prompt answered «سماح» and the browser's subscription
//    mocked, the subscription is POSTed and saved for THIS user (DB row); 3) «denied» → the Arabic steps (🔒 → الأذونات…);
// 4) the device panel shows SW ✓ / permission / subscribed. The REAL phone test stays in BLOCKED.md.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-05/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const uid = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST تذكير', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent'); echo 'R:'.$u->id."\\n";`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
try {
  for (const answer of ['granted', 'denied']) {
    const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true, userAgent: 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36' });
    await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
    await ctx.addInitScript((answer) => {
      let state = 'default';
      Object.defineProperty(Notification, 'permission', { get: () => state, configurable: true });
      window.__perm = [];
      Notification.requestPermission = function () { window.__perm.push({ active: navigator.userActivation ? navigator.userActivation.isActive : null, t: Date.now() }); state = answer; return Promise.resolve(answer); };
      const fake = { endpoint: 'https://fcm.googleapis.com/fcm/send/TEST-' + Math.random().toString(36).slice(2), toJSON() { return { endpoint: this.endpoint, keys: { p256dh: 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', auth: 'tBHItJI5svbpez7KI4CCXg' } }; }, unsubscribe() { return Promise.resolve(true); } };
      let sub = null;
      if (window.PushManager) { PushManager.prototype.getSubscription = function () { return Promise.resolve(sub); }; PushManager.prototype.subscribe = function () { sub = fake; return Promise.resolve(fake); }; }
    }, answer);
    const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
    await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(`${BASE}/reminders`, { waitUntil: 'networkidle' });
    await p.evaluate(async () => { await navigator.serviceWorker.register('/sw.js', { scope: '/' }); await navigator.serviceWorker.ready; });
    await p.reload({ waitUntil: 'networkidle' }); await p.waitForTimeout(600);
    const btn = p.locator('button:has-text("فعّل التذكير على الجهاز ده")');
    check(`[${answer}] the button shows on this device (not hidden by another device's subscription)`, await btn.isVisible());
    await p.screenshot({ path: `${EV}w0-before-${answer}-412-light.png`, fullPage: true });
    await btn.click(); await p.waitForTimeout(1500);
    const perm = await p.evaluate(() => window.__perm);
    check(`[${answer}] requestPermission called once, INSIDE the tap (user activation active)`, perm.length === 1 && perm[0].active === true, JSON.stringify(perm));
    if (answer === 'granted') {
      const n = php(`echo 'R:'.DB::table('push_subscriptions')->where('subscribable_id', ${uid})->count()."\\n";`);
      check('subscription saved for this user', n === '1', n + ' row(s)');
      check('panel: subscribed ✓', await p.locator('text=التذكير شغال على الجهاز ده ✓').isVisible());
    } else {
      check('blocked → Arabic steps (🔒 → الأذونات → الإشعارات → سماح)', await p.locator('text=الإشعارات مقفولة للموقع ده').isVisible());
    }
    const panel = await p.locator('details:has-text("حالة التذكير على الجهاز ده")').innerText();
    check(`[${answer}] device panel shows SW / permission / subscription`, panel.includes('Service Worker') && /✓ شغال/.test(panel), panel.replace(/\s+/g, ' ').slice(0, 160));
    await p.screenshot({ path: `${EV}w0-after-${answer}-412-light.png`, fullPage: true });
    check(`[${answer}] no JS errors`, errs.length === 0, errs[0] || '');
    await ctx.close();
  }
} finally {
  php(`DB::table('push_subscriptions')->where('subscribable_id', ${uid})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${uid})->delete(); DB::table('sessions')->where('user_id', ${uid})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${uid})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
