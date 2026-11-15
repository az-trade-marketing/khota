// UPDATE-08 W5 proof (live): «اقتراح / شكوى / مشكلة» — a guest with a big photo (shrunk in the browser, ≤ 1600 px), a member
// OFFLINE (kept in the outbox, sent when back online), the footer / menu links. TEST rows deleted after. Screens light/dark 360/768.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-08/'; fs.mkdirSync(EV, { recursive: true });
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const IMG = '/tmp/khota-fb-test.png';
execSync(`php -r '$i=imagecreatetruecolor(3000,2000);imagefill($i,0,0,imagecolorallocate($i,200,80,40));for($k=0;$k<4000;$k++)imagesetpixel($i,rand(0,2999),rand(0,1999),rand(0,16777215));imagepng($i,"${IMG}");'`);
const b = await chromium.launch({ channel: 'chromium' });
try {
  const init = () => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); };
  // ---- guest
  const g = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await g.addInitScript(init);
  const p = await g.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  check('footer link on the login page', await p.locator('a:has-text("اقتراح / شكوى / مشكلة")').count() > 0);
  await p.click('a:has-text("اقتراح / شكوى / مشكلة")'); await p.waitForLoadState('networkidle');
  for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [768, 1024]]) {
    await g.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]); await p.setViewportSize({ width: w, height: h });
    await p.reload({ waitUntil: 'networkidle' }); await p.screenshot({ path: `${EV}w5-feedback-${w}-${theme}.png`, fullPage: true });
  }
  await g.addCookies([{ name: 'khota_theme', value: 'light', url: BASE }]); await p.setViewportSize({ width: 360, height: 800 }); await p.reload({ waitUntil: 'networkidle' });
  await p.click('label:has-text("مشكلة")');
  await p.fill('#fb-msg', 'TEST e2e — الصفحة بتقفل لوحدها');
  await p.setInputFiles('#fb-img', IMG); await p.waitForSelector('img[alt="الصورة اللي اخترتها"]:visible');
  await p.fill('#fb-contact', 'test-e2e@example.com');
  await p.click('button:has-text("ابعت")'); await p.waitForSelector('text=وصلت رسالتك', { timeout: 15000 });
  const row = JSON.parse(php(`$f = DB::table('feedback')->where('message', 'like', 'TEST e2e —%')->latest('id')->first(); echo 'R:'.json_encode(['type' => $f?->type, 'img' => $f?->image_path, 'meta' => json_decode($f?->meta ?? '{}')])."\\n";`));
  check('guest row: type + photo (re-encoded JPEG) + version + page', row.type === 'problem' && /\.jpg$/.test(row.img || '') && row.meta.version && /login/.test(row.meta.page || ''), JSON.stringify({ t: row.type, img: row.img, v: row.meta.version, page: row.meta.page }));
  await p.screenshot({ path: `${EV}w5-feedback-sent-360-light.png` });
  // ---- member, offline
  const m = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await m.addInitScript(init);
  const q = await m.newPage(); q.on('pageerror', (e) => errs.push(String(e)));
  await q.goto(`${BASE}/login`); await q.fill('#login', login); await q.fill('#password', pw);
  await Promise.all([q.waitForNavigation(), q.click('button[type=submit]')]);
  await q.goto(`${BASE}/feedback?from=/app/1/plan`, { waitUntil: 'networkidle' });
  check('member: no name / contact fields', await q.locator('#fb-contact').count() === 0);
  await m.setOffline(true);
  await q.click('label:has-text("اقتراح")'); await q.fill('#fb-msg', 'TEST e2e offline — فكرة');
  await q.click('button:has-text("ابعت")'); await q.waitForSelector('text=اتحفظت على الموبايل', { timeout: 10000 });
  const before = php(`echo 'R:'.DB::table('feedback')->where('message', 'TEST e2e offline — فكرة')->count()."\\n";`);
  check('offline → kept on the phone (not sent yet)', before === '0', before);
  await m.setOffline(false); await q.evaluate(() => window.dispatchEvent(new Event('online')));
  let after = '0'; for (let i = 0; i < 20 && after === '0'; i++) { await q.waitForTimeout(700); after = php(`echo 'R:'.DB::table('feedback')->where('message', 'TEST e2e offline — فكرة')->count()."\\n";`); }
  check('back online → sent once', after === '1', after);
  await q.waitForTimeout(800);
  check('no «مشكلة» sync chip', await q.evaluate(() => JSON.parse(localStorage.getItem('khota-sync-failed') || '[]').length) === 0);
  await q.goto(`${BASE}/app/1/plan`, { waitUntil: 'networkidle' });
  await q.click('button[aria-label="القائمة"], button:has-text("☰")').catch(() => {});
  check('menu link present', await q.locator('a[href*="/feedback"]').count() > 0);
  check('no page errors', errs.length === 0, errs.slice(0, 2).join(' | '));
} finally {
  php(`foreach (DB::table('feedback')->where('message', 'like', 'TEST e2e%')->get() as $f) { if ($f->image_path) Storage::disk('local')->delete($f->image_path); } DB::table('feedback')->where('message', 'like', 'TEST e2e%')->delete(); DB::table('notifications')->where('data', 'like', '%TEST e2e%')->delete(); echo "R:ok\\n";`);
  await b.close(); fs.rmSync(IMG, { force: true });
}
console.log(`${out.filter(Boolean).length}/${out.length} PASS`); process.exit(out.every(Boolean) ? 0 : 1);
