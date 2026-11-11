<?php

use Tests\Support\World;

test('first-time tour shows per role, is skippable and never shown again (UPDATE-01 W12)', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->teacherA)->get(route('app.plan', $w->childA))->assertOk()->assertSee('جولة سريعة', false)->assertSee('أهلًا يا شيخنا');
    $this->actingAs($w->teacherA)->post(route('prefs.tour', 'teacher'))->assertNoContent();
    $this->actingAs($w->teacherA)->get(route('app.plan', $w->childA))->assertOk()->assertDontSee('أهلًا يا شيخنا');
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
