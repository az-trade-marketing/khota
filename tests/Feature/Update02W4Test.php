<?php

use App\Livewire\App\GoalWizard;
use App\Support\GroupContext;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\Support\World;

/**
 * UPDATE-02 W4 route-crawler per role per group:
 *  - every GET page a role can reach in its OWN group → never 500;
 *  - every GET URL pointing at the OTHER group's child / sub-group / recording → 404 or 403, and the other group's
 *    child name never appears in the body (no data leak) — for every role of both groups.
 */
function w4_routes(): array
{
    $out = [];
    foreach (Route::getRoutes() as $r) {
        $uri = $r->uri();
        if (! in_array('GET', $r->methods(), true) || preg_match('#^(livewire|storage|up$|_|sanctum|kid|invite/|r/|audio)#', $uri)) {
            continue;
        }
        $out[] = $r;
    }

    return $out;
}

/** Livewire swaps `redirect` while a component boots and restores it on dehydrate; a component that aborts in mount (403/404)
 * never restores it — harmless per web request, but in ONE long test process later plain routes would get Livewire's Redirector. */
function w4_fresh_redirector(): void
{
    app()->singleton('redirect', function ($app) {
        $r = new Redirector($app['url']);
        $r->setSession($app['session.store']);

        return $r;
    });
    app()->forgetInstance('redirect');
}

function w4_url($route, array $ids): ?string
{
    $params = [];
    foreach ($route->parameterNames() as $p) {
        $params[$p] = match ($p) {
            'child' => $ids['child'], 'halaqa' => $ids['halaqa'], 'recording' => $ids['recording'] ?? null, 'surah' => 67, 'role' => 'parent', 'screen' => 'home', 'list' => 'children', 'report' => null,
            default => null,
        };
        if ($params[$p] === null) {
            return null;
        }
    }

    return '/'.ltrim(preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $params[$m[1]], $route->uri()), '/');
}

test('W4 crawler: every role of both groups — own pages never 500; the other group’s objects are 404/403 with no data', function () {
    World::quran();
    $w = World::make();
    $b = secondGroup($w);
    $this->withoutVite();
    $aIds = ['child' => $w->childA->id, 'halaqa' => $w->halaqaA->id];
    $bIds = ['child' => $b['c']->id, 'halaqa' => $b['h']->id];
    $cases = [
        ['admin', $w->admin, $aIds, $bIds, 'زياد'], ['supervisor', $w->supervisor, $aIds, $bIds, 'زياد'], ['teacherA', $w->teacherA, $aIds, $bIds, 'زياد'],
        ['parentA', $w->parentA, $aIds, $bIds, 'زياد'], ['familyParent', $w->familyParent, ['child' => $w->familyChild->id, 'halaqa' => $w->halaqaA->id], $bIds, 'زياد'],
        ['B mgr', $b['mgr'], $bIds, $aIds, 'يوسف'], ['B teacher', $b['t'], $bIds, $aIds, 'يوسف'], ['B parent', $b['p'], $bIds, $aIds, 'يوسف'],
    ];
    $bad = [];
    $checked = 0;
    foreach ($cases as [$label, $u, $own, $other, $otherName]) {
        foreach (w4_routes() as $r) {
            if (in_array($r->getName(), ['login', 'logout', 'kid.login', 'group-request.show'], true)) {
                continue;
            }
            $hasObj = (bool) array_intersect($r->parameterNames(), ['child', 'halaqa']);
            if ($url = w4_url($r, $own)) {
                w4_fresh_redirector();
                $res = $this->actingAs($u)->get($url);
                $st = $res->baseResponse->getStatusCode();
                if ($st >= 500) {
                    $e = $res->exception;
                    $bad[] = "$label own $url → $st".($e ? ' '.class_basename($e).': '.mb_substr($e->getMessage(), 0, 160) : '');
                }
                $checked++;
            }
            if ($hasObj && ($url = w4_url($r, $other))) {
                w4_fresh_redirector();
                $res = $this->actingAs($u)->get($url);
                $st = $res->baseResponse->getStatusCode();
                $body = (string) $res->baseResponse->getContent();
                if (! in_array($st, [403, 404], true) || str_contains($body, $otherName)) {
                    $bad[] = "$label OTHER $url → $st".(str_contains($body, $otherName) ? ' LEAK' : '');
                }
                $checked++;
            }
        }
    }
    expect($bad)->toBe([])->and($checked)->toBeGreaterThan(200);
});

test('W4: UPDATE-01 features still work inside a second group (plan, tasmee page, mushaf, deeds, evaluation, goal wizard)', function () {
    World::quran(true);
    $w = World::make();
    $b = secondGroup($w);
    $this->withoutVite();
    foreach (['app.map', 'app.plan', 'app.tasmee', 'app.mushaf', 'app.eval', 'app.prior'] as $name) {
        $this->actingAs($b['t'])->get(route($name, $b['c']))->assertOk();
    }
    $this->actingAs($b['p'])->get(route('app.deeds', $b['c']))->assertOk();
    $this->actingAs($b['p'])->get(route('parent.home'))->assertOk()->assertSee('زياد')->assertDontSee('يوسف');
    GroupContext::set($b['g']->id);
    Livewire::actingAs($b['t'])->test(GoalWizard::class)->call('start', $b['c']->id)->set('what', 'juz30')
        ->call('next')->call('next')->call('save');
    expect(DB::table('goals')->where('child_id', $b['c']->id)->value('group_id'))->toBe($b['g']->id);
});
