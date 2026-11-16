<?php

use App\Models\Child;
use App\Models\User;
use App\Services\Account\AccountDeletion;
use App\Services\Auth\OtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\World;

/** UPDATE-08 W8 legal pages (AR + EN, versioned) + «حذف الحساب والبيانات» (in-app + public by code; grace days; what stays). */
test('legal pages are public, Arabic + English, dated; linked from login', function () {
    World::quran();
    World::make();
    $this->withoutVite();
    foreach (['/privacy' => 'سياسة الخصوصية', '/terms' => 'شروط الاستخدام', '/rights' => 'الحقوق والمصادر', '/contact' => 'تواصل معنا', '/account/delete' => 'حذف الحساب والبيانات'] as $u => $t) {
        $this->get($u)->assertOk()->assertSee($t)->assertSee('English')->assertSee(config('khota.legal_version'));
    }
    $this->get('/login')->assertSee(route('legal.delete'))->assertSee(route('terms'));
    $this->get('/start')->assertSee(config('khota.legal_version'));
});

test('in-app deletion: password + «احذف» → signed out, stopped; after the grace days: personal data + own-only child gone, a taught child kept', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    $solo = Child::create(['name' => 'TEST وحيد', 'birth_date' => now()->subYears(7)]);
    DB::table('guardians')->insert(['user_id' => $w->parentA->id, 'child_id' => $solo->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => true, 'created_at' => now(), 'updated_at' => now()]);
    $w->parentA->forceFill(['password' => Hash::make('secret123'), 'mobile' => '01000000999'])->save();
    $this->actingAs($w->parentA)->post('/account/delete', ['password' => 'wrong', 'confirm' => 'احذف'])->assertSessionHasErrors('password');
    $this->actingAs($w->parentA)->post('/account/delete', ['password' => 'secret123', 'confirm' => 'احذف'])->assertRedirect(route('legal.delete'));
    $this->assertGuest();
    expect($w->parentA->fresh()->is_active)->toBeFalse()->and(AccountDeletion::pending($w->parentA))->toBeTrue()
        ->and($w->owner->notifications()->count())->toBeGreaterThanOrEqual(1);
    // nothing deleted before the grace days
    expect(app(AccountDeletion::class)->runDue())->toBe(0);
    $this->travel(AccountDeletion::GRACE_DAYS + 1)->days();
    expect(app(AccountDeletion::class)->runDue())->toBe(1);
    $u = User::withoutGlobalScopes()->find($w->parentA->id);
    expect($u->name)->toBe('حساب محذوف')->and($u->mobile)->toBeNull()->and($u->email)->toBeNull()->and($u->is_active)->toBeFalse()
        ->and(Child::withoutGlobalScopes()->find($solo->id))->toBeNull()                 // followed only by him → deleted
        ->and(Child::withoutGlobalScopes()->find($w->childA->id))->not->toBeNull()       // has a teacher (the Dar's record) → kept
        ->and(DB::table('guardians')->where('user_id', $u->id)->count())->toBe(0);
});

test('the owner re-activating cancels; the owner account cannot be deleted; public deletion by e-mail code', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    app(AccountDeletion::class)->request($w->parentB, 'app');
    Livewire\Livewire::actingAs($w->owner)->test(App\Livewire\Owner\UserShow::class, ['user' => $w->parentB->id])->call('toggleActive');
    expect(AccountDeletion::pending($w->parentB))->toBeFalse()->and($w->parentB->fresh()->is_active)->toBeTrue();
    expect(fn () => app(AccountDeletion::class)->request($w->owner, 'app'))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
    // public page: unknown contact → same answer, nothing sent
    config(['khota.otp_fake' => true]);
    $this->post('/account/delete/code', ['contact' => 'nobody@example.com'])->assertSessionHas('status');
    $this->post('/account/delete/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post('/account/delete/restart');
    $w->teacherB->forceFill(['email' => 'tb@example.com'])->save();
    $this->post('/account/delete/code', ['contact' => 'TB@example.com'])->assertSessionHas('status');
    $this->post('/account/delete/confirm', ['code' => OtpService::fakeLast()])->assertRedirect(route('legal.delete'));
    expect(AccountDeletion::pending($w->teacherB))->toBeTrue()->and($w->teacherB->fresh()->is_active)->toBeFalse();
});
