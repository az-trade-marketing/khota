<?php

use App\Models\Child;
use App\Services\ChildSwitcher;
use App\Services\Individual\IndividualAccount;
use App\Services\Reminders\ReminderService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;

/** UPDATE-04 W4 «ملفي أنا»: adult members memorise too — own record, PRIVATE by default, shared per group on request. */
function w4me(): array
{
    World::quran();
    $w = World::make();
    test()->withoutVite();
    GroupContext::reset();
    $self = app(IndividualAccount::class)->enableSelf($w->teacherA, ['gender' => 'boy']);
    GroupContext::set($w->group->id);

    return [$w, $self];
}

test('a teacher enables «احفظ معاهم» → own record in a private personal group, garden off, he teaches himself', function () {
    [$w, $self] = w4me();
    expect($self->self_user_id)->toBe($w->teacherA->id)->and($self->prefs['garden'])->toBeFalse()->and($self->prefs['member_self'])->toBeTrue()
        ->and(IndividualAccount::isMemberSelf($w->teacherA))->toBeTrue()
        ->and(DB::table('groups')->where('id', IndividualAccount::personalGroupId($w->teacherA))->value('type'))->toBe('individual')
        ->and(GroupContext::groupsOfChild($self->id))->toBe([IndividualAccount::personalGroupId($w->teacherA)]);
    // idempotent
    expect(app(IndividualAccount::class)->enableSelf($w->teacherA)->id)->toBe($self->id);
    // his pages work (context follows the record into his personal group) …
    foreach (['app.plan', 'app.map', 'app.mushaf', 'app.tasmee', 'app.prior'] as $r) {
        w4_fresh_redirector();
        $this->actingAs($w->teacherA)->get(route($r, $self))->assertOk();
    }
    // … and going back to a child of his halaqa follows him back into the dar
    w4_fresh_redirector();
    $this->actingAs($w->teacherA)->get(route('app.map', $w->childA))->assertOk()->assertSee($w->childA->name);
    expect(session('group_id'))->toBe($w->group->id);
});

test('private by default: the dar admin / supervisor / other members never see it; shared → visible; hidden again → gone', function () {
    [$w, $self] = w4me();
    foreach ([$w->admin, $w->supervisor, $w->parentA, $w->teacherB] as $u) {
        w4_fresh_redirector();
        $res = $this->actingAs($u)->get(route('app.plan', $self));
        expect($res->baseResponse->getStatusCode())->toBeIn([403, 404]);
    }
    GroupContext::set($w->group->id);
    expect(Child::whereKey($self->id)->exists())->toBeFalse();
    // share with the dar
    app(IndividualAccount::class)->share($w->teacherA, $w->group->id, true);
    GroupContext::set($w->group->id);
    expect(Child::whereKey($self->id)->exists())->toBeTrue();
    w4_fresh_redirector();
    $this->actingAs($w->admin)->get(route('app.plan', $self))->assertOk();
    app(IndividualAccount::class)->share($w->teacherA, $w->group->id, false);
    GroupContext::set($w->group->id);
    expect(Child::whereKey($self->id)->exists())->toBeFalse();
    expect(DB::table('activity_log')->where('log_name', 'individual')->where('description', 'like', '%shared%')->count())->toBe(1);
    // a group he does not belong to → refused
    $b = secondGroup($w);
    expect(fn () => app(IndividualAccount::class)->share($w->teacherA, $b['g']->id, true))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
});

test('his recitations / goals are stamped with his PERSONAL group (never the dar) while private', function () {
    [$w, $self] = w4me();
    $pg = IndividualAccount::personalGroupId($w->teacherA);
    w4_fresh_redirector();
    $this->actingAs($w->teacherA)->get(route('app.tasmee', $self))->assertOk();
    GroupContext::reset();
    $this->actingAs($w->teacherA)->withSession(['group_id' => $w->group->id])->postJson(route('app.tasmee.store', $self), [
        'kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => [], 'offline_uuid' => (string) Illuminate\Support\Str::uuid(),
    ])->assertSuccessful();
    expect((int) DB::table('recitations')->where('child_id', $self->id)->value('group_id'))->toBe($pg)
        ->and(DB::table('recitations')->where('child_id', $self->id)->value('source'))->toBe('self');
});

test('switcher: «أنا» first, then his halaqa — also while his personal group is active; reminders include him and his children', function () {
    [$w, $self] = w4me();
    GroupContext::set($w->group->id);
    $g = ChildSwitcher::groups($w->teacherA);
    expect($g[0]['label'])->toBe('أنا')->and($g[0]['children']->first()->id)->toBe($self->id)->and(count($g))->toBeGreaterThan(1);
    GroupContext::set(IndividualAccount::personalGroupId($w->teacherA));
    $g2 = ChildSwitcher::groups($w->teacherA);
    expect($g2[0]['label'])->toBe('أنا')->and(collect($g2)->pluck('label')->all())->toContain($w->halaqaA->name);
    // a page without a child while the personal group is active → back to the main group (admin pages keep working)
    GroupContext::reset();
    w4_fresh_redirector();
    $this->actingAs($w->teacherA)->get(route('app.plan', $self))->assertOk();
    w4_fresh_redirector();
    $this->actingAs($w->teacherA)->get('/notifications', ['Accept' => 'text/html'])->assertOk();
    expect(session('group_id'))->toBe($w->group->id);
    // reminders: a parent with «ملفي أنا» is reminded about himself AND his children
    GroupContext::reset();
    $me = app(IndividualAccount::class)->enableSelf($w->parentA, ['gender' => 'boy']);
    $p = app(ReminderService::class)->prefs($w->parentA);
    $kids = (fn ($u, $p) => $this->children($u, $p))->call(app(ReminderService::class), $w->parentA, $p)->pluck('id')->all();
    expect($kids)->toContain($me->id)->toContain($w->childA->id);
});

test('«حسابي» for a member: share toggles, no «امسح حسابي»; /me/start creates the record (Arabic digits year) and opens «حافظ إيه قبل كده؟»', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->parentA)->get(route('me.start'))->assertOk()->assertSee('احفظ معاهم');
    $this->actingAs($w->parentA)->post(route('me.start.save'), ['gender' => 'girl', 'birth_year' => '١٩٨٨'])->assertRedirect();
    $c = IndividualAccount::selfChild($w->parentA);
    expect($c)->not->toBeNull()->and($c->birth_date->year)->toBe(1988)->and($c->gender)->toBe('girl');
    w4_fresh_redirector();
    $this->actingAs($w->parentA)->get(route('me'))->assertOk()->assertSee('اعرض حفظي في المجموعة')->assertDontSee('امسح حسابي');
    w4_fresh_redirector();
    $this->actingAs($w->parentA)->get(route('me.start'))->assertRedirect(route('app.today', $c));
});
