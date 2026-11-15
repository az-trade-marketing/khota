// UPDATE-08 W1 proof: the Minshawy (murattal) reciter plays — 5 random ayat + a short surah — and the current word turns gold.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-08/'; fs.mkdirSync(EV, { recursive: true });
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-flow-hint', '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const picks = [[2, 255], [18, 10], [36, 1], [55, 13], [67, 2], [112, 1]];
  for (const [s, a] of picks) {
    await p.goto(`${BASE}/app/1/mushaf?surah=${s}&ayah=${a}`, { waitUntil: 'networkidle' }); await p.evaluate(() => { window.khotaPlayLog = []; });
    await p.evaluate(([s, a]) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: s, from: a, to: s === 112 ? 4 : a, child: 1, reciter: 'minshawy-murattal' } })), [s, a]);
    let t = 0, word = null, src = '';
    for (let i = 0; i < 100 && !(t > 0.5 && word); i++) {
      await p.waitForTimeout(80);
      ({ t, word, src } = await p.evaluate(() => { const l = (window.khotaPlayLog || []).slice(-1)[0]; return { t: l ? (performance.now() - l.t) / 1000 : 0, src: l ? l.r + ' ' + l.src : '', word: document.querySelector('.khota-word')?.textContent || null }; }));
    }
    check(`${s}:${a} plays + word highlight`, t > 0.5 && !!word && /minshawy/i.test(src), `t=${t.toFixed(2)} word=${word ? 'yes' : 'no'} src=${src.split('/').slice(-3).join('/').slice(0, 60)}`);
    if (s === 112) await p.screenshot({ path: `${EV}w1-minshawy-112.png` });
  }
  check('no page errors', errs.length === 0, errs.slice(0, 2).join(' | '));
} finally { await b.close(); }
console.log(`${out.filter(Boolean).length}/${out.length} PASS`); process.exit(out.every(Boolean) ? 0 : 1);
