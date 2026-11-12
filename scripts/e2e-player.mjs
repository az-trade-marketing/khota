// UPDATE-01 W2 acceptance: the player can never mix reciters/settings.
// Real Chromium, Slow-3G-ish throttling + randomly delayed audio responses. Assertion via window.khotaPlayLog:
// after a change at time T, 0 items from the old reciter/settings start after T.
// usage: node scripts/e2e-player.mjs <reciterA> <reciterB>
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = 'https://test.khota.app';
const [A = 'ajmi', B = 'husary'] = process.argv.slice(2);
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const results = [];
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function newPage(ctx) {
  const p = await ctx.newPage();
  const cdp = await ctx.newCDPSession(p);
  await cdp.send('Network.enable');
  await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 400, downloadThroughput: 750 * 1000 / 8, uploadThroughput: 250 * 1000 / 8 });
  await p.route('**/audio/**', async (route) => { await sleep(Math.random() * 1500); await route.continue(); });   // random delays
  p.on('pageerror', (e) => console.log('PAGEERROR', String(e)));
  return p;
}
async function loginCtx() {
  const ctx = await b.newContext({ viewport: { width: 390, height: 844 } });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage();
  await p.goto(BASE + '/login'); await p.fill('input[name=login]', login); await p.fill('input[name=password]', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.close();
  return ctx;
}
const store = (p, expr) => p.evaluate(`Alpine.store('player').${expr}`);
const now = (p) => p.evaluate(() => performance.now());
const logAfter = (p, t) => p.evaluate((t) => window.khotaPlayLog.filter((x) => x.t > t), t);
async function waitPlays(p, n, t0, timeout = 60000) {
  const end = Date.now() + timeout;
  while (Date.now() < end) { if ((await logAfter(p, t0)).length >= n) return true; await sleep(400); }
  return false;
}
function check(name, entries, okFn) {
  const bad = entries.filter((x) => !okFn(x));
  results.push({ name, plays: entries.length, bad: bad.length, sample: entries.slice(0, 6).map((x) => `${x.r}:${x.k}`) });
}

const ctx = await loginCtx();
// ---- 1. Nasser's exact scenario on the surah map: A + pause + ×3, then B with no pause / no repeat
{
  const p = await newPage(ctx);
  await p.goto(BASE + '/app/1?filter=j30&s=112', { waitUntil: 'networkidle' });
  await p.evaluate((A) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 112, from: 1, to: 4, child: 1, reciter: A, preset: { each: 3, pause: 1 } } })), A);
  await waitPlays(p, 2, 0);
  const T = await now(p);
  await store(p, `reciter('${B}')`); await store(p, "set('pause', 0)"); await store(p, "set('each', 1)");
  await waitPlays(p, 3, T);
  const after = await logAfter(p, T);
  check('1 nasser scenario (map, A pause×3 → B plain)', after, (x) => x.r === B && (x.src.includes(`/audio/${B}/`) || x.src === `track:${B}`)); // UPDATE-03 W1: continuous track carries the server-built reciter
  // settings applied: no immediate repeat of the same ayah after the switch
  results.push({ name: '1b each=1 applied', plays: after.length, bad: after.filter((x, i) => i && x.k === after[i - 1].k).length });
  await store(p, 'close()'); await p.close();
}
// ---- 2. switch reciter DURING a repeat pause
{
  const p = await newPage(ctx);
  await p.goto(BASE + '/app/1/mushaf?surah=112', { waitUntil: 'networkidle' });
  await p.evaluate((A) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 112, child: 1, reciter: A, preset: { each: 2, pause: 2 } } })), A);
  const end = Date.now() + 60000; while (Date.now() < end && !(await store(p, 'wait'))) await sleep(150);
  const T = await now(p);
  await store(p, `reciter('${B}')`);
  await waitPlays(p, 2, T);
  check('2 switch during repeat pause', await logAfter(p, T), (x) => x.r === B);
  await store(p, 'close()'); await p.close();
}
// ---- 3. switch DURING a fetch (audio responses delayed 4 s)
{
  const p = await newPage(ctx);
  await p.unroute('**/audio/**'); await p.route('**/audio/**', async (route) => { await sleep(4000); await route.continue(); });
  await p.goto(BASE + '/app/1/mushaf?surah=113', { waitUntil: 'networkidle' });
  await p.evaluate((A) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 113, child: 1, reciter: A } })), A);
  await sleep(1500);
  const T = await now(p);
  await store(p, `reciter('${B}')`);
  await waitPlays(p, 2, T, 90000);
  check('3 switch during a slow fetch', await logAfter(p, T), (x) => x.r === B);
  await store(p, 'close()'); await p.close();
}
// ---- 4. 10 rapid switches — last one wins
{
  const p = await newPage(ctx);
  await p.goto(BASE + '/app/1/mushaf?surah=114', { waitUntil: 'networkidle' });
  await p.evaluate((A) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 114, child: 1, reciter: A } })), A);
  await waitPlays(p, 1, 0);
  for (let i = 0; i < 10; i++) { await store(p, `reciter('${i % 2 ? A : B}')`); await sleep(60); }
  const T = await now(p);                 // last call was A (i = 9)
  await waitPlays(p, 3, T);
  check('4 ten rapid switches (last = A)', await logAfter(p, T), (x) => x.r === A);
  await store(p, 'close()'); await p.close();
}
// ---- 5. navigate surah map → Mushaf → back while playing (wire:navigate keeps ONE player)
{
  const p = await newPage(ctx);
  await p.goto(BASE + '/app/1?filter=j30', { waitUntil: 'networkidle' });
  await p.evaluate((B) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 114, child: 1, reciter: B, preset: { range: 3 } } })), B);
  await waitPlays(p, 1, 0);
  const T = await now(p);
  await p.click('nav a:visible[aria-label="المصحف"]'); await sleep(2500);
  await p.click('nav a:visible[aria-label="السور"]'); await sleep(2500);
  await waitPlays(p, 4, T, 90000);
  const after = await logAfter(p, T);
  check('5 navigation map→mushaf→map while playing', after, (x) => x.r === B);
  // single session: ayat advance in order inside each cycle (no interleaving of two queues)
  const order = after.map((x) => +x.k.split(':')[1]);
  results.push({ name: '5b one queue (ayat strictly follow 1..6 cycles)', plays: order.length, bad: order.filter((a, i) => i && !(a === order[i - 1] + 1 || (a === 1 && order[i - 1] === 6))).length, sample: order.join(',') });
  await store(p, 'close()'); await p.close();
}
// ---- 6. two tabs: starting in tab 2 stops tab 1
{
  const p1 = await newPage(ctx), p2 = await newPage(ctx);
  await p1.goto(BASE + '/app/1/mushaf?surah=112', { waitUntil: 'networkidle' });
  await p2.goto(BASE + '/app/1/mushaf?surah=113', { waitUntil: 'networkidle' });
  await p1.evaluate((A) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 112, child: 1, reciter: A, preset: { range: 5 } } })), A);
  await waitPlays(p1, 1, 0);
  await p2.evaluate((B) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 113, child: 1, reciter: B } })), B);
  await sleep(1000);
  const T = await now(p1);
  await waitPlays(p2, 1, 0);
  await sleep(6000);
  const tab1 = await logAfter(p1, T);
  results.push({ name: '6 two tabs: tab 1 stopped', plays: tab1.length, bad: tab1.length, paused: await p1.evaluate(() => window.khotaAudio.paused) });
  await p1.close(); await p2.close();
}
await b.close();
console.log(JSON.stringify(results, null, 1));
process.exit(results.every((r) => r.bad === 0 && (r.plays > 0 || r.name.startsWith('6'))) ? 0 : 1);
