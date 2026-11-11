#!/usr/bin/env node
// Khota performance gate — docs/PERFORMANCE-BUDGET.md §3/§6 (BINDING).
// Playwright + Chromium from /opt/khota-playwright. CPU 6x, Slow 3G (400 kbps / 400 ms RTT), 360x640, cold cache.
// Screens: scripts/perf-screens.json  [{ name, path, role, kind: mobile|mushaf|admin|guest }]
// Credentials per role: env PERF_<ROLE>_LOGIN / PERF_<ROLE>_PASSWORD, else ACCOUNTS-STAGING.txt lines
//   "role: <role> | login: <login> | password: <pw>".
// Usage: node scripts/perf-check.mjs [--base=https://test.khota.app] [--only=name] [--no-throttle]
// Exit code 1 when any budget is exceeded. Report: docs/evidence/perf/perf-<ts>.json
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const args = Object.fromEntries(process.argv.slice(2).map((a) => {
    const [k, v] = a.replace(/^--/, '').split('=');
    return [k, v ?? true];
}));
const BASE = (args.base || 'https://test.khota.app').replace(/\/$/, '');
const KB = 1024;

const BUDGET = {
    common: { html: 40 * KB, css: 25 * KB, js: 110 * KB, font: 70 * KB, requests: 14, dom: 1200, ttfb: 300, imgs: 30 * KB },
    mushaf: { dom: 1800 },
    admin: { js: 250 * KB, requests: 30, dom: 3000 },
};
function budgetFor(kind) {
    return { ...BUDGET.common, ...(BUDGET[kind] || {}) };
}

function credentials(role) {
    const R = role.toUpperCase();
    if (process.env[`PERF_${R}_LOGIN`]) return { login: process.env[`PERF_${R}_LOGIN`], password: process.env[`PERF_${R}_PASSWORD`] };
    const f = path.join(ROOT, 'ACCOUNTS-STAGING.txt');
    if (!fs.existsSync(f)) return null;
    for (const line of fs.readFileSync(f, 'utf8').split('\n')) {
        const m = line.match(/role:\s*(\S+)\s*\|.*?login:\s*(\S+)\s*\|\s*password:\s*(\S+)/);
        if (m && m[1] === role) return { login: m[2], password: m[3] };
    }
    return null;
}

async function login(context, role) {
    const c = credentials(role);
    if (!c) throw new Error(`no credentials for role ${role}`);
    const page = await context.newPage();
    if (role === 'child') {
        await page.goto(`${BASE}/kid`, { waitUntil: 'domcontentloaded' });
        await page.fill('input[name=code]', c.login);
        await page.fill('input[name=pin]', c.password);
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => {}), page.click('form button')]);
        await page.close();
        return;
    }
    await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name=login]', c.login);
    await page.fill('input[name=password]', c.password);
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => {}), page.click('button[type=submit]')]);
    await page.close();
}

async function measure(browser, screen, throttle) {
    const context = await browser.newContext({
        viewport: { width: 360, height: 640 }, deviceScaleFactor: 1, locale: 'ar-EG', ignoreHTTPSErrors: true, serviceWorkers: 'block',
        userAgent: 'Mozilla/5.0 (Linux; Android 7.0; Low-end) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/80.0 Mobile Safari/537.36 KhotaPerf',
    });
    if (screen.role && screen.role !== 'guest') await login(context, screen.role);
    const page = await context.newPage();
    const cdp = await context.newCDPSession(page);
    await cdp.send('Network.enable');
    await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
    if (throttle) {
        await cdp.send('Network.emulateNetworkConditions', {
            offline: false, latency: 400, downloadThroughput: (400 * 1000) / 8, uploadThroughput: (400 * 1000) / 8,
        });
        await cdp.send('Emulation.setCPUThrottlingRate', { rate: 6 });
    }
    const reqs = new Map();
    cdp.on('Network.responseReceived', (e) => {
        reqs.set(e.requestId, { url: e.response.url, type: e.type, status: e.response.status, mime: e.response.mimeType, ttfb: e.response.timing ? e.response.timing.receiveHeadersEnd - e.response.timing.sendEnd : null, bytes: 0 });
    });
    cdp.on('Network.loadingFinished', (e) => {
        const r = reqs.get(e.requestId);
        if (r) r.bytes = e.encodedDataLength;
    });
    const t0 = Date.now();
    const resp = await page.goto(BASE + screen.path, { waitUntil: 'load', timeout: 120000 });
    await page.waitForLoadState('networkidle', { timeout: 60000 }).catch(() => {});
    const tti = Date.now() - t0;
    const dom = await page.evaluate(() => document.getElementsByTagName('*').length);
    const consoleErrors = [];
    page.on('console', (m) => { if (m.type() === 'error') consoleErrors.push(m.text()); });

    const list = [...reqs.values()].filter((r) => !r.url.startsWith('data:'));
    const sum = (f) => list.filter(f).reduce((a, r) => a + r.bytes, 0);
    const doc = list.find((r) => r.type === 'Document');
    const fonts = list.filter((r) => r.type === 'Font');
    const res = {
        name: screen.name, path: screen.path, role: screen.role, kind: screen.kind, status: resp ? resp.status() : 0,
        html: doc ? doc.bytes : 0,
        css: sum((r) => r.type === 'Stylesheet'),
        js: sum((r) => r.type === 'Script'),
        fontMax: fonts.reduce((a, r) => Math.max(a, r.bytes), 0),
        fonts: fonts.map((r) => `${path.basename(new URL(r.url).pathname)}:${r.bytes}`),
        imgs: sum((r) => r.type === 'Image'),
        requests: list.length,
        dom,
        ttiMs: tti,
        finalUrl: page.url(),
    };
    await context.close();
    return res;
}

async function ttfb(browser, screen, finalUrl) {
    // Server time measured unthrottled, warm (median of 3).
    const context = await browser.newContext({ ignoreHTTPSErrors: true });
    if (screen.role && screen.role !== 'guest') await login(context, screen.role);
    const page = await context.newPage();
    const times = [];
    for (let i = 0; i < 3; i++) {
        const t = Date.now();
        const r = await page.request.get(finalUrl || BASE + screen.path);
        await r.body();
        times.push(Date.now() - t);
    }
    await context.close();
    times.sort((a, b) => a - b);
    return times[1];
}

const screens = JSON.parse(fs.readFileSync(path.join(ROOT, 'scripts/perf-screens.json'), 'utf8'))
    .filter((s) => !args.only || s.name === args.only);
const browser = await chromium.launch();
const results = [];
let failed = 0;
for (const s of screens) {
    let r;
    try {
        r = await measure(browser, s, !args['no-throttle']);
        r.ttfb = await ttfb(browser, s, r.finalUrl);
    } catch (e) {
        r = { name: s.name, path: s.path, error: String(e) };
    }
    const B = budgetFor(s.kind);
    const fails = [];
    if (r.error) fails.push(r.error);
    else {
        if (r.status >= 400) fails.push(`HTTP ${r.status}`);
        if (s.role !== 'guest' && /\/login(\?|$)/.test(r.finalUrl) && !/login/.test(s.path)) fails.push('redirected to login');
        for (const k of ['html', 'css', 'js', 'imgs', 'requests', 'dom']) if (r[k] > B[k]) fails.push(`${k} ${r[k]} > ${B[k]}`);
        if (r.fontMax > B.font) fails.push(`font ${r.fontMax} > ${B.font}`);
        if (r.ttfb > B.ttfb) fails.push(`ttfb ${r.ttfb}ms > ${B.ttfb}ms`);
    }
    r.fails = fails;
    if (fails.length) failed++;
    results.push(r);
    const f = (n) => (n / KB).toFixed(1);
    console.log(`${fails.length ? 'FAIL' : 'OK  '} ${s.name.padEnd(22)} html ${f(r.html || 0)}K css ${f(r.css || 0)}K js ${f(r.js || 0)}K font ${f(r.fontMax || 0)}K req ${r.requests} dom ${r.dom} tti ${r.ttiMs}ms ttfb ${r.ttfb}ms ${fails.join('; ')}`);
}
await browser.close();
const outDir = path.join(ROOT, 'docs/evidence/perf');
fs.mkdirSync(outDir, { recursive: true });
const stamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
fs.writeFileSync(path.join(outDir, `perf-${stamp}.json`), JSON.stringify({ base: BASE, at: new Date().toISOString(), results }, null, 2));
fs.writeFileSync(path.join(outDir, 'latest.json'), JSON.stringify({ base: BASE, at: new Date().toISOString(), results }, null, 2));
console.log(failed ? `\nPERF GATE FAILED (${failed} screen(s))` : '\nPERF GATE GREEN');
process.exit(failed ? 1 : 0);
