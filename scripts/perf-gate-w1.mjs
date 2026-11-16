// UPDATE-06 W1 hard budgets — FAILS (exit 1) on any breach. Reference device: Chromium 360×800, CPU 4×, Slow 4G.
//  1 first visit (cold, no cache, no SW) of every daily screen: total transferred ≤ 250 KB EXCLUDING the Quran pack
//    (Quran fonts /fonts/digitalkhatt|amiri|kfgqpc + /quran-pack/*); JS ≤ 90 KB; CSS ≤ 30 KB (compressed, as transferred)
//  2 no render-blocking web font (every @font-face uses font-display swap/optional; checked in the served CSS)
//  3 repeat visit: 0 bytes of app SHELL (js/css/fonts/icons) from the network — HTML/JSON counted as data (≤ 25 KB)
//  4 Mushaf page: DOM ≤ 1 500 nodes; flip ≤ 100 ms with NO network request
//  5 marking a plan step: the UI updates < 100 ms without waiting for the server
//  6 no background polling: 20 s idle on home/plan → 0 requests
// Usage: node scripts/perf-gate-w1.mjs [base]   → docs/evidence/update-06/gate-<timestamp>.json
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.argv[2] || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const OUT = ROOT + 'docs/evidence/update-06/';
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const SCREENS = [['home/plan', '/app/1/plan'], ['surah map', '/app/1'], ['mushaf', '/app/1/mushaf?page=50'], ['tasmee', '/app/1/tasmee'], ['tasmeeat', '/app/1/tasmeeat']];
const PACK = /\/fonts\/(digitalkhatt|amiri|kfgqpc)|\/quran-pack\//;
const kind = (m, u) => /javascript/.test(m) || /\.js(\?|$)/.test(u) ? 'js' : /css/.test(m) ? 'css' : /font|woff|ttf/.test(m) || /\.(woff2?|ttf)(\?|$)/.test(u) ? 'font'
  : /image|icon/.test(m) || /\.(png|svg|ico|webp)(\?|$)/.test(u) ? 'img' : /html/.test(m) ? 'html' : /json/.test(m) ? 'json' : /audio|mpeg/.test(m) ? 'audio' : 'other';
const fails = []; const rows = [];
const budget = (name, val, max, unit = 'KB') => { const ok = val <= max; rows.push({ name, val, max, unit, ok }); console.log(`${ok ? 'OK  ' : 'FAIL'} ${name}: ${val} ${unit} (≤ ${max})`); if (!ok) fails.push(name); };
const b = await chromium.launch({ channel: 'chromium' });
async function device(sw) {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true, serviceWorkers: sw ? 'allow' : 'block',
    userAgent: 'Mozilla/5.0 (Linux; Android 10; Moto G4) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36' });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const cdp = await ctx.newCDPSession(p); await cdp.send('Network.enable');
  const d = { ctx, p, cdp, log: [], net: [] }; const reqs = new Map();
  // every request that really hit the NETWORK — incl. the ones the service worker makes itself (invisible to page CDP)
  ctx.on('requestfinished', async (rq) => { try { const rs = await rq.response(); if (!rs || rs.fromServiceWorker()) return; const sz = await rq.sizes(); d.net.push({ url: rq.url(), mime: rs.headers()['content-type'] || '', bytes: sz.responseBodySize + sz.responseHeadersSize }); } catch (e) { /* gone */ } });
  cdp.on('Network.requestWillBeSent', (e) => reqs.set(e.requestId, { url: e.request.url, t: Date.now() }));
  cdp.on('Network.responseReceived', (e) => { const r = reqs.get(e.requestId) || {}; r.url = e.response.url; r.mime = e.response.mimeType; r.sw = e.response.fromServiceWorker; reqs.set(e.requestId, r); });
  cdp.on('Network.loadingFinished', (e) => { const r = reqs.get(e.requestId); if (r) { r.bytes = r.sw ? 0 : e.encodedDataLength; d.log.push(r); } });
  cdp.on('Network.loadingFailed', (e) => { const r = reqs.get(e.requestId); if (r) { r.bytes = 0; r.failed = true; d.log.push(r); } });
  await p.goto(BASE + '/login'); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
  await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 1.6e6 / 8, uploadThroughput: 750e3 / 8 });
  await cdp.send('Network.clearBrowserCache');
  return d;
}
const KB = (n) => Math.round(n / 102.4) / 10;
const tally = (log, f = () => true) => log.filter(f).reduce((a, r) => { const k = kind(r.mime || '', r.url || ''); a[k] = (a[k] || 0) + (r.bytes || 0); a.total += r.bytes || 0; return a; }, { total: 0 });

// 1 + 2 first visits
for (const [name, path] of SCREENS) {
  const d = await device(false); d.log = [];
  await d.p.goto(BASE + path, { waitUntil: 'load', timeout: 180000 }); await d.p.waitForTimeout(1200);
  const t = tally(d.log, (r) => !PACK.test(r.url || ''));
  budget(`first visit «${name}» total (excl. Quran pack)`, KB(t.total), 250); budget(`first visit «${name}» JS`, KB(t.js || 0), 90); budget(`first visit «${name}» CSS`, KB(t.css || 0), 30);
  await d.ctx.close();
}
{
  const d = await device(false); await d.p.goto(BASE + '/app/1/plan', { waitUntil: 'load' });
  const blocking = await d.p.evaluate(async () => { const out = []; for (const sh of document.styleSheets) { let rules; try { rules = sh.cssRules; } catch (e) { continue; } for (const r of rules) if (r instanceof CSSFontFaceRule) { const fd = r.style.getPropertyValue('font-display') || 'auto'; if (!['swap', 'optional', 'fallback'].includes(fd)) out.push(r.style.getPropertyValue('font-family') + ':' + fd); } } return out; });
  budget('render-blocking @font-face rules', blocking.length, 0, 'rules'); if (blocking.length) console.log('   ', blocking.join(', '));
  await d.ctx.close();
}
// 3 repeat visit with the service worker + 6 idle polling + 5 mark step
{
  const d = await device(true);
  for (const [, path] of SCREENS) { await d.p.goto(BASE + path, { waitUntil: 'load', timeout: 180000 }); await d.p.waitForTimeout(800); } // installs SW + caches
  await d.p.waitForTimeout(2000);
  for (const [name, path] of SCREENS) {
    d.net = []; await d.p.goto(BASE + path, { waitUntil: 'load', timeout: 180000 }); await d.p.waitForTimeout(1500);
    const shell = tally(d.net, (r) => ['js', 'css', 'font', 'img'].includes(kind(r.mime || '', r.url || '')));
    const data = tally(d.net, (r) => !['js', 'css', 'font', 'img'].includes(kind(r.mime || '', r.url || '')));
    budget(`repeat visit «${name}» app shell from network`, KB(shell.total), 0); if (shell.total) console.log('   ', d.net.filter((r) => ['js', 'css', 'font', 'img'].includes(kind(r.mime || '', r.url || ''))).map((r) => r.url.replace(BASE, '') + ' ' + r.bytes).join(' | ')); budget(`repeat visit «${name}» data`, KB(data.total), 25);
  }
  await d.p.goto(BASE + '/app/1/plan', { waitUntil: 'load' }); await d.p.waitForTimeout(1500);
  d.log = []; d.net = []; await d.p.waitForTimeout(20000);
  budget('requests during 20 s idle on home (polling)', d.net.length, 0, 'req');
  // 5 mark a step: UI before the server answers
  const btn = d.p.locator('button:has-text("علّمت إنها خلصت ✓")').first();
  if (await btn.count()) {
    await d.cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 2000, downloadThroughput: 1.6e6 / 8, uploadThroughput: 750e3 / 8 });
    // measured IN the page (tap → the card shows «رجّع»), so the test tool's own click latency is not counted
    const ms = await d.p.evaluate(() => new Promise((res) => {
      const all = [...document.querySelectorAll('button')].filter((x) => x.textContent.includes('علّمت إنها خلصت ✓')); const b = all.find((x) => x.offsetParent) || all[0];
      if (!b) { res(-1); return; }
      const t0 = performance.now();
      const mo = new MutationObserver(() => { if ([...document.querySelectorAll('button')].some((x) => x.textContent.trim() === 'رجّع' && x.offsetParent)) { mo.disconnect(); res(Math.round(performance.now() - t0)); } });
      mo.observe(document.body, { subtree: true, childList: true, attributes: true, characterData: true });
      b.click(); setTimeout(() => res(9999), 5000);
    }));
    if (ms >= 0) budget('mark a plan step → UI updated (ms, server 2 s away)', ms, 100, 'ms'); else console.log('   (mark button not rendered — skipped)');
    await d.p.waitForTimeout(4000); const undo = d.p.locator('button:text-is("رجّع")').first(); if (await undo.count()) await undo.click().catch(() => {});
  } else console.log('   (no unmarked plan step on this account — skipped)');
  await d.ctx.close();
}
// 4 Mushaf DOM + flip
{
  const d = await device(true);
  await d.p.goto(BASE + '/app/1/mushaf?page=50', { waitUntil: 'load', timeout: 180000 }); await d.p.waitForTimeout(1500);
  budget('Mushaf page DOM nodes', await d.p.evaluate(() => document.getElementsByTagName('*').length), 1500, 'nodes');
  // 3 flips in a row (median; the first one after a load also pays the JS warm-up), each measured IN the page:
  // tap → the new page is in the DOM, fitted, and the next frame is painted (the test tool's click latency not counted)
  const times = []; let reqs = 0;
  for (let i = 0; i < 3; i++) {
    await d.p.waitForTimeout(2500); d.net = [];
    const before = await d.p.locator('[data-page]').first().getAttribute('data-page');
    times.push(await d.p.evaluate((b) => new Promise((res) => {
      const btn = [...document.querySelectorAll('button')].filter((x) => x.textContent.includes('الصفحة الجاية')).pop(); const t0 = performance.now(); btn.click();
      const chk = () => { const el = document.querySelector('[data-page]'); if (el && el.getAttribute('data-page') !== b) requestAnimationFrame(() => res(Math.round(performance.now() - t0))); else requestAnimationFrame(chk); }; chk();
      setTimeout(() => res(9999), 15000);
    }), before));
    await d.p.waitForTimeout(300); const rq = d.net.filter((r) => !/\.mp3/.test(r.url || '')); reqs += rq.length;
    if (rq.length) console.log('   flip', i + 1, 'requests:', rq.map((r) => (r.url || '').replace(BASE, '')).join(' '));
  }
  console.log('   flips (ms):', times.join(', '));
  budget('Mushaf flip → next page painted (median of 3, ms)', times.slice().sort((x, y) => x - y)[1], 100, 'ms'); budget('Mushaf flip network requests (3 flips)', reqs, 0, 'req');
  await d.ctx.close();
}
await b.close();
fs.mkdirSync(OUT, { recursive: true });
fs.writeFileSync(`${OUT}gate-${new Date().toISOString().slice(0, 16).replace(/[:T]/g, '')}.json`, JSON.stringify({ base: BASE, rows, fails }, null, 1));
console.log(fails.length ? `\nPERF GATE W1 FAILED (${fails.length})` : '\nPERF GATE W1 GREEN');
process.exit(fails.length ? 1 : 0);
