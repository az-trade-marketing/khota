// AUDIO.md §8 acceptance: play a surah → ayah highlight follows; word underline within ±150 ms on 20 sampled words.
import fs from 'node:fs';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const line = fs.readFileSync(new URL('../ACCOUNTS-STAGING.txt', import.meta.url), 'utf8').split('\n').find((l) => l.includes('role: parent') && l.includes('أحمد'));
const [, login, pw] = line.match(/login: (\S+) \| password: (\S+)/);
const surah = +(process.argv[2] || 67);
const b = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const ctx = await b.newContext({ viewport: { width: 390, height: 844 } }); const p = await ctx.newPage();
const errs = []; p.on('pageerror', (e) => errs.push(String(e))); p.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
await p.goto('https://test.khota.app/login'); await p.fill('input[name=login]', login); await p.fill('input[name=password]', pw);
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
await p.goto(`https://test.khota.app/app/1/mushaf?surah=${surah}&mode=surah`, { waitUntil: 'networkidle' });
const man = await p.evaluate(async (s) => (await fetch(`/audio-manifest/${s}?child=1&reciter=afasy`)).json(), surah);
// a reciter WITH word timings (the account's saved reciter may be one without — then nothing can be sampled)
await p.evaluate((s) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: s, child: 1, reciter: 'afasy' } })), surah);
await p.waitForFunction(() => window.khotaAudio && !window.khotaAudio.paused && window.khotaAudio.currentTime > 0.3, null, { timeout: 20000 });
const samples = []; const ayahsSeen = new Set();
for (let i = 0; i < 120 && samples.length < 20; i++) {
  await p.waitForTimeout(1300);
  const st = await p.evaluate(() => { const a = window.khotaAudio; const w = document.querySelector('.khota-word'); const k = document.querySelector('.khota-playing');
    return { t: a.currentTime * 1000, src: a.dataset.src, word: w ? w.textContent : null, k: k ? k.dataset.k : null, paused: a.paused }; });
  if (!st.k) continue;
  const ayah = +st.k.split(':')[1]; ayahsSeen.add(ayah);
  const item = man.items.find((x) => x.a === ayah);
  if (!item || !item.t || !st.word) continue;
  const text = await p.evaluate((k) => { const el = document.querySelector(`[data-k="${k}"] [data-t]`); return el ? el.textContent : ''; }, st.k);
  // words whose timing window is within ±150 ms of the sampled time
  // only instants where a timed word is expected (not the reciter's prolongation after the last timed word)
  if (!item.t.some((w) => st.t >= w[1] && st.t < w[2])) continue;
  const near = item.t.filter((w) => st.t >= w[1] - 150 && st.t <= w[2] + 150).map((w) => text.slice(w[3], w[4]));
  samples.push({ ayah, t: Math.round(st.t), word: st.word, ok: near.includes(st.word), srcMatches: (st.src || '').includes(`/${String(ayah)}.mp3`) });
}
await p.screenshot({ path: 'docs/evidence/phase-5/audio-sync-390.png' });
const okN = samples.filter((s) => s.ok).length;
console.log(JSON.stringify({ reciter: man.reciter.slug, ayahsSeen: [...ayahsSeen], samples: samples.length, withinWindow: okN, misses: samples.filter((s) => !s.ok), errors: errs }));
await b.close();
process.exit(samples.length >= 20 && okN === samples.length ? 0 : 1);
