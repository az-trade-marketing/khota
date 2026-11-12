// UPDATE-06 W0 — measure, don't guess. Reference device: Playwright Chromium 360×800, CPU 4× slowdown, «Slow 4G» (150 ms RTT,
// 1.6 Mbps down / 750 kbps up) or «3G» (562 ms RTT, 1.44 Mbps / 675 kbps). Per screen: transferred bytes cold (first visit)
// and warm (repeat visit), requests, JS / CSS / font / audio / html / other bytes, Livewire round-trips, server TTFB, load,
// long tasks (sum ms), JS heap, DOM nodes; plus typical actions (flip page, play ayah, open tasmee) → requests + bytes + ms.
// Usage: node scripts/perf-baseline.mjs <base> <label> [slow4g|3g]  → docs/evidence/update-06/baseline-<label>-<net>.json
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.argv[2] || 'https://test.khota.app';
const LABEL = process.argv[3] || 'current';
const NET = process.argv[4] || 'slow4g';
const ROOT = new URL('..', import.meta.url).pathname;
const OUT = ROOT + 'docs/evidence/update-06/';
fs.mkdirSync(OUT, { recursive: true });
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const nets = { slow4g: { latency: 150, downloadThroughput: 1.6e6 / 8, uploadThroughput: 750e3 / 8 }, '3g': { latency: 562, downloadThroughput: 1.44e6 / 8, uploadThroughput: 675e3 / 8 } };
const SCREENS = [['home/plan', '/app/1/plan'], ['map', '/app/1'], ['mushaf', '/app/1/mushaf?page=50'], ['tasmee', '/app/1/tasmee'], ['eval', '/app/1/evaluation']];
const kind = (mime, url) => /javascript/.test(mime) || /\.js(\?|$)/.test(url) ? 'js' : /css/.test(mime) ? 'css' : /font|woff|ttf/.test(mime) || /\.(woff2?|ttf)(\?|$)/.test(url) ? 'font'
  : /audio|mpeg/.test(mime) || /\.mp3/.test(url) ? 'audio' : /html/.test(mime) ? 'html' : /image/.test(mime) ? 'img' : 'other';

const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
const UA = 'Mozilla/5.0 (Linux; Android 10; Moto G4) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36';
const sum = (arr) => { const o = { total: 0, requests: arr.length, js: 0, css: 0, font: 0, audio: 0, html: 0, img: 0, other: 0, livewire: 0 }; for (const r of arr) { const k = kind(r.mime || '', r.url || ''); o[k] += r.bytes || 0; o.total += r.bytes || 0; if (/livewire\/update/.test(r.url || '')) o.livewire++; } for (const k of Object.keys(o)) if (k !== 'requests' && k !== 'livewire') o[k] = Math.round(o[k] / 1024 * 10) / 10; return o; };
/** a fresh device: no HTTP cache, no service worker (= a true FIRST visit); logged in, then throttled */
async function device(sw) {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true, ignoreHTTPSErrors: true, userAgent: UA, serviceWorkers: sw ? 'allow' : 'block' });
  await ctx.addInitScript(() => {
    for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1');
    window.__lt = 0; try { new PerformanceObserver((l) => l.getEntries().forEach((e) => { window.__lt += e.duration; })).observe({ type: 'longtask', buffered: true }); } catch (e) { /* old */ }
  });
  const p = await ctx.newPage();
  const cdp = await ctx.newCDPSession(p);
  await cdp.send('Network.enable');
  const reqs = new Map(); const d = { ctx, p, cdp, log: [] };
  cdp.on('Network.requestWillBeSent', (e) => { reqs.set(e.requestId, Object.assign(reqs.get(e.requestId) || {}, { url: e.request.url })); });
  cdp.on('Network.responseReceived', (e) => { const r = reqs.get(e.requestId) || {}; r.url = e.response.url; r.mime = e.response.mimeType; reqs.set(e.requestId, r); });
  cdp.on('Network.loadingFinished', (e) => { const r = reqs.get(e.requestId); if (r) { r.bytes = e.encodedDataLength; d.log.push(r); } });
  await p.goto(BASE + '/login'); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
  await cdp.send('Network.emulateNetworkConditions', Object.assign({ offline: false }, nets[NET]));
  await cdp.send('Network.clearBrowserCache');
  return d;
}
const metrics = async (d) => {
  const m = await d.p.evaluate(() => { const n = performance.getEntriesByType('navigation')[0]; return { ttfb: n ? Math.round(n.responseStart - n.requestStart) : null, load: n ? Math.round(n.loadEventEnd - n.startTime) : null, longTasks: Math.round(window.__lt || 0), dom: document.getElementsByTagName('*').length }; });
  const h = await d.cdp.send('Runtime.getHeapUsage').catch(() => ({ usedSize: 0 }));
  return Object.assign(m, { heapMB: Math.round(h.usedSize / 1048576 * 10) / 10 });
};
const res = { label: LABEL, base: BASE, net: NET, at: new Date().toISOString(), screens: {}, actions: {} };
for (const [name, path] of SCREENS) {
  const d = await device(false);
  d.log = []; const t0 = Date.now();
  await d.p.goto(BASE + path, { waitUntil: 'load', timeout: 180000 }); await d.p.waitForTimeout(1500);
  const cold = Object.assign(sum(d.log), await metrics(d), { wall: Date.now() - t0 });
  d.log = []; const t1 = Date.now();
  await d.p.goto(BASE + path, { waitUntil: 'load', timeout: 180000 }); await d.p.waitForTimeout(1500);
  const warm = Object.assign(sum(d.log), await metrics(d), { wall: Date.now() - t1 });
  res.screens[name] = { cold, warm };
  console.log(LABEL, NET, name, '| cold', cold.total + 'KB', cold.requests + 'req', 'js', cold.js, 'css', cold.css, 'font', cold.font, 'html', cold.html, 'dom', cold.dom, 'load', cold.load, 'lt', cold.longTasks, '| warm', warm.total + 'KB', warm.requests + 'req', 'ttfb', warm.ttfb, 'load', warm.load, 'lt', warm.longTasks, 'heap', warm.heapMB);
  await d.ctx.close();
}
const dd = await device(false); const p = dd.p;
// actions on the Mushaf
await p.goto(BASE + '/app/1/mushaf?page=50', { waitUntil: 'load', timeout: 120000 }); await p.waitForTimeout(2000);
const act = async (name, fn, wait = 3000) => { dd.log = []; const t = Date.now(); await fn().catch((e) => console.log('  ', name, 'n/a', String(e).slice(0, 80))); await p.waitForTimeout(wait); res.actions[name] = Object.assign(sum(dd.log), { ms: Date.now() - t - wait }); console.log(LABEL, NET, 'action', name, res.actions[name].total + 'KB', res.actions[name].requests + 'req', 'lw', res.actions[name].livewire); };
await act('flip page', async () => { const btn = p.locator('button:has-text("الصفحة الجاية")').first(); await btn.click({ timeout: 5000 }); });
await act('play ayah (first 8 s)', async () => { await p.evaluate(() => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 3, from: 1, to: 10, child: 1, reciter: 'afasy' } }))); }, 8000);
await p.evaluate(() => { try { Alpine.store('player').close(); } catch (e) { /* old */ } });
await act('open tasmee', async () => { await p.goto(BASE + '/app/1/tasmee', { waitUntil: 'load', timeout: 120000 }); });
fs.writeFileSync(`${OUT}baseline-${LABEL}-${NET}.json`, JSON.stringify(res, null, 1));
await b.close();
