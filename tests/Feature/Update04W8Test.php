<?php

use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;
use Illuminate\Support\Facades\Route;
use Tests\Support\World;

/**
 * UPDATE-04 W8 crawler: an adult member's «أنا» record (W4) — his own pages never 500 (context follows his record into his
 * personal group), nobody else (dar admin / teacher / other parent) can open it while private (404/403, no name leak),
 * and the voice / tasmee scope routes behave for every role.
 */
function w8_routes(): array
{
    $out = [];
    foreach (Route::getRoutes() as $r) {
        if (in_array('GET', $r->methods(), true) && str_starts_with($r->uri(), 'app/{child}') && ! str_contains($r->uri(), '{voice}') && ! str_contains($r->uri(), '{report}') && ! str_contains($r->uri(), '{recording}')) {
            $out[] = $r;
        }
    }

    return $out;
}

function w8_url($route, int $child): ?string
{
    $params = ['child' => $child, 'surah' => 67];
    foreach ($route->parameterNames() as $p) {
        if (! isset($params[$p])) {
            return null;
        }
    }

    return '/'.preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $params[$m[1]], $route->uri());
}

test('W8 crawler: the adult «أنا» record — own pages never 500; private from everyone else (no data leak)', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    GroupContext::reset();
    $w->teacherA->forceFill(['name' => 'الشيخ المختبر'])->save();
    $self = app(IndividualAccount::class)->enableSelf($w->teacherA, ['gender' => 'boy']);
    $self->forceFill(['name' => 'زكريا الخاص'])->save();
    $bad = [];
    $n = 0;
    foreach (w8_routes() as $r) {
        if (! ($url = w8_url($r, $self->id))) {
            continue;
        }
        w4_fresh_redirector();
        $st = $this->actingAs($w->teacherA)->get($url)->baseResponse->getStatusCode();
        if ($st >= 500) {
            $bad[] = "self $url → $st";
        }
        $n++;
        foreach (['admin' => $w->admin, 'supervisor' => $w->supervisor, 'teacherB' => $w->teacherB, 'parentA' => $w->parentA] as $label => $u) {
            w4_fresh_redirector();
            $res = $this->actingAs($u)->get($url);
            $code = $res->baseResponse->getStatusCode();
            if (! in_array($code, [302, 403, 404], true) || str_contains((string) $res->baseResponse->getContent(), 'زكريا الخاص')) {
                $bad[] = "$label → $url → $code";
            }
        }
    }
    expect($bad)->toBe([])->and($n)->toBeGreaterThanOrEqual(10); // every GET page of a learner (map, plan, mushaf, tasmee, eval, prior, deeds, reports, record, history…)
});
