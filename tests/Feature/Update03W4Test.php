<?php

use App\Livewire\Admin\Users;
use App\Livewire\App\Me;
use App\Models\Child;
use App\Models\Group;
use App\Models\User;
use App\Services\Individual\IndividualAccount;
use App\Services\Memory\PriorBalanceService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\World;

function w4_signup($t, array $over = [])
{
    // UPDATE-08 W3: sign-up = details (type «بحفظ لنفسي») → a code → the account (fake channel in tests)
    config(['khota.otp_fake' => true]);
    $r = $t->withSession(['su_shown' => now()->timestamp - 10])->post('/start', array_merge([
        'type' => 'individual', 'name' => 'خالد المتعلم', 'mobile' => '٠١٠٤٤٤٥٥٥٦٦', 'email' => 'learner'.random_int(1000, 99999).'@example.com', 'age' => '٢٨', 'gender' => 'boy',
        'password' => 'learn2026', 'password_confirmation' => 'learn2026', 'agree' => '1',
    ], $over));
    if ($r->headers->get('Location') !== route('signup.verify')) {
        return $r;
    }

    return $t->post('/start/verify', ['code' => \App\Services\Auth\OtpService::fakeLast()]);
}

test('«ابدأ لوحدك»: personal group (فردي) + self record + consent; logged in → prior balance onboarding; 16+; one per mobile; honeypot', function () {
    World::quran();
    World::make();
    GroupContext::reset();
    $res = w4_signup($this);
    $u = User::withoutGlobalScopes()->where('mobile', '01044455566')->firstOrFail();
    $c = Child::withoutGlobalScopes()->where('self_user_id', $u->id)->firstOrFail();
    $g = Group::where('type', 'individual')->where('created_by', $u->id)->firstOrFail();
    $res->assertRedirect(route('app.plan.setup', $c)); // UPDATE-09 W4: first run = the 3-question plan
    $this->assertAuthenticatedAs($u);
    expect(DB::table('child_group')->where(['child_id' => $c->id, 'group_id' => $g->id])->exists())->toBeTrue()
        ->and(DB::table('guardians')->where(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => 'self', 'family_teacher' => true])->exists())->toBeTrue()
        ->and(DB::table('consents')->where(['user_id' => $u->id, 'child_id' => $c->id])->exists())->toBeTrue()
        ->and(GroupContext::run($g->id, fn () => $u->can('teach', $c)))->toBeTrue()
        ->and($c->prefs['garden'])->toBeFalse();
    $this->get('/')->assertRedirect(route('app.today', $c)); // UPDATE-09 W1
    auth()->logout();
    w4_signup($this, ['name' => 'تاني'])->assertSessionHasErrors('mobile');
    w4_signup($this, ['mobile' => '01044455577', 'age' => '15'])->assertSessionHasErrors('age');
    w4_signup($this, ['mobile' => '01044455588', 'website' => 'http://bot'])->assertRedirect(route('signup.show'));
    expect(User::withoutGlobalScopes()->where('mobile', '01044455588')->exists())->toBeFalse();
});

test('privacy: only he sees his record; he sees nobody else; the demo Dar never sees him', function () {
    World::quran();
    $w = World::make();
    GroupContext::reset();
    w4_signup($this);
    $u = User::withoutGlobalScopes()->where('mobile', '01044455566')->first();
    $c = IndividualAccount::selfChild($u);
    $this->get(route('app.map', $c))->assertOk();
    $this->get(route('app.map', $w->childA))->assertNotFound();
    $this->get(route('me'))->assertOk()->assertSee('حسابي')->assertSee('امسح حسابي');
    auth()->logout();
    $this->actingAs($w->admin)->get(route('app.map', $c))->assertNotFound();
    $this->actingAs($w->admin)->get(route('admin.children'))->assertDontSee('خالد المتعلم');
});

test('«سمّع لنفسك»: hidden text mode, entries «ذاتي», the self-adjust limit does not apply', function () {
    World::quran(true);
    World::make();
    GroupContext::reset();
    w4_signup($this);
    $u = User::withoutGlobalScopes()->where('mobile', '01044455566')->first();
    $c = IndividualAccount::selfChild($u);
    $this->get(route('app.tasmee', [$c, 'surah' => 114, 'from' => 1, 'to' => 6]))->assertOk()->assertSee('سمّع لنفسك')->assertSee('اظهر الآية');
    $this->postJson(route('app.tasmee.store', $c), ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => [],
        'final_score' => 6.0, 'offline_uuid' => (string) Str::uuid()])->assertSuccessful(); // auto 10 → 6 (Δ 4 > the 2.0 limit)
    $r = DB::table('recitations')->where('child_id', $c->id)->first();
    expect($r->source)->toBe('self')->and((float) $r->final_score)->toBe(6.0);
});

test('join a group by its link keeping the WHOLE record; the group sees him; leave keeps his record; rotate kills the old link', function () {
    World::quran(true);
    $w = World::make();
    $w->group->update(['join_token' => str_repeat('a', 32)]);
    GroupContext::reset();
    w4_signup($this);
    $u = User::withoutGlobalScopes()->where('mobile', '01044455566')->first();
    $c = IndividualAccount::selfChild($u);
    app(PriorBalanceService::class); // record exists before joining
    DB::table('segments')->insert(['child_id' => $c->id, 'surah_no' => 114, 'idx' => 1, 'ayah_from' => 1, 'word_from' => 1, 'ayah_to' => 6, 'word_to' => 3, 'status' => 'memorised', 'stability_days' => 30, 'last_quality' => 0.9, 'last_reviewed_at' => now(), 'memorised_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    $this->get('/join/'.str_repeat('a', 32))->assertOk()->assertSee('انضم');
    $this->post('/join/'.str_repeat('a', 32))->assertRedirect(route('home'));
    expect(DB::table('child_group')->where(['child_id' => $c->id, 'group_id' => $w->group->id])->exists())->toBeTrue()
        ->and(GroupContext::groupsFor($u))->toContain($w->group->id);
    auth()->logout();
    $this->actingAs($w->admin)->get(route('app.map', $c))->assertOk(); // same record, now visible to the group
    auth()->logout();
    GroupContext::reset();
    Livewire::actingAs($u)->test(Me::class)->call('leave', $w->group->id);
    expect(DB::table('child_group')->where(['child_id' => $c->id, 'group_id' => $w->group->id])->exists())->toBeFalse()
        ->and(DB::table('segments')->where('child_id', $c->id)->where('status', 'memorised')->where('surah_no', 114)->count())->toBe(1); // his record stays his
    GroupContext::set($w->group->id);
    Livewire::actingAs($w->admin)->test(Users::class)->call('rotateJoin');
    expect($w->group->fresh()->join_token)->not->toBe(str_repeat('a', 32));
});

test('export + delete account: JSON download of his data; delete needs the password and removes record, group and login', function () {
    World::quran();
    World::make();
    GroupContext::reset();
    w4_signup($this);
    $u = User::withoutGlobalScopes()->where('mobile', '01044455566')->first();
    $c = IndividualAccount::selfChild($u);
    $this->get(route('me.export'))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="khota-my-data.json"');
    Livewire::actingAs($u)->test(Me::class)->set('password', 'wrong999')->call('deleteAccount')->assertHasErrors('password');
    Livewire::actingAs($u)->test(Me::class)->set('password', 'learn2026')->call('deleteAccount')->assertRedirect(route('login'));
    expect(User::withoutGlobalScopes()->where('mobile', '01044455566')->exists())->toBeFalse()
        ->and(Child::withoutGlobalScopes()->withTrashed()->find($c->id))->toBeNull()
        ->and(Group::where('type', 'individual')->count())->toBe(0);
});
