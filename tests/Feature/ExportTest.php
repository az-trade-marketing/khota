<?php

use App\Http\Controllers\ExportController;
use App\Services\Eval\EvaluationService;
use Tests\Support\World;

test('every admin list exports to Excel for admin; teacher forbidden', function () {
    World::quran();
    $w = World::make();
    foreach (array_keys(ExportController::LISTS) as $l) {
        $this->actingAs($w->admin)->get("/admin/export/$l")->assertOk()->assertHeader('content-disposition');
    }
    $this->actingAs($w->teacherA)->get('/admin/export/children')->assertForbidden();
});

test('PDFs render for staff and parent of the child only', function () {
    World::quran();
    $w = World::make();
    app(EvaluationService::class)->calculate($w->childA, now()->format('Y-m'));
    $this->actingAs($w->parentA)->get("/children/{$w->childA->id}/report.pdf?period=".now()->format('Y-m'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($w->parentB)->get("/children/{$w->childA->id}/report.pdf?period=".now()->format('Y-m'))->assertForbidden();
    $this->actingAs($w->admin)->get('/admin/reports/halaqa.pdf?period='.now()->format('Y-m'))->assertOk();
});
