// UPDATE-05 W3 proof on TEST clones (removed after): a guardian-teacher (child with no teacher) records «سمّع بصوتك» (fake mic,
// Afasy An-Nas 1–6 with ayah 2 cut) → «بيتحلل…» → the RESULT OPENS BY ITSELF → found again from the home tile «التسميعات»
// and the child's list → «اعتمد التقييم» → status «اتراجع». Real «asr» worker.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-05/';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const [u, c] = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST مراجعة', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]); $u->assignRole('parent');
$c = App\\Models\\Child::create(['name' => 'TEST طفل تسميع', 'birth_date' => now()->subYears(9)->toDateString(), 'gender' => 'boy', 'halaqa_id' => null, 'status' => 'active', 'joined_at' => now()->toDateString(), 'prefs' => ['voice_consent' => true]]);
DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => 1], ['halaqa_id' => null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
DB::table('consents')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\\Services\\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
echo 'R:'.$u->id.':'.$c->id."\\n";`).split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--use-file-for-fake-audio-capture=/opt/khota-asr/nas-omit.wav', '--autoplay-policy=no-user-gesture-required'] });
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true, permissions: ['microphone'] });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-tasmee-hint', '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/${c}/tasmee?items=114:1-6:new`, { waitUntil: 'networkidle' });
  check('«تسميعاتي السابقة» link on the tasmee screen', await p.locator('a:has-text("تسميعاتي السابقة")').isVisible());
  await p.click('summary:has-text("سمّع بصوتك")');
  await p.click('button:has-text("🎙 ابدأ")'); await sleep(38000);
  await p.click('button:has-text("⏹ خلصت")');
  await p.waitForSelector('text=بيتحلل…', { timeout: 60000 });
  await sleep(1500); await p.screenshot({ path: `${EV}w3-waiting-412-light.png` });
  await p.waitForURL(/\/voice\/\d+$/, { timeout: 240000 });
  check('the result opened by itself', /\/voice\/\d+$/.test(p.url()), p.url());
  await p.waitForLoadState('networkidle'); await p.screenshot({ path: `${EV}w3-result-412-light.png`, fullPage: true });
  // find it again: home tile
  await p.goto(`${BASE}/app/${c}/plan`, { waitUntil: 'networkidle' });
  const tile = p.locator('a:has-text("التسميعات")').first();
  check('home tile «التسميعات · محتاج مراجعة (١)»', (await tile.innerText()).includes('محتاج مراجعة'), (await tile.innerText()).replace(/\s+/g, ' '));
  await p.screenshot({ path: `${EV}w3-home-tile-412-light.png`, fullPage: true });
  await Promise.all([p.waitForNavigation(), tile.click()]);
  await p.waitForLoadState('networkidle'); await p.screenshot({ path: `${EV}w3-list-412-light.png` });
  check('the child\'s list shows it «جاهز للمراجعة»', (await p.locator('text=جاهز للمراجعة').count()) > 0);
  await Promise.all([p.waitForNavigation(), p.locator('a[href*="/voice/"]').first().click()]);
  await Promise.all([p.waitForResponse((r) => r.url().includes('/review')), p.click('button:has-text("اعتمد التقييم")')]);
  await sleep(600);
  const st = php(`echo 'R:'.App\\Models\\VoiceTasmee::where('child_id', ${c})->latest('id')->value('status')."\\n";`);
  check('«اعتمد التقييم» → reviewed', st === 'reviewed', st);
  await p.goto(`${BASE}/app/${c}/tasmeeat?f=all`, { waitUntil: 'networkidle' });
  check('list shows «اتراجع ✓»', (await p.locator('text=اتراجع ✓').count()) > 0);
  const bell = php(`echo 'R:'.App\\Models\\User::withoutGlobalScopes()->find(${u})->notifications()->get()->filter(fn ($n) => str_contains($n->data['text'] ?? '', 'نتيجة التسميع جاهزة'))->count()."\\n";`);
  check('in-app notification «نتيجة التسميع جاهزة» for the recorder', bell === '1', bell);
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$c = App\\Models\\Child::withoutGlobalScopes()->find(${c}); if ($c) { foreach (App\\Models\\VoiceTasmee::where('child_id', $c->id)->get() as $v) { Illuminate\\Support\\Facades\\Storage::disk('local')->delete($v->audio_path); $v->delete(); } DB::table('plan_marks')->where('child_id', $c->id)->delete(); app(App\\Services\\ChildDataService::class)->purge($c, ${u}); }
DB::table('notifications')->where('notifiable_id', ${u})->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', ${u})->delete(); DB::table('sessions')->where('user_id', ${u})->delete(); App\\Models\\User::withoutGlobalScopes()->find(${u})?->forceDelete(); echo "R:ok\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
