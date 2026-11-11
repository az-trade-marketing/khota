// HOTFIX-01 proof: EVERY account in ACCOUNTS-STAGING.txt logs in through the real https login form
// (390px Android-like context). Also replays the phone failure modes (Arabic-Indic digits, trailing space)
// for admin + supervisor. NEVER prints passwords — only role / login / landing path / PASS|FAIL.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');

const BASE = process.env.BASE || 'https://test.khota.app';
const accounts = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n')
  .map((l) => l.match(/^role: (\w+) \|.*\| login: (\S+) \| password: (\S+)\s*$/)).filter(Boolean)
  .map(([, role, login, pw]) => ({ role, login, pw }));
const toArabicDigits = (s) => s.replace(/\d/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]);

const b = await chromium.launch();
const results = [];
// the app throttles login POSTs per IP (30/min, shared with /kid 20/min) → pace ≤ 18/min so the proof never trips it
const pace = () => new Promise((r) => setTimeout(r, 3300));
async function attempt({ role, login, pw }, variant = 'as-written', typed = pw) {
  await pace();
  const ctx = await b.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true,
    userAgent: 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36' });
  const p = await ctx.newPage();
  let ok = false; let path = '';
  try {
    if (role === 'child') {
      await p.goto(`${BASE}/kid`);
      await p.fill('input[name=code]', login); await p.fill('input[name=pin]', typed);
    } else {
      await p.goto(`${BASE}/login`);
      await p.fill('input[name=login]', login); await p.fill('input[name=password]', typed);
    }
    const [resp] = await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('button[type=submit]')]);
    path = new URL(p.url()).pathname;
    const status = resp ? resp.status() : 0;
    const authed = role === 'child' ? path.startsWith('/kid/home') : !/^\/(login|kid)$/.test(path);
    ok = authed && status < 400 && !path.startsWith('/password');
    path += ` (${status})`;
  } catch (e) { path = `error: ${e.message.split('\n')[0]}`; }
  await ctx.close();
  results.push({ role, login, variant, path, ok });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${role.padEnd(10)} ${login.padEnd(12)} ${variant.padEnd(16)} → ${path}`);
}

for (const a of accounts) await attempt(a);
for (const a of accounts.filter((x) => ['admin', 'supervisor'].includes(x.role))) {
  await attempt(a, 'arabic-digits', toArabicDigits(a.pw));
  await attempt(a, 'trailing-space', `${a.pw} `);
}
await b.close();

const byRole = results.filter((r) => r.variant === 'as-written').reduce((m, r) => ({ ...m, [r.role]: (m[r.role] || 0) + 1 }), {});
const failed = results.filter((r) => !r.ok);
fs.mkdirSync(new URL('../docs/evidence/hotfix-01/', import.meta.url), { recursive: true });
fs.writeFileSync(new URL('../docs/evidence/hotfix-01/login-all.json', import.meta.url),
  JSON.stringify({ at: new Date().toISOString(), base: BASE, accounts: accounts.length, byRole, failed: failed.length,
    results: results.map(({ role, login, variant, path, ok }) => ({ role, login, variant, path, ok })) }, null, 2));
console.log(`\n${results.length - failed.length}/${results.length} PASS · accounts ${accounts.length} · ${JSON.stringify(byRole)}`);
process.exit(failed.length ? 1 : 0);
