// UPDATE-09 W6: no jargon on the main path — the RENDERED text of النهارده · the session steps · the result · الجدول + its sheet
// (Quran text, the AZ footer and the board-approved finish percentage excluded) against the banned list in docs/ui-copy.md.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const BANNED = ['مقطع', 'مقاطع', 'تقسيم', 'قسّم', 'ثبات', 'قوة الحفظ', 'بنود', 'حلقة', 'الدرجة', 'درجة', '٫', '%', '٪'];
const FX = JSON.parse(execSync(`cd ${ROOT} && php artisan khota:ux-fixtures create`).toString().split('\n').find((l) => l.startsWith('R:')).slice(2));
const b = await chromium.launch({ channel: 'chromium' });
let fails = 0;
const text = (p) => p.evaluate(() => {
  const root = document.querySelector('main') || document.body; const c = root.cloneNode(true);
  c.querySelectorAll('.font-quran, [data-az-footer], footer, [data-finish] .text-gold, script, style, template, [x-cloak], [hidden], [data-help-sheet]').forEach((e) => e.remove());
  return c.innerText;
});
async function check(p, name) {
  const t = await text(p); const hit = BANNED.filter((w) => t.includes(w));
  console.log(`${hit.length ? 'FAIL' : 'PASS'}  ${name}${hit.length ? ' — ' + hit.join(' · ') : ''}`); if (hit.length) fails++;
}
try {
  for (const persona of ['a', 'c']) {
    const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
    const p = await ctx.newPage();
    await p.goto(`${BASE}/login`); await p.fill('#login', FX[persona].login); await p.fill('#password', FX[persona].password);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle');
    await check(p, `${persona} النهارده`);
    const cid = FX[persona].children[0];
    await p.goto(`${BASE}/app/${cid}/today`); await p.waitForLoadState('networkidle'); await check(p, `${persona} النهارده (learner)`);
    await p.goto(`${BASE}/app/${cid}/session`); await p.waitForLoadState('networkidle');
    for (const s of ['listen', 'memorise', 'recite']) { await check(p, `${persona} ${s}`); await p.click(`[data-v2-screen="${s}"] [data-primary]`); await p.waitForTimeout(300); }
    if (persona === 'c') { /* «وضع المحفظ» is ON for teachers: numbers on the result are the detailed tool, by design */ } else await check(p, `${persona} result`);
    await p.goto(`${BASE}/app/${cid}/schedule`); await p.waitForLoadState('networkidle'); await check(p, `${persona} الجدول`);
    await p.click('[data-day-row][data-tomorrow], [data-day-row][data-future]'); await p.waitForTimeout(300); await check(p, `${persona} عدّل اليوم`);
    await ctx.close();
  }
} finally { execSync(`cd ${ROOT} && php artisan khota:ux-fixtures purge`); await b.close(); }
console.log(fails ? `\n${fails} FAIL` : '\nALL PASS'); process.exitCode = fails ? 1 : 0;
