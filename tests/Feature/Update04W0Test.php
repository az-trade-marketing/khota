<?php

use App\Models\User;
use Tests\Support\World;

/** UPDATE-04 W0 (UPDATE-03-ADD1): the forced password change. */
function w0_member(): User
{
    $u = User::create(['name' => 'عضو', 'mobile' => '01099980001', 'password' => 'Temp2026ab', 'must_change_password' => true]);
    $u->assignRole('parent');

    return $u;
}

test('forced change right after login: no «current password» asked; saved normalised; flag cleared', function () {
    World::quran();
    World::make();
    $u = w0_member();
    $this->post('/login', ['login' => '01099980001', 'password' => 'Temp٢٠٢٦ab'])->assertRedirect(route('home'));
    $this->get(route('password.change'))->assertOk()->assertDontSee('كلمة السر الحالية')->assertSee('autocapitalize="none"', false)->assertSee('اظهر');
    $this->post(route('password.change.save'), ['password' => 'mynew٢٠٢٦x', 'password_confirmation' => 'mynew٢٠٢٦x'])->assertRedirect(route('home'));
    $u->refresh();
    expect($u->must_change_password)->toBeFalse()->and(Hash::check('mynew2026x', $u->password))->toBeTrue();
});

test('ROOT CAUSE replay: a double tap re-sends the same form — the 2nd POST is a success, never «الحالية مش صحيحة»', function () {
    World::quran();
    World::make();
    w0_member();
    $this->post('/login', ['login' => '01099980001', 'password' => 'Temp2026ab']);
    $form = ['current_password' => 'Temp2026ab', 'password' => 'mynew2026x', 'password_confirmation' => 'mynew2026x'];
    $this->post(route('password.change.save'), $form)->assertRedirect(route('home'));
    $this->post(route('password.change.save'), $form)->assertRedirect(route('home'))->assertSessionHasNoErrors();
});

test('a normal (not forced) change still requires the current password, with the same normalisation as login', function () {
    World::quran();
    World::make();
    $u = User::create(['name' => 'x', 'mobile' => '01099980002', 'password' => 'abc2026xy']);
    $u->assignRole('parent');
    $this->post('/login', ['login' => '01099980002', 'password' => 'abc2026xy']);
    $this->get(route('password.change'))->assertSee('كلمة السر الحالية');
    $this->post(route('password.change.save'), ['password' => 'zzz2026yy', 'password_confirmation' => 'zzz2026yy'])->assertSessionHasErrors('current_password');
    $this->post(route('password.change.save'), ['current_password' => ' abc٢٠٢٦xy ', 'password' => 'zzz2026yy', 'password_confirmation' => 'zzz2026yy'])->assertRedirect(route('home'));
});
