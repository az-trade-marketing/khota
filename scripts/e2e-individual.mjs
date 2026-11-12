// UPDATE-03 W4 on staging: «ابدأ لوحدك» → prior balance → goal → plan → «سمّع لنفسك» (hidden text) → «حسابي» → delete account.
// Uses a throw-away mobile (01099970001) and deletes the account at the end through the UI.
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-03/', import.meta.url).pathname;
const out = []; const check = (n, ok, x = '') => { out.push({ n, ok }); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const b = await chromium.launch();
for (const [w, theme] of [[412, 'light'], [1024, 'dark']]) {
  const ctx = await b.newContext({ viewport: { width: w, height: 900 }, colorScheme: theme });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  const pw = 'e2e' + Math.random().toString(36).slice(2, 8) + '7';
  const mobile = w === 412 ? '01099970001' : '01099970002';
  await p.goto(`${BASE}/login`); await Promise.all([p.waitForNavigation(), p.click('text=ابدأ لوحدك')]);
  await sleep(4200); // the form refuses posts faster than a human (bot guard)
  await p.fill('#su-name', 'متعلم تجربة'); await p.fill('#su-mobile', mobile); await p.fill('#su-age', '٣٠');
  await p.fill('#su-password', pw); await p.fill('#su-password_confirmation', pw); await p.check('input[name=agree]');
  await p.screenshot({ path: `${EV}w4-signup-${w}-${theme}.png`, fullPage: true });
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("ابدأ")')]);
  check(`${w} sign-up → «حافظ إيه قبل كده؟»`, /\/app\/\d+\/prior/.test(p.url()));
  const cid = new URL(p.url()).pathname.split('/')[2];
  await p.click('button:has-text("تبارك")'); await sleep(800);
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("احفظ (")')]);
  await p.getByText('احفظ الهدف').or(p.getByText('التالي')).first().waitFor({ timeout: 15000 });
  const lw = async (fn) => { await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), fn()]); await sleep(150); };
  await lw(() => p.click('button:has-text("جزء عمّ")')); await lw(() => p.click('button:has-text("التالي")')); await lw(() => p.click('button:has-text("التالي")'));
  await lw(() => p.click('button:has-text("احفظ الهدف")'));
  await p.goto(`${BASE}/`); await p.waitForLoadState('networkidle');
  check(`${w} home → his own plan`, new URL(p.url()).pathname === `/app/${cid}/plan`);
  await p.screenshot({ path: `${EV}w4-plan-${w}-${theme}.png`, fullPage: true });
  await p.goto(`${BASE}/app/${cid}/tasmee?surah=114&from=1&to=6`, { waitUntil: 'networkidle' });
  check(`${w} «سمّع لنفسك» text hidden`, await p.locator('.khota-blur:visible').count() === 1 && await p.locator('button:visible:has-text("اظهر الآية")').count() === 1);
  await p.locator('button:visible:has-text("اظهر الآية")').click({ force: true }); await sleep(300);
  const shownNow = await p.locator('.khota-blur:visible').count() === 0;
  await p.locator('button:visible:has-text("الآية التالية")').click({ force: true }); await sleep(300);
  check(`${w} reveal ayah by ayah (W7 card: shown → next ayah hidden again)`, shownNow && await p.locator('.khota-blur:visible').count() === 1);
  await p.screenshot({ path: `${EV}w4-self-tasmee-${w}-${theme}.png`, fullPage: true });
  await p.goto(`${BASE}/me`, { waitUntil: 'networkidle' });
  check(`${w} «حسابي» page`, await p.getByText('حافظ لحد دلوقتي').isVisible());
  await p.screenshot({ path: `${EV}w4-me-${w}-${theme}.png`, fullPage: true });
  const other = await p.goto(`${BASE}/app/1`);
  check(`${w} cannot open someone else's child`, [403, 404].includes(other.status()));
  await p.goto(`${BASE}/me`, { waitUntil: 'networkidle' });
  await lw(() => p.click('button:has-text("امسح حسابي")'));
  await p.fill('input[type=password][wire\\:model=password]', pw);
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("امسح نهائي")')]);
  check(`${w} account deleted → login`, new URL(p.url()).pathname === '/login' && await p.getByText('اتمسح حسابك').isVisible());
  check(`${w} no JS errors`, errs.length === 0, errs.slice(0, 2).join(' | '));
  await ctx.close();
}
await b.close();
const f = out.filter((x) => !x.ok).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
