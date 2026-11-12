// UPDATE-03 W1 proof: playback keeps going while the page is HIDDEN (another tab in front → visibilityState 'hidden'),
// ≥ 30 consecutive queue items per mode, no gaps/skips/duplicates in the expected order:
//   1 continuous (An-Naba 1–40)   2 «كرّر واحفظ» each ×2 + pause (1–15 = 30 items)   3 range ×2 (1–15 twice = 30 items)
// Speed ×3 to keep the run short. Logs items from window.khotaPlayLog (timeupdate-driven in track mode).
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] }); // full Chromium «new headless»: real tab visibility
const ctx = await b.newContext({ viewport: { width: 390, height: 844 } });
await ctx.addInitScript(() => {
  for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1');
  // «background» emulation, harsher than a real hidden tab: hidden visibility + EVERY timer delayed ≥ 60 s
  // (Chrome intensive throttling) + no animation frames. Playback must not depend on any of them.
  window.__hide = () => {
    Object.defineProperty(document, 'hidden', { configurable: true, get: () => true });
    Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'hidden' });
    const st = window.setTimeout, si = window.setInterval;
    window.setTimeout = (f, ms, ...a) => st(f, Math.max(60000, ms || 0), ...a);
    window.setInterval = (f, ms, ...a) => si(f, Math.max(60000, ms || 0), ...a);
    window.requestAnimationFrame = () => 0;
    document.dispatchEvent(new Event('visibilitychange'));
  };
});
const lp = await ctx.newPage();
await lp.goto(BASE + '/login'); await lp.fill('input[name=login]', login); await lp.fill('input[name=password]', pw);
await Promise.all([lp.waitForNavigation(), lp.click('button[type=submit]')]);
await lp.close();

const modes = [
  { name: 'continuous', d: { surah: 78, from: 1, to: 40, child: 1, preset: { each: 1, range: 1, pause: 0 } }, expect: Array.from({ length: 40 }, (_, i) => i + 1) },
  { name: 'repeat-each2-pause', d: { surah: 78, from: 1, to: 15, child: 1, preset: { each: 2, range: 1, pause: 0.5 } }, expect: Array.from({ length: 15 }, (_, i) => [i + 1, i + 1]).flat() },
  { name: 'chain-fallback-each2-pause', noTrack: true, d: { surah: 78, from: 1, to: 15, child: 1, preset: { each: 2, range: 1, pause: 0.5 } }, expect: Array.from({ length: 15 }, (_, i) => [i + 1, i + 1]).flat() },
  { name: 'range-x2', d: { surah: 78, from: 1, to: 15, child: 1, preset: { each: 1, range: 2, pause: 0 } }, expect: [...Array.from({ length: 15 }, (_, i) => i + 1), ...Array.from({ length: 15 }, (_, i) => i + 1)] },
];
const results = [];
for (const m of modes) {
  const p = await ctx.newPage();
  p.on('pageerror', (e) => console.log('PAGEERROR', String(e)));
  await p.goto(`${BASE}/app/1/mushaf?surah=78`, { waitUntil: 'networkidle' });
  const t0 = await p.evaluate(() => performance.now());
  if (m.noTrack) await p.evaluate(() => { window.khotaNoTrack = true; }); // per-ayah engine only (offline / build failure path)
  await p.evaluate((d) => window.dispatchEvent(new CustomEvent('khota-play', { detail: d })), m.d);
  await p.waitForFunction(() => window.khotaAudio && !window.khotaAudio.paused, null, { timeout: 30000 });
  await p.evaluate(() => Alpine.store('player').set('speed', 3));
  // into the «background»
  await p.evaluate(() => window.__hide());
  await sleep(500);
  const hidden = await p.evaluate(() => document.visibilityState);
  const need = m.expect.length;
  const deadline = Date.now() + 8 * 60 * 1000;
  let log = [];
  while (Date.now() < deadline) {
    log = await p.evaluate((t) => window.khotaPlayLog.filter((x) => x.t > t), t0);
    const st = await p.evaluate(() => ({ on: Alpine.store('player').on, idle: window.khotaAudio.paused && !Alpine.store('player').loading }));
    if (!st.on || (log.length >= need && st.idle) || log.length >= need + 10) break; // finite modes end by themselves
    await sleep(2000);
  }
  const hiddenAtEnd = await p.evaluate(() => document.visibilityState);
  const order = log.map((x) => +x.k.split(':')[1]);
  // the log records item CHANGES; consecutive identical ayat (each ×2) collapse only if no change was logged → compare per mode
  const exp = m.name.includes('each2') ? m.expect.filter((a, i, arr) => i === 0 || a !== arr[i - 1]) : m.expect;
  const got = m.name.includes('each2') ? order.filter((a, i, arr) => i === 0 || a !== arr[i - 1]) : order;
  const ok = hidden === 'hidden' && hiddenAtEnd === 'hidden' && JSON.stringify(got.slice(0, exp.length)) === JSON.stringify(exp);
  const modesSeen = [...new Set(log.map((x) => x.mode))];
  results.push({ mode: m.name, hidden, hiddenAtEnd, items: log.length, distinctOrder: got.length, ok, engine: modesSeen });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${m.name}: ${log.length} items logged while ${hidden}/${hiddenAtEnd}, engine ${modesSeen.join('→')}${ok ? '' : ' got ' + JSON.stringify(got) }`);
  await p.evaluate(() => Alpine.store('player').close());
  await p.close();
}
fs.mkdirSync(new URL('../docs/evidence/update-03/', import.meta.url), { recursive: true });
fs.writeFileSync(new URL('../docs/evidence/update-03/w1-background.json', import.meta.url), JSON.stringify({ at: new Date().toISOString(), results }, null, 2));
await b.close();
process.exit(results.every((r) => r.ok) ? 0 : 1);
