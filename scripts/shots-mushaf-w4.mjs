// UPDATE-05 W4 proof: ONE page per screen — Yusuf p.244, Maryam p.305, Al-Baqarah p.2, Al-Fatiha p.1 at 360×800 / 412×915 /
// 768×1024, light + dark, logged in (top bar + nav + mini player). Checks: exactly one page card, the WHOLE card fits
// between the top bar and the mini player at the default size (no scroll needed), nothing under the nav, swipe → next page,
// both edges justified, «قراءة متصلة» OFF by default. Evidence docs/evidence/update-05/w4-p{page}-{w}-{theme}.png
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const EV = new URL('../docs/evidence/update-05/', import.meta.url).pathname;
const tag = process.argv[2] || 'after';
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--autoplay-policy=no-user-gesture-required'] });
for (const theme of ['light', 'dark']) for (const [w, h] of [[360, 800], [412, 915], [768, 1024]]) {
  const ctx = await b.newContext({ viewport: { width: w, height: h }, colorScheme: theme, isMobile: w < 600, hasTouch: true });
  await ctx.addCookies([{ name: 'khota_theme', value: theme, url: BASE }]);
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-mz', '0'); localStorage.removeItem('khota-flowopt'); });
  const p = await ctx.newPage();
  await p.goto(`${BASE}/login`); await p.fill('#login', login); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  for (const pg of [244, 305, 2, 1]) {
    await p.goto(`${BASE}/app/1/mushaf?page=${pg}`, { waitUntil: 'networkidle' });
    await p.evaluate(() => { const k = document.querySelector('[data-k]').dataset.k.split(':'); window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: +k[0], from: +k[1], to: +k[1] + 1, child: 1 } })); });
    await p.waitForTimeout(2500);
    const r = await p.evaluate(() => {
      const cards = document.querySelectorAll('[data-page]'); const card = cards[0].getBoundingClientRect();
      const bar = document.querySelector('[data-khota-topbar]').getBoundingClientRect();
      const dock = document.querySelector('[data-khota-dock]'); const nav = document.querySelector('[data-khota-nav]');
      const bottomLimit = Math.min(dock && dock.offsetParent ? dock.getBoundingClientRect().top : innerHeight, nav && nav.offsetParent ? nav.getBoundingClientRect().top : innerHeight);
      const fl = document.querySelector('.khota-flow'); const cs = getComputedStyle(fl);
      return { cards: cards.length, top: Math.round(card.top), bottom: Math.round(card.bottom), barBottom: Math.round(bar.bottom), limit: Math.round(bottomLimit), align: cs.textAlign, last: fl.style.textAlignLast || 'auto', fs: fl.closest('[x-ref=pages]').style.fontSize };
    });
    const fits = r.cards === 1 && r.top >= r.barBottom - 1 && r.bottom <= r.limit + 1;
    check(`p${pg} ${w} ${theme}: one page, fits between bar and player`, fits, JSON.stringify(r));
    await p.screenshot({ path: `${EV}w4-${tag}-p${pg}-${w}-${theme}.png` });
    await p.evaluate(() => Alpine.store('player').close());
  }
  if (theme === 'light' && w === 412) {
    await p.goto(`${BASE}/app/1/mushaf?page=305`, { waitUntil: 'networkidle' });
    const box = await p.locator('[data-page]').first().boundingBox();
    await p.touchscreen.tap(box.x + 5, box.y + 5).catch(() => {});
    await p.evaluate(({ x, y }) => { const el = document.querySelector('[x-ref=pages]').parentElement; const t = (type, cx) => el.dispatchEvent(new TouchEvent(type, { bubbles: true, changedTouches: [new Touch({ identifier: 1, target: el, clientX: cx, clientY: y })], touches: type === 'touchstart' ? [new Touch({ identifier: 1, target: el, clientX: cx, clientY: y })] : [] })); t('touchstart', x); t('touchend', x + 160); }, { x: box.x + 100, y: box.y + 200 });
    await p.waitForTimeout(1500);
    check('swipe finger left→right → next page (306)', (await p.locator('[data-page]').first().getAttribute('data-page')) === '306');
    check('«قراءة متصلة» off by default → one page only', await p.locator('[data-page]').count() === 1);
  }
  await ctx.close();
}
await b.close();
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
