// UPDATE-04 W2 proof: during playback the CURRENT WORD turns gold — 3 consecutive words in order, for 2 reciters,
// in page mode (size ص) and in «قراءة متصلة» (size ك). Frames: docs/evidence/update-04/w2-word-{reciter}-{mode}-{n}.png
// Also runs once with the account's «الوضع الخفيف» ON (the root cause: lite used to switch word highlighting off).
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-04/';
const line = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const tinker = (php) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: php }).toString().trim().split('\n').pop();
const uid = tinker('echo App\\Models\\User::withoutGlobalScopes()->where("mobile", "' + login.replace(/\D/g, '') + '")->value("id") ?? App\\Models\\User::withoutGlobalScopes()->where("name", "like", "أحمد%")->value("id");');
const liteWas = tinker(`echo json_encode(App\\Models\\User::withoutGlobalScopes()->find(${uid})->pref('lite'));`);
const setLite = (v) => tinker(`App\\Models\\User::withoutGlobalScopes()->find(${uid})->setPref('lite', ${v}); echo 'ok';`);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
try {
  for (const lite of [false, true]) {
    setLite(lite ? 'true' : 'false');
    for (const rec of lite ? ['afasy'] : ['afasy', 'husary']) for (const [mode, z] of lite ? [['page', 0]] : [['page', 0], ['flow', 2]]) {
      const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true });
      await ctx.addInitScript((z) => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-mz', String(z)); localStorage.setItem('khota-flow-hint', '1'); }, z);
      const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
      await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
      await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
      await p.goto(`${BASE}/app/1/mushaf?surah=19&ayah=16`, { waitUntil: 'networkidle' });
      await p.evaluate((rec) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 19, from: 16, to: 18, child: 1, reciter: rec } })), rec);
      const seen = [];
      for (let t = 0; t < 120 && seen.length < 3; t++) {
        await p.waitForTimeout(60);
        const w = await p.evaluate(() => { const el = document.querySelector('.khota-word'); if (!el) return null; const host = el.parentElement; const before = host.textContent.slice(0, host.textContent.indexOf(el.textContent)); return { text: el.textContent, pos: before.length, k: host.closest('[data-k]').dataset.k }; });
        if (w && (!seen.length || seen[seen.length - 1].text !== w.text || seen[seen.length - 1].k !== w.k)) {
          seen.push(w);
          const tag = `${rec}-${mode}${lite ? '-lite' : ''}-${seen.length}`;
          const box = await p.locator(`[data-k="${w.k}"]`).boundingBox();
          await p.screenshot({ path: `${EV}w2-word-${tag}.png`, clip: { x: 0, y: Math.max(0, box.y - 40), width: 412, height: Math.min(360, box.height + 80) } });
        }
      }
      const ordered = seen.length === 3 && seen.every((w, i) => !i || w.k !== seen[i - 1].k || w.pos > seen[i - 1].pos);
      check(`${rec} · ${mode}${lite ? ' · الوضع الخفيف' : ''}: 3 consecutive words gold in order`, ordered, seen.map((w) => w.text).join(' → '));
      check(`${rec} · ${mode}${lite ? ' · lite' : ''}: no JS errors`, errs.length === 0, errs[0] || '');
      await ctx.close();
    }
  }
} finally {
  setLite(liteWas === 'null' ? 'null' : liteWas);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
