<?php

use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Kid\KidAccount;
use App\Support\GroupContext;
use Illuminate\Support\Facades\Route;
use Tests\Support\World;

/** UPDATE-08 W9 regression: crawler for a child-account session (QR) and for every NEW sign-up type's own pages. */
function w89urls(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array('GET', $r->methods(), true) && ! str_contains($r->uri(), '{') && ! in_array('signed', $r->gatherMiddleware(), true))
        ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))
        ->reject(fn ($u) => preg_match('#^/(logout|_|livewire|sanctum|storage|up$|sw\.js|kid/q|csrf-token|telescope)#', $u))
        ->values()->all();
}

test('child account (QR session): every child page 200, no adult page, no other child', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    $w->childA->forceFill(['kid_account' => true, 'kid_username' => 'kidcrawl'])->save();
    $tok = KidAccount::issueToken($w->childA->fresh());
    $this->get(route('kid.qr', $tok))->assertRedirect(route('kid.home'));
    foreach (['/kid/home/garden', '/kid/home/plan', '/kid/home/mushaf?surah=114', '/kid/home/voice', '/kid/home/medals', '/hl'] as $u) {
        $this->get($u)->assertOk();
    }
    foreach (['/app/'.$w->childA->id.'/plan', '/app/'.$w->childB->id.'/plan', '/app/'.$w->childA->id.'/kid-account', '/admin', '/parent'] as $u) {
        $this->get($u)->assertRedirect('/login');
    }
    $bad = [];
    foreach (w89urls() as $u) {
        w4_fresh_redirector();
        $st = $this->get($u)->getStatusCode();
        if ($st >= 500) {
            $bad[] = "$u → $st";
        }
    }
    expect($bad)->toBe([]);
});

test('every new sign-up type: its own pages never 500 (crawler as that new user)', function () {
    $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    World::quran();
    World::make();
    $this->withoutVite();
    config(['khota.otp_fake' => true]);
    $bad = [];
    foreach (['guardian', 'family', 'teacher', 'mosque', 'dar', 'individual'] as $type) {
        auth()->logout();
        GroupContext::reset();
        $this->get('/start');
        $this->travel(5)->seconds();
        $this->post('/start', ['type' => $type, 'group_name' => 'TEST '.$type, 'name' => 'TEST '.$type, 'mobile' => '0106'.random_int(1000000, 9999999),
            'email' => 'w9'.$type.random_int(100, 999).'@example.com', 'password' => 'abcd1234', 'password_confirmation' => 'abcd1234', 'agree' => '1',
            'age' => $type === 'individual' ? 30 : null, 'gender' => $type === 'individual' ? 'boy' : null])->assertRedirect('/start/verify');
        $home = $this->post('/start/verify', ['code' => OtpService::fakeLast()])->headers->get('Location');
        $u = User::withoutGlobalScopes()->latest('id')->first();
        expect($u->pref('terms_accepted')['v'] ?? null)->toBe(config('khota.legal_version'));
        w4_fresh_redirector();
        $this->get($home)->assertSuccessful();
        foreach (w89urls() as $url) {
            w4_fresh_redirector();
            $st = $this->actingAs($u)->get($url)->getStatusCode();
            if ($st >= 500) {
                $bad[] = "$type $url → $st";
            }
        }
    }
    expect($bad)->toBe([]);
});
