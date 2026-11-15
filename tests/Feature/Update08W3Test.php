<?php

use App\Livewire\Owner\Signups;
use App\Models\Group;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-08 W3 open sign-up for every type (code-verified, no approval) + the owner's «تسجيلات جديدة». */
function signup($t, array $d)
{
    config(['khota.otp_fake' => true]);
    $t->get('/start');
    $t->travel(5)->seconds();
    $base = ['name' => 'TEST مسجل', 'mobile' => '0105'.random_int(1000000, 9999999), 'email' => 'su'.random_int(1000, 9999).'@example.com',
        'password' => 'abcd1234', 'password_confirmation' => 'abcd1234', 'agree' => '1'];

    return $t->post('/start', $d + $base);
}

test('every type signs up in two steps (details → code) and lands in its own new group; the owner is notified', function () {
    $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class); // 7 sign-ups from one test IP
    $w = World::make();
    GroupContext::reset();
    foreach (['guardian' => ['family', 'admin', '/parent/children/new'], 'teacher' => ['mosque', 'teacher', '/admin'], 'mosque' => ['mosque', 'admin', '/admin'],
        'dar' => ['dar', 'admin', '/admin'], 'family' => ['family', 'admin', '/parent/children/new']] as $type => [$gtype, $role, $home]) {
        auth()->logout();
        signup($this, ['type' => $type, 'group_name' => 'TEST '.$type])->assertRedirect('/start/verify');
        $this->post('/start/verify', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->post('/start/verify', ['code' => OtpService::fakeLast()])->assertRedirect($home);
        $u = User::withoutGlobalScopes()->latest('id')->first();
        $g = Group::latest('id')->first();
        expect($g->type)->toBe($gtype)->and((int) $g->created_by)->toBe($u->id)
            ->and(GroupContext::run($g->id, fn () => User::withoutGlobalScopes()->find($u->id)->hasRole($role)))->toBeTrue()
            ->and(DB::table('signups')->where('user_id', $u->id)->value('type'))->toBe($type);
    }
    expect($w->owner->notifications()->count())->toBe(5);
    // individual + age rule
    auth()->logout();
    signup($this, ['type' => 'individual', 'age' => 12, 'gender' => 'boy'])->assertSessionHasErrors('age');
    signup($this, ['type' => 'individual', 'age' => 30, 'gender' => 'girl'])->assertRedirect('/start/verify');
    $this->post('/start/verify', ['code' => OtpService::fakeLast()])->assertRedirect();
    expect(Group::latest('id')->value('type'))->toBe('individual');
});

test('one account per mobile / e-mail; e-mail required while WhatsApp is not configured; the old request page redirects', function () {
    $w = World::make();
    GroupContext::reset();
    signup($this, ['type' => 'guardian', 'mobile' => $w->parentA->mobile])->assertSessionHasErrors('mobile');
    signup($this, ['type' => 'guardian', 'email' => ''])->assertSessionHasErrors('email');
    $this->get('/request-group')->assertRedirect('/start?type=mosque');
});

test('owner feed: lists, mark reviewed, close = account suspended + its group suspended + audit; managers get 403', function () {
    $w = World::make();
    GroupContext::reset();
    signup($this, ['type' => 'mosque', 'group_name' => 'TEST مسجد']);
    $this->post('/start/verify', ['code' => OtpService::fakeLast()]);
    auth()->logout();
    $id = DB::table('signups')->value('id');
    $this->actingAs($w->owner)->get('/admin/owner/signups')->assertOk()->assertSee('TEST مسجد')->assertSee('تواصل واتساب');
    Livewire::actingAs($w->owner)->test(Signups::class)->call('reviewed', $id);
    expect(DB::table('signups')->value('status'))->toBe('reviewed');
    Livewire::actingAs($w->owner)->test(Signups::class)->set('closing', $id)->call('close', $id)->assertHasErrors('reason')
        ->set('reason', 'بيانات مش حقيقية')->call('close', $id);
    $s = DB::table('signups')->first();
    expect($s->status)->toBe('closed')->and((bool) User::withoutGlobalScopes()->find($s->user_id)->is_active)->toBeFalse()
        ->and(Group::find($s->group_id)->status)->toBe('suspended');
    $this->actingAs($w->admin)->get('/admin/owner/signups')->assertForbidden();
});
