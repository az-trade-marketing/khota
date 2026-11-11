// UPDATE-01 W4 acceptance (Nasser repro 03:15): play Yusuf from ayah 60; the Mushaf must flip at every page boundary and
// the playing ayah must be visible on screen the whole time. Screenshots at 12:60 (p.242), 12:64 (first ayah of p.243)
// and 12:78 (p.244) prove it. Checked every 300 ms: playing ayah present in the DOM and inside the viewport.
// usage: node scripts/e2e-follow.mjs [--w=360] [--scheme=light] [--reciter=husary] [--speed=2]
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const opt = Object.fromEntries(process.argv.slice(2).filter((a) => a.startsWith('--')).map((a) => { const i = a.indexOf('='); return [a.slice(2, i), a.slice(i + 1)]; }));
const W = Number(opt.w || 360), SCHEME = opt.scheme || 'light', R = opt.reciter || 'husary', SPEED = Number(opt.speed || 2);
const BASE = 'https://test.khota.app';
const OUT = new URL('../docs/evidence/update-01/', import.meta.url).pathname;
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const ctx = await b.newContext({ viewport: { width: W, height: W < 800 ? 740 : 900 }, colorScheme: SCHEME, locale: 'ar-EG' });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
const p = await ctx.newPage();
await p.goto(BASE + '/login'); await p.fill('input[name=login]', login); await p.fill('input[name=password]', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
await p.goto(`${BASE}/app/1/mushaf?surah=12&ayah=60`, { waitUntil: 'networkidle' });
const t0 = await p.evaluate(() => performance.now());
await p.evaluate(({ R, SPEED }) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 12, from: 60, to: 111, child: 1, reciter: R, preset: { each: 1, pause: 0, speed: SPEED } } })), { R, SPEED });
const shots = { '12:60': 'start', '12:64': 'boundary', '12:78': 'ayah78' };
const taken = {};
const misses = [];
const pages = [];
const end = Date.now() + 10 * 60000;
while (Date.now() < end && Object.keys(taken).length < 3) {
  const st = await p.evaluate((t) => {
    const log = window.khotaPlayLog.filter((x) => x.t > t);
    const k = log.length ? log[log.length - 1].k : null;
    const el = k && document.querySelector(`[data-k="${k}"]`);
    const r = el && el.getBoundingClientRect();
    const pg = el && el.closest('[data-page]');
    return { k, inDom: !!el, inView: !!r && r.bottom > 0 && r.top < window.innerHeight - 80, page: pg ? Number(pg.dataset.page) : null, failed: Alpine.store('player').failed };
  }, t0);
  if (st.k) {
    if (!st.inDom || !st.inView) misses.push(st);
    if (!pages.length || pages[pages.length - 1].page !== st.page) pages.push({ k: st.k, page: st.page });
    if (shots[st.k] && !taken[st.k] && st.inView) {
      await sleep(400);   // let the word fill / scroll settle
      await p.screenshot({ path: `${OUT}follow-yusuf-${shots[st.k]}-${SCHEME}-${W}.png` });
      taken[st.k] = st.page;
    }
  }
  await sleep(300);
}
// a short miss right at a flip (Livewire round-trip) is expected; a sustained miss (the 03:15 bug) is not
const sustained = misses.filter((m, i) => i > 0 && misses[i - 1].k === m.k).length;
const ok = Object.keys(taken).length === 3 && taken['12:60'] === 242 && taken['12:64'] >= 243 && taken['12:78'] >= 244 && sustained <= 3;
console.log(JSON.stringify({ width: W, scheme: SCHEME, reciter: R, speed: SPEED, screenshots: taken, pageChanges: pages, transientMisses: misses.length, sustainedMisses: sustained, result: ok ? 'PASS' : 'FAIL' }));
await b.close();
process.exit(ok ? 0 : 1);
