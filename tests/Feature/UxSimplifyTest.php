<?php

use Tests\Support\World;

test('UPDATE-09 W4: no tour carousel any more — existing users get the one-time «شكل جديد أسهل» card instead (was UPDATE-01 W12 tour)', function () {
    World::quran();
    $w = World::make();
    $w->parentA->forceFill(['created_at' => now()->subMonth()])->save();
    $this->actingAs($w->teacherA)->get(route('app.plan', $w->childA))->assertOk()->assertDontSee('أهلًا يا شيخنا');
    $this->actingAs($w->parentA)->get(route('app.today', $w->childA))->assertOk()->assertSee('شكل جديد أسهل')->assertSee('وريني');
    $this->actingAs($w->parentA)->postJson(route('prefs.v2'), ['intro' => 1])->assertNoContent();
    $this->actingAs($w->parentA)->get(route('app.today', $w->childA))->assertOk()->assertDontSee('شكل جديد أسهل');
    $this->actingAs($w->teacherA)->post(route('prefs.tour', 'nope'))->assertNotFound();
});

test('main screens carry the «؟» help link and tasmee opens on the guided step bar with plan prefill', function () {
    World::quran();
    $w = World::make();
    $u = $w->teacherA;
    foreach ([route('app.map', $w->childA), route('app.mushaf', $w->childA), route('app.plan', $w->childA), route('app.eval', $w->childA), route('app.tasmee', $w->childA)] as $url) {
        $this->actingAs($u)->get($url)->assertOk()->assertSee('aria-label="إزاي أستخدم الشاشة دي">؟</a>', false);
    }
    $this->actingAs($u)->get(route('app.tasmee', $w->childA))->assertSee('هيسمّع إيه؟')->assertSee('اسمع وعلّم الأخطاء')->assertSee('النتيجة والحفظ')->assertSee('رجوع للخطة');
});

test('pill and button components meet the 48px touch-target rule', function () {
    expect(file_get_contents(resource_path('views/components/pill.blade.php')))->toContain('min-h-[48px]')
        ->and(file_get_contents(resource_path('views/components/btn.blade.php')))->toContain('min-h-[48px]');
});
