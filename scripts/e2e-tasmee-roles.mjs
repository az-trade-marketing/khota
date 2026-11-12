// UPDATE-04-ADD2 proof at 412 px: the demo parent أحمد (plain guardian of child 9 — Nasser's case) taps «سمّع» → 200
// guardian screen (no raw 403); every nav target 200 for parent / teacher / admin; a missing page → branded 404.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-04/', import.meta.url).pathname;
const acc = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n');
const cred = (f) => { const l = acc.find(f); const [, a, b] = l.match(/login: (\S+) \| password: (\S+)/); return [a, b]; };
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
for (const [label, f, child] of [['parent أحمد', (l) => l.includes('role: parent') && l.includes('أحمد'), 9], ['teacher', (l) => l.includes('role: teacher') && l.includes('محمود'), 1], ['admin', (l) => l.includes('role: admin') && !l.includes('عادل'), 1]]) {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const [lg, pw] = cred(f);
  await p.goto(`${BASE}/login`); await p.fill('#login', lg); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const codes = {};
  for (const path of ['plan', '', 'tasmee', 'mushaf', 'evaluation']) { const r = await p.goto(`${BASE}/app/${child}${path ? '/' + path : ''}`); codes[path || 'map'] = r.status(); }
  check(`${label}: every nav target 200`, Object.values(codes).every((c) => c === 200), JSON.stringify(codes));
  if (label.startsWith('parent')) {
    await p.goto(`${BASE}/app/${child}/plan`, { waitUntil: 'networkidle' });
    await Promise.all([p.waitForNavigation(), p.click('nav[data-khota-nav] a[aria-label="سمّع"]')]);
    check('parent taps the raised «سمّع» → guardian tasmee screen', (await p.locator('body').innerText()).includes('سمّع بصوتك'), p.url());
    await p.screenshot({ path: `${EV}add2-guardian-tasmee-412-light.png`, fullPage: true });
    const r = await p.goto(`${BASE}/no-such-page`);
    check('missing page → branded Arabic 404', r.status() === 404 && (await p.locator('body').innerText()).includes('الصفحة دي مش موجودة'));
    await p.screenshot({ path: `${EV}add2-404-412-light.png` });
  }
  await ctx.close();
}
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
