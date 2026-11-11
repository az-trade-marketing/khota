<?php

use App\Livewire\App\HalaqaParents;
use App\Notifications\SimpleNotice;
use App\Services\Settings;
use App\Support\Totp;
use Livewire\Livewire;
use Tests\Support\World;

test('TOTP: RFC 6238 test vector and admin second factor when enabled', function () {
    // RFC 6238 SHA1 secret "12345678901234567890" (base32 GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ) at T=59 → 94287082 (last 6: 287082)
    expect(Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59))->toBe('287082');
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->admin)->get('/admin')->assertOk();
    app(Settings::class)->set('admin_totp', true);
    $this->actingAs($w->admin)->get('/admin')->assertRedirect(route('twofactor.show'));
    $this->actingAs($w->admin)->get('/2fa')->assertOk();
    $secret = session('totp_pending');
    $this->actingAs($w->admin)->post('/2fa', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->actingAs($w->admin)->post('/2fa', ['code' => Totp::code($secret)])->assertRedirect();
    $this->actingAs($w->admin)->get('/admin')->assertOk();
    $this->actingAs($w->teacherA)->get('/app')->assertRedirect(); // teachers are not asked
});

test('security headers and private files', function () {
    $this->get('/login')->assertHeader('Permissions-Policy');
    expect(config('filesystems.disks.local.serve'))->toBeFalse();
    $this->get('/storage/recordings/1/x.webm')->assertNotFound();
});

test('help sheets and quick guide PDFs per role', function () {
    $w = World::make();
    $this->withoutVite();
    foreach (array_keys(config('help.screens')) as $s) {
        $this->actingAs($w->teacherA)->get("/help/$s")->assertOk();
    }
    foreach (['admin', 'teacher', 'parent'] as $r) {
        $this->actingAs($w->admin)->get("/guide/$r.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
    $this->get('/privacy')->assertOk()->assertSee('مين يشوف البيانات دي');
});

test('notifications list + teacher issues a new login link only for his halaqa parents', function () {
    $w = World::make();
    $this->withoutVite();
    $w->parentA->notify(new SimpleNotice('تجربة تنبيه', '/parent'));
    $this->actingAs($w->parentA)->get('/notifications')->assertOk()->assertSee('تجربة تنبيه');
    Livewire::actingAs($w->teacherA)->test(HalaqaParents::class)->assertSee($w->parentA->name)->assertDontSee($w->parentB->name)
        ->call('link', $w->parentA->id)->assertSee('ابعت على واتساب');
    Livewire::actingAs($w->teacherA)->test(HalaqaParents::class)->call('link', $w->parentB->id)->assertForbidden();
});
