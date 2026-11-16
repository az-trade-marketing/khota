<?php

use App\Livewire\App\PlanSetup;
use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;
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
    Livewire::actingAs($b['t'])->test(PlanSetup::class, ['child' => $b['c']])->set('what', 'juz30')->call('save');
    expect(DB::table('goals')->where('child_id', $b['c']->id)->value('group_id'))->toBe($b['g']->id);
});

test('UPDATE-03 W8 crawler: individual learner + guest — own pages never 500, other children 404/403 with no data; guests only see public pages', function () {
    World::quran();
    $w = World::make();
    GroupContext::reset();
    $res = app(IndividualAccount::class)->create(['name' => 'متعلم فردي', 'mobile' => '01044400001', 'email' => null,
        'password' => 'learn2026', 'gender' => 'boy', 'birth_date' => now()->subYears(25)->toDateString()]);
    $u = $res['user'];
    $self = $res['child'];
    $this->withoutVite();
    $bad = [];
    foreach (w4_routes() as $r) {
        if (in_array($r->getName(), ['login', 'logout'], true)) {
            continue;
        }
        if ($url = w4_url($r, ['child' => $self->id, 'halaqa' => $self->halaqa_id])) {
            w4_fresh_redirector();
            $st = $this->actingAs($u)->get($url)->baseResponse->getStatusCode();
            if ($st >= 500) {
                $bad[] = "individual own $url → $st";
            }
        }
        if (array_intersect($r->parameterNames(), ['child', 'halaqa']) && ($url = w4_url($r, ['child' => $w->childA->id, 'halaqa' => $w->halaqaA->id]))) {
            w4_fresh_redirector();
            $res2 = $this->actingAs($u)->get($url);
            $st = $res2->baseResponse->getStatusCode();
            if (! in_array($st, [403, 404], true) || str_contains((string) $res2->baseResponse->getContent(), 'يوسف')) {
                $bad[] = "individual OTHER $url → $st";
            }
        }
    }
    // guests
    auth()->logout();
    GroupContext::reset();
    $public = ['public.mushaf', 'public.mushaf.surah', 'public.mushaf.juz', 'public.mushaf.page', 'privacy', 'about', 'offline', 'manifest', 'sw', 'kid.login',
        'group-request.show', 'signup.show', 'csrf.token', 'dar.logo', 'audio.manifest', 'audio.silence', 'help', 'quran.search', 'quran.pack', 'quran.pack.text',
        'password.forgot', 'certificate.verify', 'feedback.show', 'terms', 'rights', 'contact', 'legal.delete']; // UPDATE-08 W5 feedback · W8 legal pages // UPDATE-08 W2 self-service reset · UPDATE-07 W5 QR check // UPDATE-05-ADD1: search is public (rate-limited)
    foreach (w4_routes() as $r) {
        if (in_array($r->getName(), ['login', 'logout'], true) || ! ($url = w4_url($r, ['child' => $w->childA->id, 'halaqa' => $w->halaqaA->id]))) {
            continue;
        }
        w4_fresh_redirector();
        $resp = $this->get($url);
        $st = $resp->baseResponse->getStatusCode();
        $isPublic = in_array($r->getName(), $public, true) || str_starts_with($r->uri(), 'join/');
        if ($st >= 500 || (! $isPublic && ! in_array($st, [302, 401, 403, 404], true)) || str_contains((string) $resp->baseResponse->getContent(), 'يوسف')) {
            $bad[] = "guest $url → $st";
        }
    }
    expect($bad)->toBe([]);
});
