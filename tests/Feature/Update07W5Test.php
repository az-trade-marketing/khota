<?php

use App\Livewire\Admin\Certificates;
use App\Models\Child;
use App\Services\Kid\MedalService;
use App\Services\Memory\SegmentationService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-07 W5 medals + certificates: earned only by memorising IN Khota, issued once, PDFs, public check, admin texts / on-off. */
function w5Memorise(Child $c, array $surahs, bool $prior = false): void
{
    $svc = app(SegmentationService::class);
    foreach ($surahs as $s) {
        foreach ($svc->segments($c, $s) as $g) {
            $g->forceFill(['status' => 'memorised', 'memorised_at' => now()->subDay(), 'stability_days' => 20, 'last_quality' => 1, 'last_reviewed_at' => now()->subHour(), 'prior_balance' => $prior])->save();
        }
    }
}

test('a completed surah → «أول خطوة» + a surah certificate, once; juz 30 → its medal + a formal juz certificate; guardians notified', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $c = Child::find($w->childA->id);
    w5Memorise($c, [114]);
    $new = app(MedalService::class)->check($c);
    expect($new)->toContain('وسام «أول خطوة»')->toContain('شهادة سورة الناس')
        ->and(DB::table('child_medals')->where('child_id', $c->id)->pluck('medal_key')->all())->toBe(['first_step'])
        ->and(DB::table('certificates')->where('child_id', $c->id)->where('kind', 'surah')->value('style'))->toBe('kids') // 9 years old
        ->and($w->parentA->notifications()->count())->toBeGreaterThan(0);
    expect(app(MedalService::class)->check($c))->toBe([]); // never twice
    w5Memorise($c, range(78, 114));
    app(MedalService::class)->check(Child::find($c->id));
    expect(DB::table('child_medals')->where('child_id', $c->id)->where('medal_key', 'juz30')->exists())->toBeTrue()
        ->and(DB::table('certificates')->where('child_id', $c->id)->where('achievement', 'جزء عمّ كاملًا')->value('style'))->toBe('formal')
        ->and(DB::table('certificates')->where('child_id', $c->id)->whereNull('code')->count())->toBe(0);
});

test('prior balance never earns; a switched-off medal is not given; perfect tasmee medal', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $c = Child::find($w->childB->id);
    w5Memorise($c, [114], prior: true);
    expect(app(MedalService::class)->check($c))->toBe([]);
    $this->actingAs($w->admin);
    Livewire::test(Certificates::class)->set('m.perfect.enabled', false)->call('saveMedals');
    DB::table('recitations')->insert(['child_id' => $c->id, 'recorded_by' => $w->teacherB->id, 'role_context' => 'teacher', 'kind' => 'test', 'surah_no' => 113,
        'ayah_from' => 1, 'word_from' => 1, 'ayah_to' => 5, 'word_to' => 4, 'segment_ids' => '[]', 'auto_score' => 10, 'final_score' => 10, 'grade' => 'ممتاز',
        'source' => 'halaqa', 'recorded_at' => now(), 'offline_uuid' => (string) Str::uuid(), 'group_id' => $w->group->id, 'created_at' => now(), 'updated_at' => now()]);
    app()->forgetInstance(\App\Services\Settings::class);
    expect(app(MedalService::class)->check(Child::find($c->id)))->toBe([]);
    Livewire::test(Certificates::class)->set('m.perfect.enabled', true)->set('m.perfect.name', 'متقن جدًا')->call('saveMedals');
    expect(app(MedalService::class)->check(Child::find($c->id)))->toBe(['وسام «متقن جدًا»']);
});

test('certificate PDF for those who see the learner; public check shows the initial only; strangers get nothing', function () {
    World::quran(true);
    $w = World::make();
    GroupContext::set($w->group->id);
    $c = Child::find($w->childA->id);
    w5Memorise($c, [114]);
    app(MedalService::class)->check($c);
    $cert = DB::table('certificates')->where('child_id', $c->id)->where('kind', 'surah')->first();
    $r = $this->actingAs($w->parentA)->get('/app/'.$c->id.'/certificates/'.$cert->id.'.pdf');
    $r->assertOk();
    expect($r->headers->get('Content-Type'))->toBe('application/pdf')->and(substr($r->getContent(), 0, 4))->toBe('%PDF');
    $this->actingAs($w->parentA)->get('/app/'.$c->id.'/medals')->assertOk()->assertSee('أول خطوة')->assertSee($cert->code)->assertSee('فاضلك');
    $this->actingAs($w->parentB)->get('/app/'.$c->id.'/certificates/'.$cert->id.'.pdf')->assertForbidden();
    auth()->logout();
    $this->get('/c/'.$cert->code)->assertOk()->assertSee('شهادة صحيحة')->assertSee('سورة الناس')->assertDontSee($c->name)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/c/KH-2026-99999')->assertNotFound();
});
