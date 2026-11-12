// UPDATE-06 W5 «توفير البيانات» on a TEST clone (parent + child, created + removed): a phone on mobile data with Save-Data →
// ON by itself, no warming, 32 kbps audio with one ayah ahead, a recording waits for Wi-Fi (then uploads once), data used shown,
// explicit «مقفول» wins, help pictures on tap.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-06/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const [u, c] = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST توفير', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent');
$c = App\\Models\\Child::create(['name' => 'TEST طفل توفير', 'birth_date' => now()->subYears(9)->toDateString(), 'gender' => 'boy', 'halaqa_id' => null, 'status' => 'active', 'joined_at' => now()->toDateString(), 'prefs' => ['voice_consent' => true]]);
DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => 1], ['halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\\Services\\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--use-file-for-fake-audio-capture=/opt/khota-asr/nas-omit.wav', '--autoplay-policy=no-user-gesture-required'] });
try {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true, permissions: ['microphone'] });
  // a phone on MOBILE DATA with the system «Data Saver» on (Network Information API, as Android Chrome reports it)
  await ctx.addInitScript(() => {
    for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1');
    const c = new EventTarget(); c.saveData = true; c.type = 'cellular'; c.effectiveType = '4g'; c.downlink = 1.5; window.__conn = c;
    Object.defineProperty(Navigator.prototype, 'connection', { get: () => c });
  });
  const reqs = []; ctx.on('request', (r) => reqs.push(r.url()));
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' }); await sleep(2500);
  check('Save-Data → «توفير البيانات» ON by itself', await p.evaluate(() => window.khotaDataSaver() && window.khotaDataSaverState().choice === 'auto'));
  check('… no warming of other screens on mobile data', await p.evaluate(() => !localStorage.getItem('khota-warm-at')));
  await p.click('button[aria-label="القائمة"], button:has-text("☰")').catch(() => {}); await sleep(800);
  const dsTxt = await p.locator('[data-khota-ds]').first().innerText().catch(() => '');
  check('menu: «توفير البيانات — شغال تلقائي» + data used this month', /شغال تلقائي/.test(dsTxt) && /صرف على الجهاز ده حوالي/.test(dsTxt), dsTxt.replace(/\s+/g, ' ').slice(0, 160));
  await p.screenshot({ path: `${EV}w5-data-saver-menu-360.png` });
  const used = await p.evaluate(() => window.khotaUsage()); check('data used is counted (service worker + page)', used > 20000, used + ' bytes');
  // audio: 32 kbps files, only the NEXT ayah fetched ahead
  await p.goto(`${BASE}/app/${c}/mushaf?page=600`, { waitUntil: 'networkidle' }); await sleep(1500);
  reqs.length = 0;
  await p.evaluate((ch) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 112, from: 1, to: 4, child: ch } })), +c); await sleep(5000);
  const au = reqs.filter((u) => /\/audio\/[^/]+\/(low|std)\//.test(u));
  check('audio in data-saver = low quality (32 kbps) files only', au.length > 0 && au.every((u) => /\/low\//.test(u)), au.map((u) => u.split('?')[0].split('/audio/')[1]).join(' '));
  const ahead = await p.evaluate(() => { const S = Alpine.store('player'); return S ? S.i : -1; });
  const nums = au.map((u) => +u.split('?')[0].split('/').pop().replace('.mp3', ''));
  check('prefetch: at most ONE ayah ahead of the one playing', Math.max(...nums) <= Math.max(1, ahead + 1) + 1, `playing index ${ahead}, fetched ayat ${[...new Set(nums)].join(',')}`);
  await p.evaluate(() => { try { Alpine.store('player').close(); } catch (e) {} });
  // recording on mobile data → kept for Wi-Fi
  await p.goto(`${BASE}/app/${c}/tasmee?items=114:1-6:new`, { waitUntil: 'load' }); await sleep(1200);
  await p.click('summary:has-text("سمّع بصوتك")'); await p.click('button:has-text("🎙 ابدأ")'); await sleep(7000); await p.click('button:has-text("⏹ خلصت")');
  await p.waitForSelector('text=هيترفع لوحده أول ما تتصل بـ Wi-Fi', { timeout: 10000 }).catch(() => {});
  check('mobile data + data saver: the recording waits for Wi-Fi', await p.locator('text=هيترفع لوحده أول ما تتصل بـ Wi-Fi').isVisible());
  await p.screenshot({ path: `${EV}w5-voice-wifi-only-360.png` });
  const v0 = +php(`echo 'R:'.DB::table('voice_tasmees')->where('child_id', ${c})->count()."\\n";`);
  check('… nothing uploaded on mobile data', v0 === 0, String(v0));
  await p.evaluate(() => { window.__conn.type = 'wifi'; window.__conn.saveData = false; window.__conn.dispatchEvent(new Event('change')); });
  let v1 = 0; for (let i = 0; i < 40 && !v1; i++) { await sleep(1000); v1 = +php(`echo 'R:'.DB::table('voice_tasmees')->where('child_id', ${c})->count()."\\n";`); }
  check('Wi-Fi → it uploads by itself (once)', v1 === 1, String(v1));
  // explicit choice wins
  await p.evaluate(() => window.khotaDataSaverSet(false));
  await p.evaluate(() => { window.__conn.type = 'cellular'; window.__conn.saveData = true; });
  check('«مقفول» wins over Save-Data', await p.evaluate(() => !window.khotaDataSaver()));
  await p.evaluate(() => window.khotaDataSaverSet('auto'));
  await p.goto(`${BASE}/help?screen=mushaf`, { waitUntil: 'load' }).catch(() => {}); await sleep(800);
  const help = await p.evaluate(() => ({ img: document.querySelectorAll('main img[src*="/img/help/"]').length, btn: !!([...document.querySelectorAll('button')].find((x) => x.textContent.includes('اعرض صورة الشاشة'))) }));
  check('help picture: on tap only', help.img === 0 && help.btn, JSON.stringify(help));
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(${c}); if ($c) { foreach (App\\Models\\VoiceTasmee::where('child_id', $c->id)->get() as $v) { Illuminate\\Support\\Facades\\Storage::disk('local')->delete($v->audio_path); $v->delete(); } DB::table('plan_marks')->where('child_id', $c->id)->delete(); DB::table('sync_events')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, ${u}); }
DB::table('notifications')->where('notifiable_id', ${u})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${u})->delete(); DB::table('sessions')->where('user_id', ${u})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${u})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
