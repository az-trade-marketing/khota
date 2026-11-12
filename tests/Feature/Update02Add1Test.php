<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

/** UPDATE-02 ADD1: never the raw «419 PAGE EXPIRED» page. */
test('expired CSRF token on a form → back to the same form with the Arabic hint, input kept, secrets dropped', function () {
    Route::post('/_t419', fn () => throw new TokenMismatchException)->middleware('web');
    $this->from('/login')->post('/_t419', ['login' => '01099990001', 'password' => 'x'])
        ->assertRedirect('/login')->assertSessionHas('status_warn', 'الصفحة فضلت مفتوحة كتير، دوس تاني')
        ->assertSessionHasInput('login', '01099990001')->assertSessionMissing('_old_input.password');
    $this->get('/login')->assertOk()->assertSee('الصفحة فضلت مفتوحة كتير، دوس تاني')->assertDontSee('PAGE EXPIRED');
});

test('Livewire/JSON 419 → JSON with the hint and a fresh token (no native confirm, no raw page)', function () {
    Route::post('/_t419j', fn () => throw new TokenMismatchException)->middleware('web');
    $this->postJson('/_t419j')->assertStatus(419)->assertJsonPath('message', 'الصفحة فضلت مفتوحة كتير، دوس تاني')->assertJsonStructure(['csrf']);
});

test('keep-alive endpoint returns a fresh token, uncached; the 419 fallback page is friendly', function () {
    $this->getJson('/csrf-token')->assertOk()->assertJsonStructure(['token'])->assertHeader('Cache-Control', 'no-store, private');
    expect(view('errors.419')->render())->toContain('دوس تاني')->not->toContain('PAGE EXPIRED');
});

test('an expired login session lands on /login with a message; «افتكرني» lasts 30 days', function () {
    $this->withCookie(config('session.cookie'), 'stale')->get('/parent')->assertRedirect('/login');
    $this->get('/login')->assertSee('الجلسة خلصت');
    $g = auth()->guard('web');
    expect((fn () => $this->rememberDuration)->call($g))->toBe(60 * 24 * 30);
});
