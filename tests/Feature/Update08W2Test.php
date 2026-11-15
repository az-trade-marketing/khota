<?php

use App\Mail\KhotaMail;
use App\Services\Auth\OtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\World;

/** UPDATE-08 W2: one-time codes + «نسيت كلمة السر» by code (e-mail channel; no enumeration). */
test('codes: 6 digits, one live code, 5 tries, expiry, rate limit per destination', function () {
    config(['khota.otp_fake' => true]);
    $s = app(OtpService::class);
    expect($s->send('reset', 'A@Example.com', 'mail')['ok'])->toBeTrue();
    $first = OtpService::fakeLast();
    expect($first)->toMatch('/^\d{6}$/');
    $s->send('reset', 'a@example.com', 'mail');
    $second = OtpService::fakeLast();
    expect($s->verify('reset', 'a@example.com', $first === $second ? '000000x' : $first))->toBeFalse(); // the older code is dead
    for ($i = 0; $i < 4; $i++) {
        $s->verify('reset', 'a@example.com', '999999');
    }
    expect($s->verify('reset', 'a@example.com', $second))->toBeFalse(); // 5 tries used
    expect($s->send('reset', 'a@example.com', 'mail')['ok'])->toBeTrue()
        ->and($s->send('reset', 'a@example.com', 'mail')['ok'])->toBeFalse(); // 3 per destination / 15 min
    $s->send('reset', 'b@example.com', 'mail');
    $c = OtpService::fakeLast();
    $this->travel(6)->minutes();
    expect($s->verify('reset', 'b@example.com', $c))->toBeFalse();
});

test('«نسيت كلمة السر»: code by e-mail (queued mail), new password, other sessions out; unknown accounts get the same page', function () {
    Mail::fake();
    $w = World::make();
    $w->parentA->forceFill(['email' => 'parent.a@example.com'])->save();
    $this->get('/password/forgot')->assertOk()->assertSee('نسيت كلمة السر');
    $this->post('/password/forgot', ['login' => $w->parentA->mobile])->assertRedirect('/password/forgot/code');
    Mail::assertQueued(KhotaMail::class, fn ($m) => $m->hasTo('parent.a@example.com') && preg_match('/^\d{6}$/', (string) $m->code));
    $code = null;
    Mail::assertQueued(KhotaMail::class, function ($m) use (&$code) { $code = $m->code; return true; });
    $this->post('/password/forgot/code', ['code' => '000001', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHasErrors('code');
    $this->post('/password/forgot/code', ['code' => $code, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertRedirect('/login');
    expect(Hash::check('newpass123', $w->parentA->fresh()->password))->toBeTrue()
        ->and((int) $w->parentA->fresh()->pref('force_logout_at'))->toBeGreaterThan(0);
    // unknown account → same flow, no mail, no hint
    Mail::fake();
    $this->post('/password/forgot', ['login' => '01011112222'])->assertRedirect('/password/forgot/code');
    Mail::assertNothingQueued();
    // an account without e-mail (no channel) → told to ask the group manager
    $this->post('/password/forgot', ['login' => $w->parentB->mobile]);
    $this->get('/password/forgot/code')->assertSee('مسؤول المجموعة');
    expect(DB::table('activity_log')->where('description', 'password reset by code')->count())->toBe(1);
});
