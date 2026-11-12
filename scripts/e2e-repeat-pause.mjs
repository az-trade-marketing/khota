// UPDATE-04 W3 proof: «كرّر واحفظ» pause in SECONDS — choose 5 s → silent pause through the same <audio>, countdown ring on the
// ayah counting down, the ayah repeats after ≈5 s; the choice is remembered after a reload (per user + child); «رقم تاني» 12 s;
// «قد طول الآية ×٢». Restores the account's previous choice at the end.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-04/';
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const tinker = (php) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: php }).toString().trim().split('\n').pop();
const was = tinker('echo json_encode(App\\Models\\User::find(7)->pref("repeat_pause"));');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
try {
  for (const theme of ['light', 'dark']) {
    const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, colorScheme: theme, isMobile: true, hasTouch: true });
    await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
    await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-mz', '0'); });
    const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
    await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    await p.goto(`${BASE}/app/1/mushaf?surah=19&ayah=16`, { waitUntil: 'networkidle' });
    // «كرّر واحفظ» on one short ayah (19:23? use 19:16), sheet open
    await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 19, from: 16, to: 16, child: 1, sheet: true, preset: { each: 3, pause: 1 } } })));
    await p.waitForTimeout(1500);
    if (theme === 'light') {
      await p.click('div[aria-label="كرّر واحفظ"] button:has-text("٥ ث")');
      await p.waitForTimeout(600);
    }
    await p.click('div[aria-label="كرّر واحفظ"] button[aria-label="إغلاق"]');
    check(`${theme}: 5 s chosen`, await p.evaluate(() => Alpine.store('player').pauseKey()) === 5);
    // wait for the ring, sample the countdown
    const seen = new Set(); let t0 = 0, t1 = 0, shot = false;
    for (let i = 0; i < 300; i++) {
      await p.waitForTimeout(100);
      const r = await p.evaluate(() => { const e = document.querySelector('[data-k="19:16"] .khota-ring'); return e ? e.dataset.s : null; });
      if (r && !t0) t0 = Date.now();
      if (r) { seen.add(r); if (!shot && r === '3') { shot = true; const bb = await p.locator('[data-k="19:16"]').boundingBox(); await p.screenshot({ path: `${EV}w3-ring-412-${theme}.png`, clip: { x: 0, y: Math.max(0, bb.y - 30), width: 412, height: Math.min(320, bb.height + 60) } }); } }
      if (!r && t0) { t1 = Date.now(); break; }
    }
    const dur = (t1 - t0) / 1000;
    await p.waitForTimeout(800); // the src switches back from the silence to the ayah
    check(`${theme}: countdown ring 5→1 on the ayah`, ['5', '4', '3', '2', '1'].every((x) => seen.has(x)), [...seen].join(','));
    check(`${theme}: the pause lasted ≈5 s, then the ayah repeats`, dur > 4 && dur < 6.5 && await p.evaluate(() => Alpine.store('player').playing), dur.toFixed(1) + ' s');
    check(`${theme}: no JS errors`, errs.length === 0, errs[0] || '');
    await ctx.close();
  }
  // remembered after reload (the dark pass above started with the remembered 5 s — checked there); now «رقم تاني» 12 and ×2
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 } });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage();
  await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/1/mushaf?surah=19&ayah=16`, { waitUntil: 'networkidle' });
  await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 19, from: 16, to: 16, child: 1, sheet: true, preset: { each: 3, pause: 1 } } })));
  await p.waitForTimeout(1200);
  await p.click('div[aria-label="كرّر واحفظ"] button:has-text("رقم تاني")');
  await p.fill('div[aria-label="كرّر واحفظ"] input[inputmode=numeric]', '١٢');
  await p.click('div[aria-label="كرّر واحفظ"] button:has-text("تمام")');
  await p.waitForTimeout(500);
  const dbg = [await p.evaluate(() => [...document.querySelectorAll('div[aria-label="كرّر واحفظ"] button')].filter(b => b.textContent.includes('١٢ ث')).map(b => b.outerHTML.slice(0, 160))), await p.locator('div[aria-label="كرّر واحفظ"] button:has-text("١٢ ث")').count()];
  check('«رقم تاني» ١٢ → 12 s, chip shows «١٢ ث»', await p.evaluate(() => Alpine.store('player').pauseKey()) === 12 && await p.locator('div[aria-label="كرّر واحفظ"] button:has-text("١٢ ث")').count() === 1, JSON.stringify(dbg));
  await p.screenshot({ path: `${EV}w3-sheet-412-light.png` });
  await p.click('div[aria-label="كرّر واحفظ"] button:has-text("قد طول الآية ×٢")');
  await p.waitForTimeout(500);
  const q = await p.evaluate(() => { const s = Alpine.store('player'); const d = s.m.items[0].d; return { k: s.pauseKey(), pause: s.q[0].pause, d }; });
  check('«قد طول الآية ×٢» → pause = 2 × the ayah duration', q.k === 'x2' && q.pause === 2 * q.d, JSON.stringify(q));
  await p.waitForTimeout(800);
  const saved = tinker('echo json_encode(App\\Models\\User::find(7)->pref("repeat_pause"));');
  check('remembered on the server per user + child', saved.includes('"1":"x2"') && saved.includes('"_":"x2"'), saved);
  await ctx.close();
} finally {
  tinker(`$u = App\\Models\\User::find(7); $u->setPref('repeat_pause', json_decode('${was}', true)); echo 'ok';`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
