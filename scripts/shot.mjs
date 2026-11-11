// Screenshot helper (visual verification rule). usage:
//   node scripts/shot.mjs <path> <out-prefix> [role] [--w=390,1440] [--name=<login-name-substring>]
// Logs in with ACCOUNTS-STAGING.txt credentials for [role] (first match, or the line containing --name).
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const pos = process.argv.slice(2).filter((a) => !a.startsWith('--'));
const opt = Object.fromEntries(process.argv.slice(2).filter((a) => a.startsWith('--')).map((a) => { const i = a.indexOf('='); return i < 0 ? [a.slice(2), true] : [a.slice(2, i), a.slice(i + 1)]; }));
const [path, out, role] = pos;
const BASE = opt.base || 'https://test.khota.app';
const widths = (opt.w || '390,1440').split(',').map(Number);
function cred(role) {
  const lines = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n');
  for (const l of lines) {
    const m = l.match(/role:\s*(\S+)\s*\|.*?login:\s*(\S+)\s*\|\s*password:\s*(\S+)/);
    if (m && m[1] === role && (!opt.name || l.includes(opt.name))) return { login: m[2], password: m[3] };
  }
  throw new Error('no account for ' + role);
}
const b = await chromium.launch();
for (const w of widths) {
  const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 844 : 900 }, locale: 'ar-EG', colorScheme: opt.scheme || 'light' });
  if (!opt.tour) await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage();
  const errors = [];
  p.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  p.on('pageerror', (e) => errors.push(String(e)));
  if (role) {
    const c = cred(role);
    if (role === 'child') {
      await p.goto(BASE + '/kid');
      await p.fill('input[name=code]', c.login);
      await p.fill('input[name=pin]', c.password);
    } else {
      await p.goto(BASE + '/login');
      await p.fill('input[name=login]', c.login);
      await p.fill('input[name=password]', c.password);
    }
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  }
  await p.goto(BASE + path, { waitUntil: 'networkidle' });
  if (opt.click) { await p.click(opt.click); await p.waitForTimeout(600); }
  await p.screenshot({ path: `${out}-${w}.png`, fullPage: opt.full !== '0' });
  console.log(`${out}-${w}.png`, p.url(), errors.length ? 'CONSOLE ERRORS: ' + errors.join(' | ') : '');
  await ctx.close();
}
await b.close();
