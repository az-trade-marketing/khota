// UPDATE-04 W7 proof on a TEST clone's own «ملفي أنا» record (created + removed here): tasmee → «سمّع بصوتك» → Chromium's
// fake microphone plays Al-Afasy An-Nas 1–6 with ayah 2 («ملك الناس») CUT OUT → chunked upload → the REAL «asr» worker
// (whisper.cpp, tarteel-ai/whisper-base-ar-quran) → provisional «آلي» 9 with ONE «نسيان» on ayah 2 → review screen:
// coloured words, tap a word = jump, toggle the verdict, save → corrected score 10, memory model replayed.
import { execSync } from 'node:child_process';
process.env.PLAYWRIGHT_BROWSERS_PATH ||= '/opt/khota-playwright/browsers';
const { chromium } = await import('/opt/khota-playwright/node_modules/playwright/index.mjs');
const BASE = process.env.BASE || 'https://test.khota.app';
const ROOT = new URL('..', import.meta.url).pathname;
const EV = ROOT + 'docs/evidence/update-04/';
const CLIP = process.env.CLIP || '/opt/khota-asr/nas-omit.wav';
const php = (code) => { const o = execSync(`cd ${ROOT} && php artisan tinker --no-interaction`, { input: code }).toString(); const m = o.match(/R:(.*)/); return m ? m[1].trim() : o; };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const pw = 'e2e' + Math.random().toString(36).slice(2, 10);
const mobile = '0109' + String(Math.floor(1e6 + Math.random() * 8e6)).padStart(7, '0');
const ids = php(`App\\Support\\GroupContext::set(1); $u = App\\Models\\User::create(['name' => 'TEST تسميع بالصوت', 'mobile' => '${mobile}', 'password' => '${pw}', 'must_change_password' => false, 'is_active' => true]);
$u->assignRole('parent'); $c = app(App\\Services\\Individual\\IndividualAccount::class)->enableSelf($u, ['gender' => 'boy']); echo 'R:'.$u->id.':'.$c->id."\\n";`);
const [u, self] = ids.split(':');
const out = []; const check = (n, ok, x = '') => { out.push(ok); console.log(`${ok ? 'PASS' : 'FAIL'}  ${n}${x ? ' — ' + x : ''}`); };
const b = await chromium.launch({ channel: 'chromium', args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', `--use-file-for-fake-audio-capture=${CLIP}`, '--autoplay-policy=no-user-gesture-required'] });
try {
  const ctx = await b.newContext({ viewport: { width: 412, height: 915 }, isMobile: true, hasTouch: true, permissions: ['microphone'] });
  await ctx.addInitScript(() => { for (const r of ['admin', 'teacher', 'parent', 'kid']) localStorage.setItem('khota-tour-' + r, '1'); localStorage.setItem('khota-tasmee-hint', '1'); });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(String(e)));
  await p.goto(`${BASE}/login`); await p.fill('#login', mobile); await p.fill('#password', pw);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await p.goto(`${BASE}/app/${self}/tasmee?items=114:1-6:new`, { waitUntil: 'networkidle' });
  await p.click('summary:has-text("سمّع بصوتك")');
  await p.screenshot({ path: `${EV}w7-record-idle-412-light.png` });
  await p.click('button:has-text("🎙 ابدأ")');
  await sleep(4000);
  check('recording: timer runs + level meter moves', await p.locator('[role=meter] > div').evaluate((d) => parseFloat(d.style.width) > 0));
  await p.screenshot({ path: `${EV}w7-recording-412-light.png` });
  await sleep(34000); // the clip is 37 s
  await p.click('button:has-text("⏹ خلصت")');
  const t0 = Date.now();
  await p.waitForSelector('a:has-text("التصحيح جاهز")', { timeout: 240000 });
  const waited = Math.round((Date.now() - t0) / 1000);
  const v = JSON.parse(php(`echo 'R:'.json_encode(App\\Models\\VoiceTasmee::where('child_id', ${self})->latest('id')->first(['id','status','proposed_score','confidence','rtf','duration_ms','bytes','recitation_ids']))."\\n";`));
  check('uploaded in chunks → «asr» worker → ready', v.status === 'done' && v.bytes > 0, `${waited} s after «خلصت», rtf ${v.rtf}, ${Math.round(v.duration_ms / 1000)} s audio, ${v.bytes} bytes`);
  const errsDb = JSON.parse(php(`echo 'R:'.json_encode(DB::table('recitation_errors')->whereIn('recitation_id', ${JSON.stringify(v.recitation_ids || [])})->get(['ayah_no','word_no','error_type_id']))."\\n";`));
  console.log('  heard tail:', php(`$v = App\\Models\\VoiceTasmee::where('child_id', ${self})->latest('id')->first(); echo 'R:'.json_encode(['hes' => $v->alignment['hes'], 'extra' => $v->alignment['extra'], 'tail' => array_slice($v->transcript, -5)], JSON_UNESCAPED_UNICODE)."\\n";`));
  check('automatic score: the omitted ayah 2 → ONE «نسيان», proposed 9', +v.proposed_score === 9 && errsDb.length === 1 && errsDb[0].ayah_no === 2, `score ${v.proposed_score}, conf ${v.confidence}, errors ${JSON.stringify(errsDb)}`);
  await Promise.all([p.waitForNavigation(), p.click('a:has-text("التصحيح جاهز")')]);
  await p.waitForLoadState('networkidle');
  await p.screenshot({ path: `${EV}w7-review-412-light.png`, fullPage: true });
  const red = await p.locator('button.bg-red-soft').allInnerTexts();
  check('review screen: the forgotten words are red on the text', red.length >= 1, red.join(' '));
  // tap a heard word → the audio jumps there
  await p.locator('div[dir=rtl] button').nth(8).click();
  await sleep(800);
  check('tap a word = jump to that moment', await p.evaluate(() => document.querySelector('audio').currentTime > 1));
  // the reviewer says «ملك الناس» was actually recited (toggle) → 10
  for (const i of [0, 1]) { await p.locator('div[dir=rtl] button.bg-red-soft').first().click(); await p.click('button:text-is("صح")'); }
  await p.screenshot({ path: `${EV}w7-review-edit-412-light.png` });
  await Promise.all([p.waitForResponse((r) => r.url().includes('/review')), p.click('button:has-text("احفظ المراجعة")')]);
  await sleep(500);
  const after = JSON.parse(php(`echo 'R:'.json_encode(DB::table('recitations')->whereIn('id', ${JSON.stringify(v.recitation_ids || [])})->get(['auto_score','final_score']))."\\n";`));
  check('review saved → corrected score 10 (memory model replayed)', after.length === 1 && +after[0].final_score === 10, JSON.stringify(after));
  check('no JS errors', errs.length === 0, errs[0] || '');
} finally {
  php(`$u = App\\Models\\User::withoutGlobalScopes()->find(${u}); $c = App\\Services\\Individual\\IndividualAccount::selfChild($u); $gid = App\\Services\\Individual\\IndividualAccount::personalGroupId($u);
if ($c) { foreach (App\\Models\\VoiceTasmee::where('child_id', $c->id)->get() as $v) { Illuminate\\Support\\Facades\\Storage::disk('local')->delete($v->audio_path); $v->delete(); } app(App\\Services\\ChildDataService::class)->purge($c, $u->id); }
if ($gid) { App\\Models\\Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $gid)->forceDelete(); DB::table('model_has_roles')->where('team_id', $gid)->delete(); DB::table('groups')->where('id', $gid)->delete(); }
DB::table('notifications')->where('notifiable_id', $u->id)->delete(); DB::table('model_has_roles')->where('model_type', App\\Models\\User::class)->where('model_id', $u->id)->delete(); DB::table('sessions')->where('user_id', $u->id)->delete(); $u->forceDelete(); echo "R:cleaned\\n";`);
  await b.close();
}
const f = out.filter((x) => !x).length; console.log(`\n${out.length - f}/${out.length} PASS`); process.exit(f ? 1 : 0);
