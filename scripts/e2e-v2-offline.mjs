// UPDATE-09 W6: the v2 daily path works with NO internet — the guided session saves into the outbox, a schedule edit is queued,
// and both arrive once the internet is back (TEST clones via khota:ux-fixtures, removed at the end).
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const FX = JSON.parse(execSync(`cd ${ROOT} && php artisan khota:ux-fixtures create`).toString().split('\n').find((l) => l.startsWith('R:')).slice(2));
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
const cid = FX.a.children[0];
const recs = () => Number(php(`echo 'R:'.DB::table('recitations')->where('child_id', ${cid})->count()."\\n";`));
const sched = () => php(`echo 'R:'.json_encode(DB::table('schedule_days')->where('child_id', ${cid})->get(['day', 'kind', 'to_ayah']))."\\n";`);
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', FX.a.login); await p.fill('#password', FX.a.password);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
  await p.evaluate(() => navigator.serviceWorker.ready);
  for (const u of [`/app/${cid}/today`, `/app/${cid}/session`, `/app/${cid}/schedule`]) { await p.goto(BASE + u); await p.waitForLoadState('networkidle'); }
  await p.waitForTimeout(1500);
  const r0 = recs();
  await ctx.setOffline(true);
  // 1) the session, offline
  await p.goto(`${BASE}/app/${cid}/session`, { waitUntil: 'domcontentloaded' }).catch(() => {});
  await p.waitForSelector('[data-v2-screen="listen"] [data-primary]', { timeout: 15000 });
  check('session page opens offline', true);
  await p.click('[data-v2-screen="listen"] [data-primary]'); await p.click('[data-v2-screen="memorise"] [data-primary]');
  await p.locator('[data-w].v2-w').nth(2).click(); await p.click('[data-v2-screen="recite"] [data-primary]');
  await p.click('[data-v2-screen="result"] [data-primary]');
  await p.waitForSelector('text=اتحفظ على الموبايل', { timeout: 10000 }).then(() => check('result saved on the phone (outbox)', true)).catch(() => check('result saved on the phone (outbox)', false));
  check('nothing reached the server while offline', recs() === r0);
  // 2) a schedule edit, offline
  await p.goto(`${BASE}/app/${cid}/schedule`, { waitUntil: 'domcontentloaded' }).catch(() => {});
  await p.waitForSelector('[data-day-row]', { timeout: 15000 });
  await p.locator('[data-day-row][data-tomorrow], [data-day-row][data-future]').first().click();
  await p.click('[data-sheet-plus]'); await p.click('[data-sheet-save]'); await p.waitForTimeout(800);
  const pending = await p.evaluate(async () => (await window.khotaOutbox.all()).length);
  check('schedule edit queued in the outbox', pending >= 2, `${pending} items waiting`);
  // 3) back online → both arrive
  await ctx.setOffline(false);
  await p.evaluate(() => window.khotaOutbox.flush()); await p.waitForTimeout(2500); await p.evaluate(() => window.khotaOutbox.flush()); await p.waitForTimeout(1500);
  check('the tasmee arrived after reconnecting', recs() === r0 + 1, `${r0} → ${recs()}`);
  const s = sched(); check('the schedule edit arrived after reconnecting', s.includes('custom'), s);
  check('outbox empty', (await p.evaluate(async () => (await window.khotaOutbox.all()).length)) === 0);
  check('no page errors', errs.length === 0, errs.slice(0, 2).join(' | '));
  await ctx.close();
} finally { execSync(`cd ${ROOT} && php artisan khota:ux-fixtures purge`); await b.close(); }
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exitCode = f ? 1 : 0;
