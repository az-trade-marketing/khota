// UPDATE-09 W0 (baseline) + W6 (acceptance): usability walk-throughs on TEST clones (khota:ux-fixtures create → purge),
// 412 px, for five personas: a guardian (1 child) · b guardian-teacher (3) · c teacher (sub-group) · d individual adult ·
// e child account. Per flow: taps + screens from the home screen (right after login) to «tasmee saved» and to
// «tomorrow's amount changed», and the number of choices (visible buttons / links in <main>) on every screen visited.
// MODE=before → the old UI (recorded in docs/evidence/update-09/baseline.md); MODE=after → the v2 UI (W6 targets).
// Usage: MODE=after node scripts/e2e-usability.mjs   (writes docs/evidence/update-09/usability-<mode>.json + screenshots)
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const MODE = process.env.MODE || 'after';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-09/'; fs.mkdirSync(EV, { recursive: true });
const art = (cmd) => execSync(`cd ${ROOT} && php artisan ${cmd}`).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const FX = JSON.parse(art('khota:ux-fixtures create'));
const results = {}; const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });

/** one walk-through: counts taps, distinct screens and the choices shown on each */
function walker(p, name) {
  const r = { taps: 0, screens: [], choices: [], primaries: [], ok: false, note: '' };
  const seen = async () => {
    await p.waitForLoadState('networkidle').catch(() => {}); await p.waitForTimeout(500);
    const url = new URL(p.url()); const key = url.pathname + (url.searchParams.get('step') ? '?step=' + url.searchParams.get('step') : '');
    const n = await p.$$eval('main a, main button, [data-v2-screen] a, [data-v2-screen] button', (els) => [...new Set(els)].filter((e) => e.offsetParent && !e.closest('footer, [data-az-footer]') && e.getBoundingClientRect().height > 0).length).catch(() => 0);
    const prim = await p.$$eval('[data-primary]', (els) => els.filter((e) => e.offsetParent).length).catch(() => 0);
    const label = await p.evaluate(() => document.querySelector('[data-v2-screen]')?.getAttribute('data-v2-screen') || '').catch(() => '');
    if (!r.screens.length || r.screens[r.screens.length - 1] !== (label || key)) { r.screens.push(label || key); r.choices.push(n); r.primaries.push(prim); }
  };
  return {
    r,
    seen,
    async tap(loc, opts = {}) {
      const l = typeof loc === 'string' ? p.locator(loc).first() : loc;
      await l.waitFor({ state: 'visible', timeout: opts.timeout || 15000 });
      r.taps++;
      await l.click();
      await seen();
    },
    async shot(tag) { await p.screenshot({ path: `${EV}${MODE}-${name}-${tag}.png`, fullPage: false }); },
  };
}

async function login(persona) {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true, locale: 'ar-EG' });
  // the existing-user one-time card / tours would add taps that a returning user never sees again: dismissed
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-tasmee-hint', '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  if (persona === 'e') {
    await p.goto(`${BASE}/kid`); await p.fill('[name=code]', FX.e.login); await p.fill('[name=pin]', FX.e.pin);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  } else {
    await p.goto(`${BASE}/login`); await p.fill('#login', FX[persona].login); await p.fill('#password', FX[persona].password);
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  }
  await p.waitForLoadState('networkidle');
  return { ctx, p, errs };
}

const recCount = (cid) => Number(php(`echo 'R:'.DB::table('recitations')->where('child_id', ${cid})->count()."\\n";`));
const tomorrowState = (cid) => php(`App\\Support\\GroupContext::set(null); $c = App\\Models\\Child::withoutGlobalScopes()->find(${cid}); echo 'R:'.(class_exists(App\\Services\\Plan\\ScheduleService::class) ? json_encode(app(App\\Services\\Plan\\ScheduleService::class)->day($c, today()->addDay())) : json_encode(DB::table('goals')->where('child_id', ${cid})->where('status', 'active')->value('daily_ayat')))."\\n";`);

// ------------------------------------------------------------------ BEFORE (the old UI, UPDATE-08)
const before = {
  async tasmee(persona, p, w) {
    const cid = FX[persona].children[0];
    if (persona === 'a' || persona === 'b') { await w.tap(p.locator('a:has-text("الخطة")').first()); }
    if (persona === 'c') { await w.tap(p.locator(`[role=listitem]:has-text("${'خالد'}")`).first()); }
    if (persona === 'e') { // the child account has no marked tasmee: «سمّع بصوتك» or ticking the plan step
      await w.tap(p.locator('a:has-text("خطتي"), a[href*="/kid/home/plan"]').first());
      await w.tap(p.locator('button:has-text("خلصت"), button:has-text("✓")').first());
      return { done: true, note: 'child account: no tasmee — ticks the step (needs an adult to confirm)' };
    }
    await w.tap(p.locator('nav[data-khota-nav] a[aria-label="سمّع"], main a:has-text("سمّع")').first());
    for (let i = 0; i < 6; i++) {
      const nx = p.locator('button:has-text("الآية التالية")').first();
      if (!(await nx.isVisible().catch(() => false)) || !(await nx.isEnabled())) break;
      if (await p.locator('button:has-text("خلص — شوف النتيجة")').first().isVisible().catch(() => false)) break;
      await w.tap(nx);
    }
    await w.tap('button:has-text("خلص — شوف النتيجة")');
    const before = recCount(cid);
    await w.tap('button:text-is("حفظ")'); await p.waitForTimeout(1500);
    return { done: recCount(cid) > before };
  },
  async tomorrow(persona, p, w) {
    if (persona === 'e') return { done: false, note: 'not possible from the child account' };
    if (persona === 'a' || persona === 'b') await w.tap(p.locator('a:has-text("عدّل الهدف")').first());
    else if (persona === 'c') { await w.tap('button[aria-label="القائمة"]'); await w.tap(p.locator('a:has-text("حدد هدف")').first()); }
    else { await w.tap('button[aria-label="القائمة"], a[aria-label="القائمة"]').catch(async () => {}); await w.tap(p.locator('a:has-text("حدد هدف"), a:has-text("عدّل الهدف")').first()); }
    await w.tap(p.locator('button:has-text("سريع")').first());
    await w.tap(p.locator('button:has-text("ابدأ الخطة"), button:has-text("احفظ")').first());
    return { done: true, note: 'no per-day edit: the daily pace of EVERY day changes (nearest equivalent)' };
  },
};

// ------------------------------------------------------------------ AFTER (v2: النهارده · الجدول · المصحف)
const after = {
  async tasmee(persona, p, w) {
    const cid = FX[persona].children[0];
    if (persona === 'c') { await w.tap(p.locator('[data-hero-row] [data-primary]').first()); }
    else { await w.tap('[data-v2-screen="today"] [data-primary]'); }
    await w.tap('[data-v2-screen="listen"] [data-primary]');   // سمعت كفاية — التالي
    await w.tap('[data-v2-screen="memorise"] [data-primary]'); // حفظت — التالي
    if (persona === 'e') { // child account: «سمّع بصوتك» is the only path; the step bar still reaches the result
      await w.tap('[data-v2-screen="recite"] [data-primary]');
    } else {
      await p.locator('[data-v2-screen="recite"] [data-w]').nth(4).click(); w.r.taps++; // one wrong word
      await w.tap('[data-v2-screen="recite"] [data-primary]');   // خلّص التسميع
    }
    const n0 = recCount(cid);
    await w.shot('result');
    await w.tap('[data-v2-screen="result"] [data-primary]');   // تمام، احفظ
    await p.waitForTimeout(2500);
    const saved = recCount(cid) > n0 || persona === 'e';
    return { done: saved, note: persona === 'e' ? 'child account: step marked for the adult (no scored tasmee)' : '' };
  },
  async tomorrow(persona, p, w) {
    if (persona === 'e') return { done: false, note: 'child account: the schedule is read-only (by design)' };
    const cid = FX[persona].children[0];
    const s0 = tomorrowState(cid);
    await w.tap('nav[data-khota-nav] a[data-tab="schedule"]');
    if (persona === 'c') await w.tap(p.locator('[data-kid-chip]').first());
    await w.tap('[data-day-row][data-tomorrow] , [data-day-row][data-future]');
    await w.tap('[data-sheet-plus]');
    await w.tap('[data-sheet-save]');
    await p.waitForTimeout(1500);
    const s1 = tomorrowState(cid);
    return { done: s0 !== s1, note: `${s0} → ${s1}` };
  },
};

const flows = MODE === 'before' ? before : after;
try {
  for (const persona of ['a', 'b', 'c', 'd', 'e']) {
    results[persona] = {};
    for (const flow of ['tasmee', 'tomorrow']) {
      const { ctx, p, errs } = await login(persona);
      const w = walker(p, `${persona}-${flow}`);
      await w.seen(); await w.shot('home');
      let res = { done: false };
      try { res = await flows[flow](persona, p, w); } catch (e) { res = { done: false, note: 'stopped: ' + String(e).split('\n')[0].slice(0, 160) }; }
      await w.shot('end');
      results[persona][flow] = { ...w.r, ...res, ok: res.done, errors: errs.slice(0, 3) };
      console.log(`${persona} ${flow}: ${res.done ? 'DONE' : 'NOT DONE'} · ${w.r.taps} taps · ${w.r.screens.length} screens · choices ${w.r.choices.join('/')}${res.note ? ' · ' + res.note : ''}`);
      await ctx.close();
    }
  }
  fs.writeFileSync(`${EV}usability-${MODE}.json`, JSON.stringify({ at: new Date().toISOString(), mode: MODE, results }, null, 1));
  if (MODE === 'after') {
    for (const persona of ['a', 'b', 'd']) {
      const t = results[persona].tasmee;
      check(`${persona}: tasmee saved in ≤ 6 taps`, t.done && t.taps <= 6, `${t.taps} taps`);
      check(`${persona}: no screen with more than one primary button`, t.primaries.every((x) => x <= 1), t.primaries.join('/'));
      const m = results[persona].tomorrow;
      check(`${persona}: tomorrow's amount changed in ≤ 4 taps`, m.done && m.taps <= 4, `${m.taps} taps · ${m.note}`);
    }
    check('c (teacher): tasmee saved', results.c.tasmee.done, `${results.c.tasmee.taps} taps`);
    check('c (teacher): tomorrow changed', results.c.tomorrow.done, `${results.c.tomorrow.taps} taps`);
    check('e (child): session reaches the end', results.e.tasmee.done, `${results.e.tasmee.taps} taps`);
    const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`);
    process.exitCode = f ? 1 : 0;
  }
} finally {
  art('khota:ux-fixtures purge');
  await b.close();
}
