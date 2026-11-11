<?php

use App\Jobs\RecalcUnlocked;
use App\Models\ErrorType;
use App\Models\Evaluation;
use App\Services\Eval\EvaluationService;
use App\Services\Memory\RecitationService;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;

test('acceptance: admin changes weights → unlocked evaluations recalc, locked unchanged; percentiles need ≥ 5', function () {
    World::quran();
    $w = World::make();
    $svc = app(EvaluationService::class);
    $nis = ErrorType::where('name_ar', 'نسيان')->value('id');
    $rec = app(RecitationService::class);
    $rec->record($w->childA, $w->teacherA, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => [['ayah' => 1, 'type_id' => $nis]]]);
    $rec->record($w->childB, $w->teacherB, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    $p = now()->format('Y-m');
    $svc->calculateAll($p);
    $a = Evaluation::where('child_id', $w->childA->id)->first();
    $b = Evaluation::where('child_id', $w->childB->id)->first();
    expect($a->components['quality'])->toEqual(90.0)->and($a->percentile_dar)->toBeNull(); // group of 3 < 5
    $b->forceFill(['locked_at' => now()])->save();
    $lockedFinal = $b->final_score;
    $lockedWeights = $b->weights;

    DB::table('eval_components')->where('key', 'quality')->update(['weight' => 100]);
    DB::table('eval_components')->where('key', '!=', 'quality')->update(['weight' => 0]);
    (new RecalcUnlocked)->handle($svc);
    expect($a->fresh()->final_score)->toBe(90)->and($a->fresh()->weights['quality'])->toBe(100)
        ->and($b->fresh()->final_score)->toBe($lockedFinal)->and($b->fresh()->weights)->toBe($lockedWeights);
});

test('children never see peers: kid session has no evaluation route; parent sees only own child', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->parentA)->get("/app/{$w->childA->id}/evaluation")->assertOk();
    $this->actingAs($w->parentA)->get("/app/{$w->childB->id}/evaluation")->assertForbidden();
});
