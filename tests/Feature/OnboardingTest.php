<?php

use App\Models\Child;
use App\Services\ChildDataService;
use App\Services\InviteService;
use App\Services\PeopleService;
use App\Services\PinService;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\World;

test('admin adds a parent by mobile → one-time 72h invite link sets the password', function () {
    $w = World::make();
    $this->withoutVite();
    $r = app(PeopleService::class)->createWithInvite('ولي أمر جديد', '+20 100 482 7316', 'parent', $w->admin);
    expect($r['user']->mobile)->toBe('01004827316')->and($r['invite']['wa'])->toStartWith('https://wa.me/201004827316?text=');
    $token = basename(parse_url($r['invite']['url'], PHP_URL_PATH));
    $this->get("/invite/$token")->assertOk();
    $this->post("/invite/$token", ['password' => 'newpass99', 'password_confirmation' => 'newpass99'])->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($r['user']);
    auth()->logout();
    $this->get("/invite/$token")->assertStatus(410);               // single use
    $this->post('/login', ['login' => '01004827316', 'password' => 'newpass99'])->assertRedirect();
    $this->assertAuthenticated();
});

test('invite expires after 72 hours and a new link cancels the old one', function () {
    $w = World::make();
    $this->withoutVite();
    $svc = app(InviteService::class);
    $a = basename(parse_url($svc->issue($w->parentB, $w->admin)['url'], PHP_URL_PATH));
    $b = basename(parse_url($svc->issue($w->parentB, $w->admin, 'reset')['url'], PHP_URL_PATH));
    $this->get("/invite/$a")->assertStatus(410);
    $this->get("/invite/$b")->assertOk();
    $this->travel(73)->hours();
    $this->get("/invite/$b")->assertStatus(410);
});

test('child PIN login opens kid mode; weak PINs are never generated', function () {
    $w = World::make();
    $this->withoutVite();
    foreach (['1234', '1111', '4321', '1122'] as $p) {
        expect(PinService::isWeak($p))->toBeTrue();
    }
    $pin = PinService::generate();
    expect(PinService::isWeak($pin))->toBeFalse();
    $w->childA->forceFill(['child_pin_hash' => Hash::make($pin)])->save();
    $this->post('/kid', ['code' => $w->childA->code, 'pin' => $pin])->assertRedirect(route('kid.home'));
    $this->get('/kid/home')->assertOk()->assertSee('data-v2-screen="today"', false); // UPDATE-09 W1: the child's «النهارده»
    $this->get('/kid/home/garden')->assertOk()->assertSee(explode(' ', $w->childA->name)[0]);
    // child session is not a user session: admin and app pages stay closed
    $this->get('/admin')->assertRedirect('/login');
});

test('parent can open child view only for own child', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->parentA)->get("/kid/enter/{$w->childA->id}")->assertRedirect(route('kid.home'));
    $this->actingAs($w->parentA)->get("/kid/enter/{$w->childB->id}")->assertForbidden();
});

test('admin exports and permanently deletes one child with audit', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->admin)->get("/admin/children/{$w->childB->id}/export")->assertOk()->assertHeader('Content-Type', 'application/json; charset=utf-8');
    app(ChildDataService::class)->purge($w->childB, $w->admin->id);
    expect(Child::withTrashed()->find($w->childB->id))->toBeNull()
        ->and(DB::table('guardians')->where('child_id', $w->childB->id)->count())->toBe(0)
        ->and(Activity::where('description', 'child data permanently deleted')->count())->toBe(1);
});
