<?php

use App\Livewire\Admin\Users;
use App\Models\User;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-05 W5: «اعمل كلمة سر مؤقتة» without the terminal — TEST accounts only. */
test('temp password: 8 chars, no look-alikes; shown once; forced change without the current one; 7 days; lockout cleared; audited without the password', function () {
    World::quran();
    $w = World::make();
    GroupContext::set($w->group->id);
    $w->parentA->forceFill(['failed_logins' => 7, 'locked_until' => now()->addMinutes(10)])->save();
    $c = Livewire::actingAs($w->admin)->test(Users::class)->call('tempPassword', $w->parentA->id);
    $pw = $c->get('tempResult')['pw'];
    expect($pw)->toMatch('/^[a-hjkmnp-z2-9]{8}$/')->and($c->get('tempResult')['wa'])->toContain('wa.me/2');
    $u = $w->parentA->fresh();
    expect(Hash::check($pw, $u->password))->toBeTrue()->and($u->must_change_password)->toBeTrue()
        ->and($u->temp_password_expires_at->isSameDay(now()->addDays(7)))->toBeTrue()->and($u->locked_until)->toBeNull();
    $log = DB::table('activity_log')->where('description', 'temporary password issued')->first();
    expect($log)->not->toBeNull()->and($log->properties)->not->toContain($pw);
    // login with it → forced change WITHOUT the current password
    auth()->logout();
    $this->post('/login', ['login' => $u->mobile, 'password' => $pw])->assertRedirect();
    $this->get(route('password.change'))->assertOk()->assertDontSee('id="current_password"', false);
    $this->post(route('password.change.save'), ['password' => 'newpass2026x', 'password_confirmation' => 'newpass2026x'])->assertRedirect();
    expect(Hash::check('newpass2026x', $u->fresh()->password))->toBeTrue()->and($u->fresh()->must_change_password)->toBeFalse();
});

test('a manager cannot reset an account that is also in another group; the owner can; a teacher cannot at all', function () {
    World::quran();
    $w = World::make();
    $b = secondGroup($w);
    GroupContext::run($b['g']->id, fn () => $w->parentA->assignRole('parent'));
    GroupContext::set($w->group->id);
    Livewire::actingAs($w->admin)->test(Users::class)->call('tempPassword', $w->parentA->id)->assertForbidden();
    Livewire::actingAs($w->owner)->test(Users::class)->call('tempPassword', $w->parentA->id)->assertOk();
    expect(fn () => Livewire::actingAs($w->teacherA)->test(Users::class)->call('tempPassword', $w->parentB->id)->assertOk())->toThrow(Exception::class); // a teacher cannot even open «المستخدمين»
    for ($i = 0; $i < 30; $i++) {
        expect(Users::makeTemp())->not->toMatch('/[01ilo]/');
    }
});

test('login page: «نسيت كلمة السر؟» explains the group manager path', function () {
    $this->get('/login')->assertOk()->assertSee('نسيت كلمة السر؟')->assertSee('كلمة سر مؤقتة');
});
