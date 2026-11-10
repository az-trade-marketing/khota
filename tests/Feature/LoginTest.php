<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('teacher');
});

test('login page renders without noindex, other pages are noindex', function () {
    $this->get('/login')->assertOk()->assertSee('تسجيل الدخول')->assertHeaderMissing('X-Robots-Tag');
    $this->get('/')->assertRedirect('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('login by egyptian mobile in any format', function () {
    $u = User::create(['name' => 'محفظ', 'mobile' => '01012345670', 'password' => 'secret123']);
    $u->assignRole('teacher');
    $this->post('/login', ['login' => '+20 101 234 5670', 'password' => 'secret123'])->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($u);
});

test('login by email', function () {
    $u = User::create(['name' => 'مالك', 'email' => 'owner@khota.app', 'password' => 'secret123']);
    $this->post('/login', ['login' => 'owner@khota.app', 'password' => 'secret123'])->assertRedirect();
    $this->assertAuthenticatedAs($u);
});

test('account locks after 8 failures for 15 minutes', function () {
    $u = User::create(['name' => 'x', 'mobile' => '01012345670', 'password' => 'secret123']);
    for ($i = 0; $i < 8; $i++) {
        $this->post('/login', ['login' => '01012345670', 'password' => 'wrong'.$i]);
        \Illuminate\Support\Facades\RateLimiter::clear('login:'.sha1('01012345670|127.0.0.1'));
    }
    expect($u->fresh()->locked_until)->not->toBeNull();
    $this->post('/login', ['login' => '01012345670', 'password' => 'secret123'])->assertSessionHasErrors('login');
    $this->assertGuest();
    $this->travel(16)->minutes();
    $this->post('/login', ['login' => '01012345670', 'password' => 'secret123']);
    $this->assertAuthenticated();
});

test('forced password change blocks other pages', function () {
    $u = User::create(['name' => 'x', 'email' => 'a@b.c', 'password' => 'secret123', 'must_change_password' => true]);
    $u->assignRole('teacher');
    $this->actingAs($u)->get('/')->assertRedirect(route('password.change'));
    $this->actingAs($u)->post('/password/change', ['current_password' => 'secret123', 'password' => 'newpass99', 'password_confirmation' => 'newpass99'])
        ->assertRedirect(route('home'));
    expect($u->fresh()->must_change_password)->toBeFalse();
});
