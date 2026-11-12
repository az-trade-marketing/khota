<?php

use App\Models\Child;
use App\Models\Recitation;
use App\Policies\ChildPolicy;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Memory\RecitationService;
use App\Services\Memory\SegmentationService;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\World;

/** UPDATE-05 W2: no teacher → the guardian IS the teacher (automatically); the switch gives it when a teacher exists too. */
function w2child($w, bool $withHalaqa): Child
{
    GroupContext::set($w->group->id);
    $c = Child::create(['name' => 'TEST بلا محفظ', 'birth_date' => now()->subYears(8)->toDateString(), 'gender' => 'boy', 'halaqa_id' => $withHalaqa ? $w->halaqaA->id : null, 'status' => 'active', 'joined_at' => now()->toDateString()]);
    DB::table('child_group')->updateOrInsert(['child_id' => $c->id, 'group_id' => $w->group->id], ['halaqa_id' => $withHalaqa ? $w->halaqaA->id : null, 'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('guardians')->insert(['user_id' => $w->parentB->id, 'child_id' => $c->id, 'relation' => 'father', 'is_primary' => true, 'family_teacher' => false, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('consents')->insert(['user_id' => $w->parentB->id, 'child_id' => $c->id, 'policy_version' => (string) app(App\Services\Settings::class)->get('policy_version'), 'accepted_at' => now(), 'ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);

    return $c->fresh();
}

test('no teacher → the plain guardian gets EVERY teacher right automatically (and no 403 on any child screen)', function () {
    World::quran(true);
    $w = World::make();
    $this->withoutVite();
    $c = w2child($w, false);
    $p = $w->parentB;
    expect(ChildPolicy::hasTeacher($c))->toBeFalse()->and($p->can('teach', $c))->toBeTrue()->and($p->can('setGoal', $c))->toBeTrue()
        ->and(SegmentationService::canEdit($p, $c))->toBeTrue()->and(VoiceTasmeeService::canReview($p, $c))->toBeTrue();
    $r = app(RecitationService::class)->record($c, $p, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    expect(app(RecitationService::class)->canAdjust($p, $r))->toBeTrue();
    app(SegmentationService::class)->setPlan($c, 67, 'size', 5, [], $p);
    $bad = [];
    foreach (Route::getRoutes() as $rt) {
        if (! in_array('GET', $rt->methods(), true) || ! str_starts_with($rt->uri(), 'app/{child}') || array_diff($rt->parameterNames(), ['child', 'surah'])) {
            continue;
        }
        w4_fresh_redirector();
        $url = '/'.str_replace(['{child}', '{surah}'], [$c->id, 67], $rt->uri());
        $st = $this->actingAs($p)->get($url)->baseResponse->getStatusCode();
        if ($st >= 400) {
            $bad[] = "$url → $st";
        }
    }
    expect($bad)->toBe([]);
    w4_fresh_redirector();
    $this->actingAs($p)->get(route('app.tasmee', $c))->assertOk()->assertSee('اسمع وعلّم الأخطاء'); // the real marking screen
    w4_fresh_redirector();
    $this->actingAs($p)->get(route('app.plan', $c))->assertSee('أنت المحفظ');
});

test('teacher assigned: plain guardian follows/reviews only; the switch gives him teacher rights; never edits the teacher\'s manual score', function () {
    World::quran(true);
    $w = World::make();
    $c = w2child($w, true);
    $p = $w->parentB;
    expect(ChildPolicy::hasTeacher($c))->toBeTrue()->and($p->can('teach', $c))->toBeFalse()->and(VoiceTasmeeService::canReview($p, $c))->toBeTrue()
        ->and($w->teacherA->can('teach', $c))->toBeTrue();
    $tr = app(RecitationService::class)->record($c, $w->teacherA, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    DB::table('guardians')->where(['user_id' => $p->id, 'child_id' => $c->id])->update(['family_teacher' => true]);
    expect($p->can('teach', $c))->toBeTrue()->and(SegmentationService::canEdit($p, $c))->toBeTrue()
        ->and(app(RecitationService::class)->canAdjust($p, $tr))->toBeFalse();   // Nasser's rule: not the teacher's manual score
    $auto = Recitation::create(['child_id' => $c->id, 'recorded_by' => $w->teacherA->id, 'role_context' => 'teacher', 'kind' => 'new', 'surah_no' => 113, 'ayah_from' => 1, 'ayah_to' => 5,
        'word_from' => 1, 'word_to' => 1, 'segment_ids' => [], 'auto_score' => 9, 'final_score' => 9, 'grade' => 'ممتاز', 'source' => 'auto', 'recorded_at' => now()]);
    expect(app(RecitationService::class)->canAdjust($p, $auto))->toBeTrue();               // the automatic ones: teacher OR guardian
});

test('assigning a teacher later keeps everything the guardian recorded; the guardian keeps follow-up + review', function () {
    World::quran(true);
    $w = World::make();
    $c = w2child($w, false);
    $r = app(RecitationService::class)->record($c, $w->parentB, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    $c->forceFill(['halaqa_id' => $w->halaqaA->id])->save();
    DB::table('child_group')->where(['child_id' => $c->id, 'group_id' => $w->group->id])->update(['halaqa_id' => $w->halaqaA->id]);
    expect(Recitation::find($r->id))->not->toBeNull()->and($w->parentB->can('view', $c))->toBeTrue()
        ->and(VoiceTasmeeService::canReview($w->parentB, $c))->toBeTrue()->and($w->parentB->can('teach', $c))->toBeFalse();
});
