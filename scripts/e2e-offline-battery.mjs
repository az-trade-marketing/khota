// UPDATE-06 W6 OFFLINE BATTERY on TEST clones (parent + child, created + removed): log in ONLINE → airplane mode → every daily
// flow (mark a plan step, worship, manual tasmee, «سمّع بصوتك», Mushaf flip, play a downloaded surah) → back ONLINE: everything
// synced once, server = local, no duplicates.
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
const [u, c] = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST بطارية', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent');
$c = App\\Models\\Child::create(['name' => 'TEST طفل بطارية', 'birth_date' => now()->subYears(9)->toDateString(), 'gender' => 'boy', 'halaqa_id' => null, 'status' => 'active', 'joined_at' => now()->toDateString(), 'prefs' => ['voice_consent' => true]]);
DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => 1], ['halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\\Services\\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--use-file-for-fake-audio-capture=/opt/khota-asr/nas-omit.wav', '--autoplay-policy=no-user-gesture-required'] });
const q = (sql) => JSON.parse(php(`echo 'R:'.json_encode(${sql})."\\n";`));
try {
  const ctx = await b.newContext({ viewport: { width: 360, height: 800 }, isMobile: true, hasTouch: true, permissions: ['microphone'] });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.removeItem('khota-warm-at'); });
  const net = []; ctx.on('request', (r) => net.push(r.url()));
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  const T = `${BASE}/app/${c}/tasmee?surah=113&from=1&to=5&kind=near_review`, V = `${BASE}/app/${c}/tasmee?items=114:1-6:new`, M = `${BASE}/app/${c}/mushaf?page=600`;
  // ---- ONLINE: log in, open the daily screens once, download one surah for listening
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  for (const u of [`${BASE}/app/${c}/plan`, T, V, `${BASE}/app/${c}/deeds`, M]) { await p.goto(u, { waitUntil: 'networkidle' }).catch(() => {}); }
  await sleep(2500); // Mushaf: next page prefetched + kept
  await p.evaluate(() => [...document.querySelectorAll('button')].filter((x) => x.textContent.includes('الصفحة الجاية')).pop().click()); await sleep(2500); // 601, neighbours kept
  await p.goto(M, { waitUntil: 'networkidle' }); await sleep(1000);
  const dl = await p.evaluate((ch) => window.khotaOffline.downloadSurah(112, ch), +c);
  check('online: surah 112 downloaded for listening', dl === 4, String(dl));
  await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' }); await sleep(3000);
  // ---- OFFLINE (airplane)
  await ctx.setOffline(true); net.length = 0;
  // 1 plan step
  const t0 = Date.now(); await p.locator('button:has-text("علّمت إنها خلصت ✓")').first().click();
  await p.waitForSelector('text=علّمتها دلوقتي ✓', { timeout: 3000 }).catch(() => {});
  check('offline: mark a plan step (instant)', Date.now() - t0 < 1500 && await p.locator('text=علّمتها دلوقتي ✓').count() > 0, (Date.now() - t0) + ' ms');
  // 2 worship
  await p.goto(`${BASE}/app/${c}/deeds`, { waitUntil: 'load' }).catch(() => {}); await sleep(1000);
  const deedBtn = p.locator('button:has-text("عملتها"), button:has-text("في وقتها")').first(); const hasDeed = (await deedBtn.count()) > 0;
  if (hasDeed) { await deedBtn.click(); await sleep(300); }
  check('offline: worship screen opens' + (hasDeed ? ' + tick' : ' (no items in this group)'), (await p.locator('body').innerText()).length > 50);
  // 3 manual tasmee
  await p.goto(T, { waitUntil: 'load' }).catch(() => {}); await sleep(1200);
  const go = p.locator('button:has-text("يلا نسمّع")'); if (await go.isVisible().catch(() => false)) await go.click();
  const hint = p.locator('button:has-text("فهمت")'); if (await hint.isVisible().catch(() => false)) await hint.click();
  await p.locator('div.font-quran button:visible').nth(1).click({ force: true }); await p.locator('button:visible:has-text("نسيان")').first().click({ force: true });
  for (let i = 0; i < 8 && !(await p.locator('button:visible:has-text("خلص — شوف النتيجة")').count()); i++) { await p.locator('button:visible:has-text("الآية التالية")').first().click({ force: true }); await sleep(250); }
  await p.locator('button:visible:has-text("خلص — شوف النتيجة")').first().click({ force: true }); await sleep(400);
  await p.click('button[x-on\\:click="save()"]'); await sleep(800);
  check('offline: manual tasmee saved on the phone', await p.locator('text=التسميع اتحفظ على الموبايل').isVisible().catch(() => false));
  // 4 record
  await p.goto(V, { waitUntil: 'load' }).catch(() => {}); await sleep(1000);
  await p.click('summary:has-text("سمّع بصوتك")'); await p.click('button:has-text("🎙 ابدأ")'); await sleep(7000); await p.click('button:has-text("⏹ خلصت")');
  await p.waitForSelector('text=اتحفظ التسجيل على الموبايل', { timeout: 10000 }).catch(() => {});
  check('offline: «سمّع بصوتك» recording kept on the phone', await p.locator('text=اتحفظ التسجيل على الموبايل').isVisible());
  // 5 Mushaf flip (pages kept on the phone)
  await p.goto(M, { waitUntil: 'load' }).catch(() => {}); await sleep(1500);
  const pg = () => p.evaluate(() => +(document.querySelector('[data-page]') || { dataset: {} }).dataset.page);
  const p0 = await pg();
  await p.evaluate(() => [...document.querySelectorAll('button')].filter((x) => x.textContent.includes('الصفحة الجاية')).pop().click()); await sleep(800);
  const p1 = await pg();
  await p.evaluate(() => [...document.querySelectorAll('button')].filter((x) => x.textContent.includes('الصفحة اللي فاتت')).pop().click()); await sleep(800);
  check('offline: Mushaf opens and flips forward + back', p0 === 600 && p1 === 601 && (await pg()) === 600, `${p0} → ${p1} → ${await pg()}`);
  await p.screenshot({ path: `${EV}w6-offline-mushaf-flip-360.png` });
  // 6 play the downloaded surah
  await p.evaluate((ch) => window.dispatchEvent(new CustomEvent('khota-play', { detail: { surah: 112, from: 1, to: 4, child: ch } })), +c); await sleep(6000);
  const pl = await p.evaluate(() => { const S = Alpine.store('player'); return { on: S.on, err: S.err, failed: S.failed, i: S.i, played: (window.khotaPlayLog || []).length }; });
  check('offline: the downloaded surah plays (manifest + audio from the phone)', pl.on && !pl.failed && !pl.err && pl.played > 0, JSON.stringify(pl));
  await p.evaluate(() => { try { Alpine.store('player').close(); } catch (e) {} });
  const pending = await p.evaluate(async () => (await window.khotaOutbox.status()).pending);
  check('outbox holds the offline work', pending >= (hasDeed ? 4 : 3), pending + ' pending');
  // ---- ONLINE again
  await ctx.setOffline(false);
  await p.evaluate(() => window.dispatchEvent(new Event('online')));
  for (let i = 0; i < 60; i++) { const st = await p.evaluate(async () => (await window.khotaOutbox.status()).pending); if (st === 0) break; await sleep(1000); }
  const srv = q(`['marks' => DB::table('plan_marks')->where('child_id', ${c})->whereNull('undone_at')->count(), 'deeds' => DB::table('deed_logs')->where('child_id', ${c})->count(), 'rec' => DB::table('recitations')->where('child_id', ${c})->where('surah_no', 113)->count(), 'voice' => DB::table('voice_tasmees')->where('child_id', ${c})->count()]`);
  check('online: everything uploaded once (mark, tasmee, recording' + (hasDeed ? ', worship' : '') + ')', srv.marks === 1 && srv.rec === 1 && srv.voice === 1 && (!hasDeed || srv.deeds === 1), JSON.stringify(srv));
  await p.evaluate(() => window.khotaOutbox.flush()); await sleep(1500); await p.reload({ waitUntil: 'networkidle' }); await sleep(1500);
  const srv2 = q(`['marks' => DB::table('plan_marks')->where('child_id', ${c})->count(), 'rec' => DB::table('recitations')->where('child_id', ${c})->where('surah_no', 113)->count(), 'voice' => DB::table('voice_tasmees')->where('child_id', ${c})->count(), 'deeds' => DB::table('deed_logs')->where('child_id', ${c})->count()]`);
  check('no duplicates after another flush + reload', srv2.marks === 1 && srv2.rec === 1 && srv2.voice === 1 && srv2.deeds === srv.deeds, JSON.stringify(srv2));
  await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' });
  check('server state = local (plan shows the step done after an online reload)', (await p.locator('[role=img][aria-label^="خلصت 1"]').count()) === 1);
  const tm = q(`DB::table('recitations')->where('child_id', ${c})->where('surah_no', 113)->value('auto_score')`);
  check('the offline tasmee kept its score (1 × نسيان → 9)', +tm === 9, String(tm));
  await p.screenshot({ path: `${EV}w6-synced-plan-360.png` });
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(${c}); if ($c) { foreach (App\\Models\\VoiceTasmee::where('child_id', $c->id)->get() as $v) { Illuminate\\Support\\Facades\\Storage::disk('local')->delete($v->audio_path); $v->delete(); } DB::table('recitation_errors')->whereIn('recitation_id', DB::table('recitations')->where('child_id', $c->id)->pluck('id'))->delete(); DB::table('segment_reviews')->whereIn('recitation_id', DB::table('recitations')->where('child_id', $c->id)->pluck('id'))->delete(); DB::table('recitations')->where('child_id', $c->id)->delete(); DB::table('plan_marks')->where('child_id', $c->id)->delete(); DB::table('sync_events')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, ${u}); }
DB::table('notifications')->where('notifiable_id', ${u})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${u})->delete(); DB::table('sessions')->where('user_id', ${u})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${u})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
