// UPDATE-06 W1 proof (guest public Mushaf, phone): before the pack NO rich Quran font is downloaded (even on «4G»);
// «حمّل» → progress → once; after reload the KFGQPC band + Digital Khatt are used and come from the cache (0 network bytes).
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-06/', import.meta.url).pathname;
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true });
const net = []; ctx.on('requestfinished', async (rq) => { try { const rs = await rq.response(); if (rs && !rs.fromServiceWorker()) { const sz = await rq.sizes(); net.push({ url: rq.url(), bytes: sz.responseBodySize }); } } catch (e) { /* gone */ } });
const p = await ctx.newPage();
await p.goto(`${BASE}/mushaf/2`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1500);
const rich = (n) => n.filter((r) => /digitalkhatt|kfgqpc|quran-pack\/q/.test(r.url)); // the tiny manifest.json (sizes) is not part of the pack
check('before the pack: no rich Quran font / pack file downloaded', rich(net).length === 0, rich(net).map((r) => r.url.split('/').pop()).join(','));
check('banner «حمّل المصحف للاستخدام بدون نت» with the size', (await p.locator('text=حمّل المصحف للاستخدام بدون نت').isVisible()) && /م\.ب/.test(await p.locator('text=مرة واحدة').first().innerText().catch(() => '')));
await p.screenshot({ path: `${EV}w1-pack-banner-360.png` });
net.length = 0;
await p.click('button:text-is("حمّل")');
await p.waitForFunction(() => localStorage.getItem('khota-pack'), null, { timeout: 60000 });
const got = rich(net); const kb = Math.round(got.reduce((a, r) => a + r.bytes, 0) / 1024);
const want = (await (await fetch(`${BASE}/quran-pack/manifest.json`)).json()).files.length; // UPDATE-07 W2: 3 files (no surah-header font)
check('«حمّل» downloads the pack once', got.length === want, got.length + ' files, ' + kb + ' KB');
await p.waitForTimeout(1500); net.length = 0;
await p.goto(`${BASE}/mushaf/2`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1500);
const ok = await p.evaluate(() => document.documentElement.classList.contains('fx-rich') && getComputedStyle(document.querySelector('.khota-basmala')).display !== 'none');
check('after reload: rich fonts active (KFGQPC basmala visible)', ok);
check('… and NOT downloaded again (from the pack cache)', rich(net).length === 0, rich(net).map((r) => r.url.split('/').pop()).join(','));
check('banner gone', !(await p.locator('text=حمّل المصحف للاستخدام بدون نت').isVisible()));
await p.screenshot({ path: `${EV}w1-pack-installed-360.png` });
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
