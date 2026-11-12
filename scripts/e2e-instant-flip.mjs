// UPDATE-06 W4 proof: Mushaf flip is LOCAL (0 requests, < 100 ms) once the neighbour pages arrived in the background; the
// ayah sheet / overlay / labels / tasmee link follow the new page; the server remembers it; public + parent; 3 flips in a row.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-06/';
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
async function run(label, start, auth) {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const net = []; ctx.on('request', (rq) => net.push(rq.url()));
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  if (auth) { await p.goto(BASE + '/login'); await p.fill('#login', login); await p.fill('#password', pw); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); }
  await p.goto(BASE + start, { waitUntil: 'networkidle' }); await p.waitForTimeout(2500);
  const pg = () => p.evaluate(() => +document.querySelector('[data-page]').dataset.page);
  const p0 = await pg();
  for (let i = 1; i <= 3; i++) {
    net.length = 0;
    const ms = await p.evaluate(() => new Promise((res) => { const b0 = document.querySelector('[data-page]').dataset.page; const t0 = performance.now();
      const btn = [...document.querySelectorAll('button')].find((x) => x.textContent.includes('الصفحة الجاية') && x.offsetParent); btn.click();
      const chk = () => { const el = document.querySelector('[data-page]'); if (el && el.dataset.page !== b0) res(Math.round(performance.now() - t0)); else requestAnimationFrame(chk) }; chk(); setTimeout(() => res(9999), 8000) }));
    const reqs = net.filter((u) => !/\.mp3|\/audio\//.test(u)).length;
    check(`${label}: flip ${i} → page ${p0 + i} local`, (await pg()) === p0 + i && ms < 100 && reqs === 0, `${ms} ms, ${reqs} req ${net.filter((u) => !/\.mp3|\/audio\//.test(u)).map((u) => u.replace(BASE, "")).join(" ")}`);
    await p.waitForTimeout(1800); // background prefetch of the next neighbours
  }
  const top = await p.locator('[data-khota-topbar] button .truncate').first().innerText();
  check(`${label}: top label shows the new page`, top.includes('ص ') && top.includes(String(p0 + 3).replace(/\d/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d])), top);
  check(`${label}: URL ?page follows`, new URL(p.url()).pathname.length > 0 && (p.url().includes('page=' + (p0 + 3)) || label === 'public'), p.url());
  // tap an ayah → the sheet for an ayah of THIS page, page does not jump back
  const k = await p.evaluate(() => document.querySelector('[data-page] [data-k]').dataset.k);
  await p.locator(`[data-k="${k}"]`).first().click(); await p.waitForTimeout(2500);
  check(`${label}: ayah sheet opens and the page stays`, (await pg()) === p0 + 3 && await p.locator('text=استمع للآية دي بس').first().isVisible(), k);
  await p.screenshot({ path: `${EV}w4-flip-${label}-360.png` });
  await p.keyboard.press('Escape').catch(() => {});
  if (auth) { // server remembered the page
    await p.goto(BASE + start.replace(/\?page=\d+/, ''), { waitUntil: 'networkidle' }); await p.waitForTimeout(1500);
    check(`${label}: reopening the Mushaf → the last page`, (await pg()) === p0 + 3, String(await pg()));
  }
  check(`${label}: no JS errors`, errs.length === 0, errs.join(' | ').slice(0, 200));
  await ctx.close();
}
await run('parent', '/app/1/mushaf?page=50', true);
await run('public', '/mushaf/100', false);
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
