// UPDATE-08 W9 proof (live): the CHILD records «سمّع بصوتك» with NO internet → kept on the device → uploaded when back online →
// filed under the responsible adult as «محتاج مراجعة» (by_child, no recitation yet) → the adult opens it and approves a score →
// only then a recitation exists. Fake microphone (Chromium). Demo child #1 (QR from W4); its consent flag is restored after.
import fs from 'node:fs';
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const [, plogin, ppw] = fs.readFileSync(ROOT + 'ACCOUNTS-STAGING.txt', 'utf8').split('\n').find((l) => /role: parent.*أحمد/.test(l)).match(/login: (\S+) \| password: (\S+)/);
const php = (code) => execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString().split('\n').find((l) => l.startsWith('R:'))?.slice(2) ?? '';
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const startId = +php(`echo 'R:'.(int) App\\Models\\VoiceTasmee::max('id')."\\n";`);
const consentWas = php(`echo 'R:'.json_encode(App\\Models\\Child::withoutGlobalScopes()->find(1)->prefs['voice_consent'] ?? null)."\\n";`);
php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(1); $c->forceFill(['prefs' => array_merge($c->prefs ?? [], ['voice_consent' => true])])->saveQuietly(); echo "R:ok\\n";`);
const tok = php(`echo 'R:'.App\\Services\\Kid\\KidAccount::token(App\\Models\\Child::withoutGlobalScopes()->find(1))."\\n";`);
const b = await chromium.launch({ channel: 'chromium', args: ['--use-fake-device-for-media-stream', '--use-fake-ui-for-media-stream'] });
const errs = []; let vid = 0;
try {
  const kctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true, permissions: ['microphone'] });
  await kctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const k = await kctx.newPage(); k.on('pageerror', (e) => errs.push(String(e)));
  await k.goto(`${BASE}/kid/q/${tok}`, { waitUntil: 'networkidle' });
  await k.goto(`${BASE}/kid/home/voice`, { waitUntil: 'networkidle' });
  check('child voice page: ready to record', await k.locator('button:has-text("ابدأ")').isVisible());
  await kctx.setOffline(true);
  await k.click('button:has-text("ابدأ")'); await k.waitForTimeout(4000);
  await k.click('button:has-text("خلصت")');
  await k.waitForSelector('text=اتحفظ على الجهاز', { timeout: 10000 }).catch(() => {});
  check('offline → kept on the device', await k.locator('text=اتحفظ على الجهاز').isVisible());
  check('nothing on the server yet', php(`echo 'R:'.App\\Models\\VoiceTasmee::where('id', '>', ${startId})->count()."\\n";`) === '0');
  await kctx.setOffline(false); await k.evaluate(() => window.dispatchEvent(new Event('online')));
  for (let i = 0; i < 30 && !vid; i++) { await k.waitForTimeout(1000); vid = +php(`echo 'R:'.(int) App\\Models\\VoiceTasmee::where('id', '>', ${startId})->where('child_id', 1)->value('id')."\\n";`); }
  check('back online → uploaded', vid > 0, `voice #${vid}`);
  let st = ''; for (let i = 0; i < 90; i++) { st = php(`echo 'R:'.App\\Models\\VoiceTasmee::find(${vid || 0})?->status."\\n";`); if (['needs_review', 'failed'].includes(st)) break; await k.waitForTimeout(2000); }
  const row = JSON.parse(php(`$v = App\\Models\\VoiceTasmee::find(${vid || 0}); echo 'R:'.json_encode(['by_child' => $v?->by_child, 'user' => $v?->user_id, 'recs' => $v?->recitation_ids])."\\n";`) || '{}');
  check('filed as «محتاج مراجعة» under the adult, by the child, no recitation yet', st === 'needs_review' && row.by_child === true && !row.recs, `${st} ${JSON.stringify(row)}`);
  // the adult reviews later
  const actx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true }); await actx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); });
  const a = await actx.newPage(); a.on('pageerror', (e) => errs.push(String(e)));
  await a.goto(`${BASE}/login`); await a.fill('#login', plogin); await a.fill('#password', ppw); await Promise.all([a.waitForNavigation(), a.click('button[type=submit]')]);
  const r = await a.request.post(`${BASE}/app/1/voice/${vid}/review`, { headers: { 'X-CSRF-TOKEN': await a.evaluate(() => document.querySelector('meta[name=csrf-token]').content), Accept: 'application/json' }, data: { final: 9 } });
  check('the adult approves a score', r.ok(), String(r.status()));
  const recs = php(`echo 'R:'.count(App\\Models\\VoiceTasmee::find(${vid || 0})?->recitation_ids ?? [])."\\n";`);
  check('only now a recitation exists', +recs > 0, recs);
  await k.goto(`${BASE}/kid/home/voice`, { waitUntil: 'networkidle' });
  check('the child sees «اتسمع ✓» (never a score)', await k.locator('text=اتسمع ✓').count() > 0);
  check('no page errors', errs.length === 0, errs.slice(0, 2).join(' | '));
} finally {
  // the reviewed recitation stays as demo history on the demo child (like e2e-tasmee); its audio is pruned by the retention job
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(1); $p = $c->prefs ?? []; if (${consentWas} === null) unset($p['voice_consent']); else $p['voice_consent'] = ${consentWas}; $c->forceFill(['prefs' => $p])->saveQuietly(); echo "R:ok\\n";`);
  await b.close();
}
console.log(`${out.filter(Boolean).length}/${out.length} PASS`); process.exit(out.every(Boolean) ? 0 : 1);
