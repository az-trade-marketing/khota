// UPDATE-01 W3 acceptance: a full surah plays to the end on Slow-3G with injected failures and the user never sees an error.
// Injected (first request of the ayah only): ayah 2 → 403, ayah 3 → 500, ayah 4 → hang (never answered → 25 s stall timeout).
// Pass = every ayah plays once, in order, and the visible error state («حاول تاني») never appears.
// usage: node scripts/e2e-audio-resilience.mjs [reciter=husary] [surah=97]
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = 'https://test.khota.app';
const [R = 'husary', SURAH = '97'] = process.argv.slice(2);
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const ctx = await b.newContext({ viewport: { width: 390, height: 844 } });
await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
const lp = await ctx.newPage();
await lp.goto(BASE + '/login'); await lp.fill('input[name=login]', login); await lp.fill('input[name=password]', pw);
await Promise.all([lp.waitForNavigation(), lp.click('button[type=submit]')]);
await lp.close();

const p = await ctx.newPage();
const cdp = await ctx.newCDPSession(p);
await cdp.send('Network.enable');
// DevTools "Slow 3G": 400 ms RTT, 400 kbps down, 400 kbps up
await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 400, downloadThroughput: 400 * 1000 / 8, uploadThroughput: 400 * 1000 / 8 });
const plan = { 2: 403, 3: 500, 4: 'hang' };
const seen = {};
const injected = [];
const pad = (n) => String(n).padStart(3, '0');
await p.route(`**/audio/${R}/**`, async (route) => {
  const m = route.request().url().match(/\/(\d{3})(\d{3})\.mp3/) || route.request().url().match(/\/(\d+)\/(\d+)\.mp3/);
  const a = m ? Number(m[2]) : 0;
  if (plan[a] && !seen[a]) {
    seen[a] = true;
    injected.push(`${SURAH}:${a} → ${plan[a]}`);
    if (plan[a] === 'hang') { await sleep(40000); return route.abort('timedout').catch(() => {}); }
    return route.fulfill({ status: plan[a], body: 'injected' });
  }
  return route.continue();
});
const errorsSeen = [];
await p.goto(`${BASE}/app/1/mushaf?surah=${SURAH}`, { waitUntil: 'networkidle' });
const n = await p.evaluate((s) => Number(document.querySelectorAll(`[data-k^="${s}:"]`).length) || 0, SURAH);
const total = { 97: 5, 103: 3, 108: 3, 112: 4, 113: 5, 114: 6 }[SURAH] || n;
const t0 = await p.evaluate(() => performance.now());
await p.evaluate(({ R, s }) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: Number(s), child: 1, reciter: R, preset: { each: 1, pause: 0, range: 1 } } })), { R, s: SURAH });
const end = Date.now() + 6 * 60000;
let plays = [];
while (Date.now() < end) {
  const st = await p.evaluate(() => ({ failed: Alpine.store('player').failed, err: Alpine.store('player').err, playing: Alpine.store('player').playing }));
  const visible = await p.locator('text=حاول تاني').first().isVisible().catch(() => false);
  if (st.failed || visible) errorsSeen.push(st.err || 'visible «حاول تاني»');
  plays = await p.evaluate((t) => window.khotaPlayLog.filter((x) => x.t > t).map((x) => x.k), t0);
  if (new Set(plays).size >= total && !st.playing) break;
  await sleep(500);
}
const keys = [...new Set(plays)];
const inOrder = keys.every((k, i) => k === `${SURAH}:${i + 1}`);
const ok = keys.length === total && inOrder && errorsSeen.length === 0;
console.log(JSON.stringify({ reciter: R, surah: Number(SURAH), network: 'Slow 3G (400 ms RTT, 400 kbps)', injected, played: keys, expected: total, inOrder, visibleErrors: [...new Set(errorsSeen)], result: ok ? 'PASS' : 'FAIL' }, null, 1));
await b.close();
process.exit(ok ? 0 : 1);
