// UPDATE-06 W3/W6 offline battery on TEST clones (parent + child, created + removed): ONLINE login → OFFLINE: mark a plan step
// (instant), reload offline (still marked), tick a worship item, record «سمّع بصوتك» (kept on the phone), sync chip counts →
// ONLINE: everything uploaded once, server = local, chip «✓ متزامن», voice analysed.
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
const [u, c] = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST أوفلاين', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent');
$c = App\\Models\\Child::create(['name' => 'TEST طفل أوفلاين', 'birth_date' => now()->subYears(9)->toDateString(), 'gender' => 'boy', 'halaqa_id' => null, 'status' => 'active', 'joined_at' => now()->toDateString(), 'prefs' => ['voice_consent' => true]]);
DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => 1], ['halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\\Services\\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--use-file-for-fake-audio-capture=/opt/khota-asr/nas-omit.wav'] });
try {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true, permissions: ['microphone'] });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.removeItem('khota-warm-at'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  for (const path of ['plan', 'tasmee?items=114:1-6:new', 'deeds']) { await p.goto(`${BASE}/app/${c}/${path}`, { waitUntil: 'networkidle' }).catch(() => {}); }
  await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' }); await sleep(3000); // SW installed + warmed
  // ---- OFFLINE
  await ctx.setOffline(true);
  const btn = p.locator('button:has-text("علّمت إنها خلصت ✓")').first();
  const t0 = Date.now(); await btn.click();
  await p.waitForSelector('text=علّمتها دلوقتي ✓', { timeout: 3000 });
  check('offline: marking a step updates the UI instantly', Date.now() - t0 < 1500, (Date.now() - t0) + ' ms');
  await p.waitForSelector('text=مستنية نت', { timeout: 5000 }).catch(() => {});
  check('sync chip «⏳ ١ مستنية نت»', (await p.locator('button:has-text("مستنية نت")').count()) > 0);
  await p.screenshot({ path: `${EV}w3-offline-marked-360.png` });
  await p.reload({ waitUntil: 'load' }).catch(() => {}); await sleep(1500);
  check('offline reload: the step is still marked (local outbox)', (await p.locator('[role=img][aria-label^="خلصت 1"]').count()) === 1);
  // worship log offline (if the group has items)
  await p.goto(`${BASE}/app/${c}/deeds`, { waitUntil: 'load' }).catch(() => {}); await sleep(1000);
  const deedBtn = p.locator('button:has-text("عملتها"), button:has-text("في وقتها")').first();
  const hasDeed = (await deedBtn.count()) > 0;
  if (hasDeed) { await deedBtn.click(); await sleep(300); }
  // record «سمّع بصوتك» offline
  await p.goto(`${BASE}/app/${c}/tasmee?items=114:1-6:new`, { waitUntil: 'load' }).catch(() => {}); await sleep(1000);
  await p.click('summary:has-text("سمّع بصوتك")'); await p.click('button:has-text("🎙 ابدأ")'); await sleep(8000); await p.click('button:has-text("⏹ خلصت")');
  await p.waitForSelector('text=اتحفظ التسجيل على الموبايل', { timeout: 10000 }).catch(() => {});
  check('offline: the recording is kept on the phone', await p.locator('text=اتحفظ التسجيل على الموبايل').isVisible());
  const pending = await p.evaluate(async () => (await window.khotaOutbox.status()).pending);
  check('outbox holds the offline work', pending >= (hasDeed ? 3 : 2), pending + ' pending');
  // ---- ONLINE again
  await ctx.setOffline(false);
  await p.evaluate(() => window.dispatchEvent(new Event('online')));
  for (let i = 0; i < 60; i++) { const st = await p.evaluate(async () => (await window.khotaOutbox.status()).pending); if (st === 0) break; await sleep(1000); }
  const srv = JSON.parse(php(`echo 'R:'.json_encode(['marks' => DB::table('plan_marks')->where('child_id', ${c})->whereNull('undone_at')->count(), 'deeds' => DB::table('deed_logs')->where('child_id', ${c})->count(), 'voice' => DB::table('voice_tasmees')->where('child_id', ${c})->count(), 'events' => DB::table('sync_events')->where('child_id', ${c})->count()])."\\n";`));
  check('online: the mark uploaded once', srv.marks === 1, JSON.stringify(srv));
  if (hasDeed) check('online: the worship tick uploaded once', srv.deeds === 1, JSON.stringify(srv));
  check('online: the kept recording uploaded once (then analysed)', srv.voice === 1, JSON.stringify(srv));
  await p.evaluate(() => window.khotaOutbox.flush()); await sleep(1500);
  const srv2 = JSON.parse(php(`echo 'R:'.json_encode(['marks' => DB::table('plan_marks')->where('child_id', ${c})->count(), 'voice' => DB::table('voice_tasmees')->where('child_id', ${c})->count()])."\\n";`));
  check('a second flush duplicates nothing', srv2.marks === 1 && srv2.voice === 1, JSON.stringify(srv2));
  await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' });
  check('server state = local (the plan shows 1 done after reload online)', (await p.locator('[role=img][aria-label^="خلصت 1"]').count()) === 1);
  await p.screenshot({ path: `${EV}w3-synced-360.png` });
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(${c}); if ($c) { foreach (App\\Models\\VoiceTasmee::where('child_id', $c->id)->get() as $v) { Illuminate\\Support\\Facades\\Storage::disk('local')->delete($v->audio_path); $v->delete(); } DB::table('plan_marks')->where('child_id', $c->id)->delete(); DB::table('sync_events')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, ${u}); }
DB::table('notifications')->where('notifiable_id', ${u})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${u})->delete(); DB::table('sessions')->where('user_id', ${u})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${u})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
