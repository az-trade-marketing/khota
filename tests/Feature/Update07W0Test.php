<?php

use App\Livewire\Admin\Features;
use App\Livewire\Owner\Children as OwnerChildren;
use App\Livewire\Owner\UserShow;
use App\Models\Group;
use App\Models\User;
use App\Services\Asr\VoiceTasmeeService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-07 W0 «لوحة المالك»: across groups, independent of the active group; managers never see other groups. */
function otherGroup(): array
{
    $g = Group::create(['type' => 'family', 'name' => 'مجموعة تانية']);
    $m = GroupContext::run($g->id, function () {
        $u = User::create(['name' => 'عضو المجموعة التانية', 'mobile' => '01055500077', 'password' => 'secret123']);
        $u->assignRole('parent');

        return $u;
    });

    return [$g, $m];
}

test('owner (member of NO group) lists, opens and edits a member of another group; every new screen 200', function () {
    $w = World::make();
    [$g, $m] = otherGroup();
    GroupContext::reset();
    $this->actingAs($w->owner);
    $this->get('/admin/owner/users')->assertOk()->assertSee('عضو المجموعة التانية')->assertSee('TeacherA');
    $this->get('/admin/owner/users?group='.$g->id)->assertOk()->assertSee('عضو المجموعة التانية')->assertDontSee('TeacherA');
    $this->get('/admin/owner/users?only=never')->assertOk();
    $this->get('/admin/owner/users/'.$m->id)->assertOk()->assertSee('مجموعة تانية');
    $this->get('/admin/owner/groups/'.$g->id)->assertOk()->assertSee('عضو المجموعة التانية');
    $this->get('/admin/owner/children')->assertOk()->assertSee($w->childA->name);
    $this->get('/admin/features?group='.$g->id)->assertOk()->assertSee('مجموعة تانية');
    $this->get('/admin/groups')->assertOk();
    // make him the group's manager + guardian-teacher switch on a child
    Livewire::test(UserShow::class, ['user' => $m->id])->call('setRole', $g->id, 'admin', true);
    expect(GroupContext::run($g->id, fn () => User::withoutGlobalScopes()->find($m->id)->hasRole('admin')))->toBeTrue();
    Livewire::test(UserShow::class, ['user' => $w->parentB->id])->call('toggleTeacher', $w->childB->id);
    expect((bool) DB::table('guardians')->where('user_id', $w->parentB->id)->where('child_id', $w->childB->id)->value('family_teacher'))->toBeTrue();
    expect(DB::table('activity_log')->where('log_name', 'owner')->count())->toBeGreaterThanOrEqual(2);
});

test('a group manager cannot see other groups or the owner panel', function () {
    $w = World::make();
    [$g, $m] = otherGroup();
    GroupContext::reset();
    $this->actingAs($w->admin);
    foreach (['/admin/owner/users', '/admin/owner/users/'.$m->id, '/admin/owner/groups/'.$g->id, '/admin/owner/children', '/admin/groups'] as $u) {
        $this->get($u)->assertForbidden();
    }
    $this->get('/admin/features?group='.$g->id)->assertOk()->assertDontSee('مجموعة تانية'); // falls back to HIS group
    $this->get('/admin/users')->assertOk()->assertDontSee('عضو المجموعة التانية');
});

test('suspend / force logout end the session on the next request', function () {
    $w = World::make();
    GroupContext::reset();
    $this->actingAs($w->parentA)->get('/app')->assertStatus(302); // a session exists
    $this->withSession(['auth_at' => time() - 5]);
    $w->parentA->setPref('force_logout_at', time());
    $this->actingAs($w->parentA)->withSession(['auth_at' => time() - 5])->get('/app/'.$w->childA->id.'/plan')->assertRedirect('/login');
    $w->parentB->forceFill(['is_active' => false])->save();
    $this->actingAs($w->parentB)->get('/app/'.$w->childB->id.'/plan')->assertRedirect('/login');
});

test('feature switches: voice off hides «سمّع بصوتك»; self sign-up closed; owner moves a child between sub-groups', function () {
    $w = World::make();
    GroupContext::set($w->group->id);
    expect(VoiceTasmeeService::canRecord($w->parentA, $w->childA))->toBeTrue();
    $this->actingAs($w->admin);
    Livewire::test(Features::class)->set('f.voice_enabled', false)->call('save')->assertHasNoErrors();
    app()->forgetInstance(\App\Services\Settings::class);
    expect(VoiceTasmeeService::canRecord($w->parentA, $w->childA))->toBeFalse();
    GroupContext::reset();
    $this->actingAs($w->owner);
    Livewire::test(Features::class, ['group' => $w->group->id])->set('p.self_signup', false)->call('savePlatform');
    auth()->logout();
    $this->get('/start')->assertNotFound();
    $this->actingAs($w->owner);
    Livewire::test(OwnerChildren::class)->set('toSub', $w->halaqaB->id)->call('move', $w->childA->id, $w->group->id);
    expect((int) DB::table('child_group')->where('child_id', $w->childA->id)->value('halaqa_id'))->toBe($w->halaqaB->id);
});
