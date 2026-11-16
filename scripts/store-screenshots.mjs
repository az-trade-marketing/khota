// UPDATE-08 W8: store screenshots from STAGING (demo «دار النور» data — no real families). Arabic UI, light theme.
// Play: 8 phone (1080×1920) + 2 tablet (1600×2560). Apple: 6.7" (1290×2796), 5.5" (1242×2208), iPad 12.9" (2048×2732).
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const OUT = ROOT + 'docs/store/screenshots/';
const [, login, pw] = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => /role: parent.*أحمد/.test(l)).match(/login: (\S+) \| password: (\S+)/);
const tok = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: `echo 'R:'.App\\Services\\Kid\\KidAccount::token(App\\Models\\Child::withoutGlobalScopes()->find(1))."\\n";` }).toString().split('\n').find((l) => l.startsWith('R:')).slice(2);
const adult = [['01-plan', '/app/1/plan'], ['02-map', '/app/1'], ['03-mushaf', '/app/1/mushaf?surah=18&ayah=1'], ['04-listen', '/app/1/mushaf?surah=67&ayah=1&to=5&play=1&each=3'],
  ['05-tasmee', '/app/1/tasmee'], ['06-eval', '/app/1/evaluation']];
const kid = [['07-kid-garden', '/kid/home/garden'], ['08-kid-plan', '/kid/home/plan']];
const sets = { 'play-phone': [360, 640, 3, [...adult, ...kid]], 'play-tablet': [800, 1280, 2, [['01-mushaf', '/app/1/mushaf?surah=36&ayah=1'], ['02-plan', '/app/1/plan']]],
  'ios-6.7': [430, 932, 3, [...adult, ...kid]], 'ios-5.5': [414, 736, 3, [...adult, ...kid]], 'ios-ipad-12.9': [1024, 1366, 2, [['01-mushaf', '/app/1/mushaf?surah=36&ayah=1'], ['02-plan', '/app/1/plan'], ['03-map', '/app/1']]] };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
let n = 0;
try {
  for (const [set, [w, h, dpr, shots]] of Object.entries(sets)) {
    fs.mkdirSync(OUT + set, { recursive: true });
    const mk = async () => { const c = await b.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: dpr, isMobile: w < 900, hasTouch: true });
      await c.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); sessionStorage.setItem('khota-pack-later', '1'); localStorage.setItem('khota-flow-hint', '1'); localStorage.setItem('khota-mz', '0'); });
      await c.addCookies([{ name: 'khota_theme', value: 'light', url: BASE }]); return c; };
    const a = await mk(); const p = await a.newPage();
    await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    const k = await mk(); const q = await k.newPage(); await q.goto(`${BASE}/kid/q/${tok}`, { waitUntil: 'networkidle' });
    for (const [name, url] of shots) {
      const pg = url.startsWith('/kid') ? q : p;
      await pg.goto(BASE + url, { waitUntil: 'networkidle' }); await pg.waitForTimeout(url.includes('play=1') ? 3500 : 1200);
      if (url.includes('play=1')) { await pg.keyboard.press('Escape'); await pg.locator('button[aria-label="اقفل"], button[aria-label="إغلاق"]').first().click({ timeout: 1500 }).catch(() => {}); await pg.waitForTimeout(800); } // the Mushaf + mini player, not the sheet
      await pg.screenshot({ path: `${OUT}${set}/${name}.png` }); n++;
    }
    await a.close(); await k.close();
  }
} finally { await b.close(); }
console.log('shots', n);
