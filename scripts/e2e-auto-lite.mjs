// UPDATE-06 W4: «وضع خفيف» turns itself on for a weak / saving device (deviceMemory ≤ 2, Save-Data, reduce-motion) — unless
// the user chose. Public Mushaf (guest) + parent account (explicit choice wins).
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname; const EV = ROOT + 'docs/evidence/update-06/';
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium' });
async function lite({ mem, saveData, reduce, ls, path = '/mushaf/50', shot }) {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, reducedMotion: reduce ? 'reduce' : 'no-preference' });
  await ctx.addInitScript(([mem, saveData, ls]) => {
    if (mem) Object.defineProperty(Navigator.prototype, 'deviceMemory', { get: () => mem });
    if (saveData) Object.defineProperty(Navigator.prototype, 'connection', { get: () => ({ saveData: true, effectiveType: '3g', addEventListener() {} }) });
    if (ls !== undefined) localStorage.setItem('khota-lite', ls);
  }, [mem, saveData, ls]);
  const p = await ctx.newPage(); await p.goto(BASE + path, { waitUntil: 'load' }); await p.waitForTimeout(800);
  const r = await p.evaluate(() => ({ lite: document.documentElement.dataset.lite, auto: document.documentElement.dataset.liteAuto || '', rich: document.documentElement.classList.contains('fx-rich') }));
  if (shot) await p.screenshot({ path: EV + shot });
  await ctx.close(); return r;
}
let r = await lite({ mem: 8 }); check('8 GB phone → normal', r.lite === '0' && !r.auto, JSON.stringify(r));
r = await lite({ mem: 2, shot: 'w4-auto-lite-public-360.png' }); check('2 GB phone → lite ON by itself', r.lite === '1' && r.auto === '1', JSON.stringify(r));
r = await lite({ mem: 8, saveData: true }); check('Save-Data → lite ON', r.lite === '1' && r.auto === '1', JSON.stringify(r));
r = await lite({ mem: 8, reduce: true }); check('reduce-motion → lite ON', r.lite === '1', JSON.stringify(r));
r = await lite({ mem: 1, ls: '0' }); check('user turned it off → stays off on a weak phone', r.lite === '0' && !r.auto, JSON.stringify(r));
r = await lite({ mem: 8, ls: '1' }); check('user turned it on → on', r.lite === '1' && !r.auto, JSON.stringify(r));
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
