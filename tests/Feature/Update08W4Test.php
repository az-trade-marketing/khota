<?php

use App\Livewire\App\KidAccountPage;
use App\Livewire\App\Plan;
use App\Models\Recitation;
use App\Models\VoiceTasmee;
use App\Services\Asr\WhisperRunner;
use App\Services\Kid\KidAccount;
use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-08 W4 «حساب للطفل»: username + PIN or QR, device stays signed in, child marks / recordings go to the adults. */
function w84enable($w): string
{
    Livewire::actingAs($w->parentA)->test(KidAccountPage::class, ['child' => $w->childA])->call('enable')
        ->set('pin', '4829')->call('newPin')->assertSet('shownPin', '4829')->set('username', 'Yousef9')->call('saveUsername')->assertHasNoErrors();

    return KidAccount::token($w->childA->fresh());
}

test('a guardian opens the child account; another family cannot; username rules', function () {
    World::quran();
    $w = World::make();
    $tok = w84enable($w);
    $c = $w->childA->fresh();
    expect($c->kid_account)->toBeTrue()->and($c->kid_username)->toBe('yousef9')->and($tok)->toBeString()
        ->and($c->kid_token_hash)->toBe(hash('sha256', $tok))->and($c->toArray())->not->toHaveKey('kid_token_hash');
    Livewire::actingAs($w->parentB)->test(KidAccountPage::class, ['child' => $w->childA])->assertForbidden();
    Livewire::actingAs($w->parentA)->test(KidAccountPage::class, ['child' => $w->childA])->set('username', '9x')->call('saveUsername')->assertHasErrors('username')
        ->set('pin', '1234')->call('newPin')->assertHasErrors('pin');
    expect(DB::table('activity_log')->where('description', 'like', 'kid account:%')->count())->toBeGreaterThanOrEqual(3);
});

test('username + PIN signs in and the device stays signed in; a new PIN signs every device out', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    w84enable($w);
    $res = $this->post('/kid', ['code' => 'yousef9', 'pin' => '٤٨٢٩'])->assertRedirect(route('kid.home'));
    $cookie = collect($res->headers->getCookies())->first(fn ($k) => $k->getName() === KidAccount::COOKIE);
    expect($cookie)->not->toBeNull()->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(100)->timestamp);
    $this->get('/kid/home/plan')->assertOk();
    // a fresh session on the same device (browser closed) → restored from the cookie
    $this->flushSession();
    $this->withUnencryptedCookie(KidAccount::COOKIE, $cookie->getValue())->get('/kid/home/plan')->assertOk();
    $this->flushSession();
    $this->withUnencryptedCookie(KidAccount::COOKIE, $cookie->getValue())->get('/kid')->assertRedirect(route('kid.home'));
    // the adult changes the PIN → the device is out (even the open session)
    Livewire::actingAs($w->parentA)->test(KidAccountPage::class, ['child' => $w->childA])->set('pin', '')->call('newPin');
    $this->get('/kid/home/plan')->assertRedirect(route('kid.login'));
    $this->flushSession();
    $this->withUnencryptedCookie(KidAccount::COOKIE, $cookie->getValue())->get('/kid/home/plan')->assertRedirect(route('kid.login'));
    $this->post('/kid', ['code' => 'yousef9', 'pin' => '4829'])->assertSessionHasErrors('pin');
});

test('the QR signs in; «غيّر الكود» makes the old one useless; closing the account ends it', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    $old = w84enable($w);
    $this->get(route('kid.qr', $old))->assertRedirect(route('kid.home'));
    $this->get('/kid/home/garden')->assertOk();
    Livewire::actingAs($w->parentA)->test(KidAccountPage::class, ['child' => $w->childA])->call('rotateQr')->assertSee('<svg', false);
    $this->get('/kid/home/garden')->assertRedirect(route('kid.login'));
    $this->get(route('kid.qr', $old))->assertRedirect(route('kid.login'));
    $new = KidAccount::token($w->childA->fresh());
    $this->get(route('kid.qr', $new))->assertRedirect(route('kid.home'));
    Livewire::actingAs($w->parentA)->test(KidAccountPage::class, ['child' => $w->childA])->call('disable');
    $this->get('/kid/home/garden')->assertRedirect(route('kid.login'));
    $this->get(route('kid.qr', $new))->assertRedirect(route('kid.login'));
    expect(DB::table('children')->where('id', $w->childA->id)->value('prefs'))->not->toContain('kid_qr');
});

test('a child mark waits «مستني تأكيد» (adults notified) until an adult confirms; setting off → counts at once', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $plan = app(PlanService::class)->today($w->childA);
    expect($plan['new'])->not->toBeNull();
    PlanMarks::mark($w->childA, 'new', [$plan['new']], null, 'button', null, 'child');
    $st = PlanMarks::state($w->childA, $plan);
    expect($st['new']['done'])->toBeFalse()->and($st['new']['pending'])->toBeTrue()
        ->and($w->parentA->notifications()->get()->filter(fn ($n) => str_contains($n->data['text'] ?? '', 'محتاج تأكيدك'))->count())->toBe(1)
        ->and($w->teacherA->notifications()->count())->toBeGreaterThanOrEqual(1)
        ->and($w->parentB->notifications()->count())->toBe(0);
    $this->withoutVite();
    $this->actingAs($w->parentA)->get(route('app.plan', $w->childA))->assertSee('مستني تأكيدك')->assertSee('أكّد ✓');
    Livewire::actingAs($w->parentA)->test(Plan::class, ['child' => $w->childA])->call('confirmMark', 'new');
    expect(PlanMarks::state($w->childA, $plan)['new']['done'])->toBeTrue()
        ->and(DB::table('plan_marks')->where('child_id', $w->childA->id)->value('confirmed_by'))->toBe($w->parentA->id);
    // the group switches confirmation off → a child mark counts immediately
    (new Settings)->set('kid_marks_need_confirm', false);
    $near = PlanMarks::items($plan)['near_review'];
    if ($near) {
        PlanMarks::mark($w->childA, 'near_review', $near, null, 'button', null, 'child');
        expect(PlanMarks::state($w->childA, $plan)['near_review']['done'])->toBeTrue();
    }
});

test('the child records today\'s plan by voice → filed under the responsible adult, NO score until reviewed; other ranges refused', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    Storage::fake('local');
    config(['asr.enabled' => true]);
    w84enable($w);
    $w->childA->forceFill(['prefs' => array_merge($w->childA->fresh()->prefs ?? [], ['voice_consent' => true])])->save();
    app()->instance(WhisperRunner::class, new class extends WhisperRunner {
        public function transcribe(string $p): array
        {
            $t = 0;
            $words = \Illuminate\Support\Facades\DB::table('ayah_words')->where('surah_no', 114)->orderBy('ayah_no')->orderBy('word_no')->pluck('text')->all();

            return ['words' => array_map(function ($x) use (&$t) { $t += 700; return ['text' => $x, 't0' => $t, 't1' => $t + 500]; }, $words), 'duration_ms' => 20000, 'seconds' => 12];
        }
    });
    GroupContext::set($w->group->id);
    $plan = app(PlanService::class)->today($w->childA);
    GroupContext::clear();
    $n = $plan['new'];
    $this->post('/kid', ['code' => 'yousef9', 'pin' => '4829']);
    $this->get('/kid/home/voice')->assertOk()->assertSee('ابدأ');
    $this->postJson('/kid/home/voice', ['items' => '2:1-3:new'])->assertStatus(422);
    $id = $this->postJson('/kid/home/voice', ['items' => $n['surah'].':'.$n['from'].'-'.$n['to'].':new'])->assertOk()->json('id');
    $this->call('POST', "/kid/home/voice/$id/chunk", [], [], [], ['HTTP_X_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'], str_repeat('A', 3000))->assertOk();
    $this->postJson("/kid/home/voice/$id/finish")->assertOk();
    $v = VoiceTasmee::find($id);
    expect($v->by_child)->toBeTrue()->and($v->user_id)->toBe($w->parentA->id)->and($v->status)->toBe('needs_review')
        ->and($v->recitation_ids)->toBeNull()->and(Recitation::where('child_id', $w->childA->id)->count())->toBe(0)
        ->and($w->teacherA->notifications()->get()->filter(fn ($x) => str_contains($x->data['text'] ?? '', 'سمّع بصوته لوحده'))->count())->toBe(1);
    $this->getJson("/kid/home/voice/$id/status")->assertOk()->assertJsonMissing(['proposed' => $v->proposed_score]);
    // the adult reviews → only now the recitation exists
    $this->actingAs($w->teacherA)->postJson(route('app.voice.review', [$w->childA, $v]), ['final' => 9])->assertOk();
    expect(Recitation::where('child_id', $w->childA->id)->count())->toBeGreaterThan(0);
});

test('child pages have no links out and no adult actions', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    w84enable($w);
    $this->post('/kid', ['code' => 'yousef9', 'pin' => '4829']);
    foreach (['/kid/home/garden', '/kid/home/plan', '/kid/home/medals', '/kid/home/voice', '/kid/home/mushaf?surah=114'] as $u) {
        $html = $this->get($u)->assertOk()->getContent();
        preg_match_all('/href="(https?:[^"]+)"/', $html, $m);
        $out = array_filter($m[1], fn ($h) => parse_url($h, PHP_URL_HOST) !== parse_url(config('app.url'), PHP_URL_HOST));
        expect($out)->toBe([], $u);
        expect($html)->not->toContain('wa.me')->not->toContain('plan-setup')->not->toContain('/split');
    }
    auth()->logout();
    $this->get(route('app.plan.setup', $w->childA))->assertRedirect('/login');
});
