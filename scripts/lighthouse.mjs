// Lighthouse mobile performance on the required screens (PERFORMANCE-BUDGET §6). Target ≥ 90.
// Auth: logs in with Playwright, passes the session cookie to Lighthouse via --extra-headers. Report: docs/evidence/perf/lighthouse.json
import fs from 'node:fs';
import { execFileSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = 'https://test.khota.app';
const CHROME = '/opt/khota-playwright/browsers/chromium-1254/chrome-linux64/chrome';
const acc = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n');
const cred = (role, name) => { const l = acc.find((x) => x.includes('role: ' + role) && (!name || x.includes(name))); const m = l.match(/login: (\S+) \| password: (\S+)/); return { login: m[1], pw: m[2] }; };
async function cookieFor(role, name) {
  if (!role) return '';
  const b = await chromium.launch(); const p = await b.newPage(); const c = cred(role, name);
  if (role === 'child') { await p.goto(BASE + '/kid'); await p.fill('input[name=code]', c.login); await p.fill('input[name=pin]', c.pw); await Promise.all([p.waitForNavigation(), p.click('form button')]); }
  else { await p.goto(BASE + '/login'); await p.fill('input[name=login]', c.login); await p.fill('input[name=password]', c.pw); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); }
  const ck = (await p.context().cookies()).map((x) => `${x.name}=${x.value}`).join('; '); await b.close(); return ck;
}
const only = process.argv[2];
const screens = [['login', '/login', null], ['map', '/app/1', 'parent'], ['mushaf', '/app/1/mushaf?surah=67', 'parent'], ['tasmee', '/app/1/tasmee?surah=67&from=1&to=10', 'parent'],
  ['plan', '/app/1/plan', 'parent'], ['parent-home', '/parent', 'parent'], ['garden', '/kid/home/garden', 'child']];
const out = {};
for (const [name, path, role] of screens.filter((s) => !only || s[0] === only)) {
  const ck = await cookieFor(role, role === 'parent' ? 'أحمد' : null);
  fs.writeFileSync('/tmp/khota-lh-headers.json', JSON.stringify(ck ? { Cookie: ck } : {}));
  try {
    const json = execFileSync('node', ['/opt/khota-playwright/node_modules/lighthouse/cli/index.js', BASE + path, '--quiet', '--output=json', '--only-categories=performance',
      '--form-factor=mobile', '--throttling-method=simulate', '--extra-headers=/tmp/khota-lh-headers.json', '--chrome-flags=--headless=new --no-sandbox --disable-gpu'],
      { env: { ...process.env, CHROME_PATH: CHROME }, maxBuffer: 64 * 1024 * 1024 }).toString();
    const r = JSON.parse(json);
    out[name] = { score: Math.round(r.categories.performance.score * 100), fcp: r.audits['first-contentful-paint'].displayValue, lcp: r.audits['largest-contentful-paint'].displayValue,
      tbt: r.audits['total-blocking-time'].displayValue, cls: r.audits['cumulative-layout-shift'].displayValue, si: r.audits['speed-index'].displayValue, final: r.finalDisplayedUrl };
  } catch (e) { out[name] = { error: String(e).slice(0, 300) }; }
  console.log(name, JSON.stringify(out[name]));
}
fs.mkdirSync('docs/evidence/perf', { recursive: true });
fs.writeFileSync('docs/evidence/perf/lighthouse.json', JSON.stringify({ at: new Date().toISOString(), out }, null, 2));
