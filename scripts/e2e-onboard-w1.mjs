// UPDATE-02 W1 proof on THROW-AWAY clones (never the real accounts):
//   php artisan khota:onboard-group --purge=TEST-W1 && php artisan khota:onboard-group --clones=3 --group=TEST-W1 --out=storage/app/private/e2e/onboard-w1.json
//   node scripts/e2e-onboard-w1.mjs
// Each clone: temp-password login (clone 1 types it with Arabic-Indic digits) → forced change → «أولادي» empty state →
// «+ أضف طفل» → code + PIN (wa.me) → «حافظ إيه قبل كده؟» (جزء عمّ) → «حدد هدف» (جزء تبارك) → plan continues at المرسلات →
// tasmee screen opens → isolation (other clones' children, demo Dar child, /admin). Prints no secrets.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');

const BASE = process.env.BASE || 'https://test.khota.app';
const root = new URL('../', import.meta.url);
const cred = JSON.parse(fs.readFileSync(new URL('storage/app/private/e2e/onboard-w1.json', root), 'utf8'));
const EV = new URL('docs/evidence/update-02/', root);
fs.mkdirSync(EV, { recursive: true });
const arDigits = (s) => s.replace(/\d/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]);
const variants = [{ w: 360, theme: 'light' }, { w: 1440, theme: 'dark' }, { w: 360, theme: 'dark' }];
const b = await chromium.launch();
const out = []; const children = [];
const check = (name, ok, extra = '') => { out.push({ name, ok }); console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? ' — ' + extra : ''}`); };

async function ctxFor(v) {
  const ctx = await b.newContext({ viewport: { width: v.w, height: v.w < 800 ? 800 : 900 }, colorScheme: v.theme, isMobile: v.w < 800, hasTouch: v.w < 800 });
  await ctx.addCookies([{ name: 'khota_theme', value: v.theme, url: BASE }]);
  return ctx;
}
const shot = (p, name) => p.screenshot({ path: new URL(name, EV).pathname, fullPage: true });

for (let i = 0; i < cred.members.length; i++) {
  const v = variants[i % variants.length]; const tag = `${v.w}-${v.theme}`;
  const ctx = await ctxFor(v); const p = await ctx.newPage();
  const mobile = cred.members[i];
  const newPw = `e2e${Math.random().toString(36).slice(2, 8)}9k`;
  // 1. temp password (clone 1: Arabic-Indic digits, like an Arabic phone keyboard)
  await p.goto(`${BASE}/login`);
  await p.fill('#login', mobile); await p.fill('#password', i === 0 ? arDigits(cred.password) : cred.password);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  check(`m${i + 1} login with temp password${i === 0 ? ' (Arabic digits)' : ''} → forced change`, new URL(p.url()).pathname === '/password/change');
  await p.fill('#current_password', cred.password); await p.fill('#password', newPw); await p.fill('#password_confirmation', newPw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.waitForLoadState('networkidle');
  check(`m${i + 1} after change → «أولادي» empty state`, new URL(p.url()).pathname === '/parent' && await p.getByText('أهلًا بيك في «خُطا»').isVisible());
  const tour = p.locator('[aria-label="جولة سريعة"] button:has-text("تخطّي")');
  if (await tour.isVisible()) { await shot(p, `w1-00-tour-${tag}.png`); await tour.click(); }
  await shot(p, `w1-01-empty-${tag}.png`);
  // 2. add a child
  await p.click('a:has-text("+ أضف طفل")'); await p.waitForLoadState('networkidle');
  await p.fill('#f-name', `طفل تجربة ${i + 1}`); await p.fill('#f-age', arDigits(String(7 + i)));
  if (i === 1) await p.click('button:has-text("بنت")');
  await p.check('input[type=checkbox][wire\\:model="agree"]');
  await shot(p, `w1-02-add-child-${tag}.png`);
  await p.click('button:has-text("احفظ وكمّل")');
  await p.getByText('ابعت للطفل على واتساب').waitFor();
  const code = (await p.locator('div[dir=ltr].text-xl').first().textContent()).trim();
  const wa = await p.locator('a:has-text("ابعت للطفل على واتساب")').getAttribute('href');
  check(`m${i + 1} child added → code ${code} + PIN + wa.me`, /^CH-\d{4}$/.test(code) && wa.startsWith('https://wa.me/?text=') && decodeURIComponent(wa).includes(code));
  await p.locator('[data-pin]').evaluate((e) => { e.textContent = '••••'; }); // never keep a PIN in evidence
  await shot(p, `w1-03-pin-${tag}.png`);
  // 3. prior balance
  await Promise.all([p.waitForNavigation(), p.click('a:has-text("حافظ إيه قبل كده؟")')]);
  const childId = new URL(p.url()).pathname.split('/')[2]; children.push(childId);
  if (i === 0) await p.click('button:has-text("محتاج مراجعة")');
  await p.click('button:has-text("جزء عمّ كله")'); await p.waitForLoadState('networkidle');
  await p.getByText('احفظ (٣٧ سورة').waitFor();
  await shot(p, `w1-04-prior-${tag}.png`);
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("احفظ (")')]);
  // 4. goal wizard opens by itself on the plan
  await p.getByText('احفظ الهدف').or(p.getByText('التالي')).first().waitFor({ timeout: 15000 });
  check(`m${i + 1} prior saved → plan + «حدد هدف» opened`, new URL(p.url()).pathname === `/app/${childId}/plan`);
  const lw = async (fn) => { await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), fn()]); await p.waitForTimeout(150); };
  await lw(() => p.click('button:has-text("جزء تبارك")'));
  await lw(() => p.click('button:has-text("التالي")'));
  await lw(() => p.click('button:has-text("التالي")'));
  await shot(p, `w1-05a-goal-${tag}.png`);
  await lw(() => p.click('button:has-text("احفظ الهدف")'));
  await p.getByText('احفظ الهدف').waitFor({ state: 'hidden', timeout: 15000 });
  await p.goto(`${BASE}/app/${childId}/plan`); await p.waitForLoadState('networkidle');
  const planText = await p.locator('main').innerText();
  check(`m${i + 1} plan continues after جزء عمّ (المرسلات) + goal saved`, planText.includes('المرسلات') && planText.includes('تبارك'));
  await shot(p, `w1-05-plan-${tag}.png`);
  await p.goto(`${BASE}/app/${childId}?filter=j30`); await p.waitForLoadState('networkidle');
  await Promise.all([p.waitForResponse((r) => r.url().includes('/livewire/update')), p.locator('button[data-n="114"]').click()]);
  await p.locator('#surah-card').getByText('رصيد سابق').first().waitFor({ timeout: 10000 }).catch(() => {});
  check(`m${i + 1} map shows «رصيد سابق»`, await p.locator('#surah-card').getByText('رصيد سابق').first().isVisible());
  await shot(p, `w1-06-map-${tag}.png`);
  const t = await p.goto(`${BASE}/app/${childId}/tasmee`);
  check(`m${i + 1} tasmee opens (${t.status()})`, t.status() === 200);
  const d = await p.goto(`${BASE}/app/${childId}/deeds`);
  check(`m${i + 1} «طاعاتي» opens (${d.status()})`, d.status() === 200);
  // 5. isolation
  for (const other of children.slice(0, -1)) {
    const r = await p.goto(`${BASE}/app/${other}`);
    check(`m${i + 1} cannot open another member's child (${r.status()})`, [403, 404].includes(r.status()));
  }
  const demo = await p.goto(`${BASE}/app/1`);
  check(`m${i + 1} cannot open the demo Dar child (${demo.status()})`, [403, 404].includes(demo.status()));
  const adm = await p.goto(`${BASE}/admin`);
  check(`m${i + 1} no admin (${adm.status()})`, adm.status() === 403);
  await p.goto(`${BASE}/parent`);
  check(`m${i + 1} «أولادي» lists only own child`, (await p.locator('main').innerText()).includes(`طفل تجربة ${i + 1}`) && !(await p.locator('main').innerText()).includes('يوسف'));
  await ctx.close();
}
// demo admin must not see the group
const acc = fs.readFileSync(new URL('ACCOUNTS-STAGING.txt', root), 'utf8').split('\n').find((l) => l.startsWith('role: admin'));
const [, al, ap] = acc.match(/login: (\S+) \| password: (\S+)/);
const ctx = await ctxFor({ w: 1440, theme: 'light' }); const p = await ctx.newPage();
await p.goto(`${BASE}/login`); await p.fill('#login', al); await p.fill('#password', ap);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
const r = await p.goto(`${BASE}/app/${children[0]}`);
check(`demo admin cannot open a group child (${r.status()})`, r.status() === 404);
await p.goto(`${BASE}/admin/children?q=${encodeURIComponent('طفل تجربة')}`); await p.waitForLoadState('networkidle');
check('demo admin children list hides the group', !(await p.locator('main').innerText()).includes('طفل تجربة'));
await ctx.close(); await b.close();
const failed = out.filter((x) => !x.ok).length;
fs.writeFileSync(new URL('w1-e2e.json', EV), JSON.stringify({ at: new Date().toISOString(), checks: out, failed }, null, 2));
console.log(`\n${out.length - failed}/${out.length} PASS`);
process.exit(failed ? 1 : 0);
