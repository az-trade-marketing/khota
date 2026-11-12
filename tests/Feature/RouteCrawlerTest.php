<?php

use App\Models\Consent;
use App\Services\Settings;
use Illuminate\Support\Facades\Route;
use Tests\Support\World;

/**
 * CLAUDE.md §3 route-crawler: owner zero 403/500 on every GET page; teacher cannot open another halaqa's child by URL;
 * parent cannot open another family's child by URL (403/404, no data leak).
 */
function khota_get_routes(): array
{
    $out = [];
    foreach (Route::getRoutes() as $r) {
        if (! in_array('GET', $r->methods(), true)) {
            continue;
        }
        $uri = $r->uri();
        if (preg_match('#^(livewire|storage|up$|_|sanctum)#', $uri) || str_contains($uri, 'invite/') || str_starts_with($uri, 'kid')) {
            continue;
        }
        $out[] = $r;
    }

    return $out;
}

function khota_url($route, World $w, $child): ?string
{
    $params = [];
    foreach ($route->parameterNames() as $p) {
        $params[$p] = match ($p) {
            'child' => $child->id,
            'surah' => 67,
            default => null,
        };
        if ($params[$p] === null) {
            return null;
        }
    }

    return '/'.ltrim(preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $params[$m[1]], $route->uri()), '/');
}

test('owner gets no 403/500 on any page', function () {
    World::quran();
    $w = World::make();
    app(Settings::class)->set('fees_enabled', true);
    $this->withoutVite();
    $bad = [];
    foreach (khota_get_routes() as $r) {
        $url = khota_url($r, $w, $w->childA);
        if (! $url || in_array($r->getName(), ['login', 'kid.login', 'logout'], true)) {
            continue;
        }
        w4_fresh_redirector();
        $res = $this->actingAs($w->owner)->get($url);
        $st = $res->baseResponse->getStatusCode();
        if ($st >= 500 || $st === 403) {
            $bad[] = $url.' → '.$st;
        }
    }
    expect($bad)->toBe([]);
});

test('teacher sees own halaqa child, not another halaqa child', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    foreach (khota_get_routes() as $r) {
        if (! in_array('child', $r->parameterNames(), true) || ! str_starts_with($r->getName() ?? '', 'app.') || ! khota_url($r, $w, $w->childA)) {
            continue;
        }
        $this->actingAs($w->teacherA)->get(khota_url($r, $w, $w->childA))->assertOk();
        $res = $this->actingAs($w->teacherA)->get(khota_url($r, $w, $w->childB));
        expect($res->status())->toBeIn([403, 404]);
        expect($res->getContent())->not->toContain($w->childB->name);
    }
    // admin pages are closed for teachers
    $this->actingAs($w->teacherA)->get('/admin/children')->assertForbidden();
});

test('moved child: old teacher loses access immediately', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->teacherA)->get("/app/{$w->childA->id}")->assertOk();
    $w->childA->update(['halaqa_id' => $w->halaqaB->id]);
    $this->actingAs($w->teacherA)->get("/app/{$w->childA->id}")->assertForbidden();
    $this->actingAs($w->teacherB)->get("/app/{$w->childA->id}")->assertOk();
});

test('parent sees only own children', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->parentA)->get("/app/{$w->childA->id}")->assertOk();
    $res = $this->actingAs($w->parentA)->get("/app/{$w->childB->id}");
    expect($res->status())->toBeIn([403, 404])->and($res->getContent())->not->toContain($w->childB->name);
    $this->actingAs($w->parentA)->get('/admin')->assertForbidden();
});

test('guardian without consent is sent to the privacy notice', function () {
    $w = World::make();
    $this->withoutVite();
    Consent::where('user_id', $w->parentB->id)->delete();
    $this->actingAs($w->parentB)->get("/app/{$w->childB->id}")->assertRedirect(route('consent.show'));
    $this->actingAs($w->parentB)->post('/consent', ['child_id' => $w->childB->id, 'agree' => '1'])->assertRedirect(route('home'));
    $this->actingAs($w->parentB)->get("/app/{$w->childB->id}")->assertOk();
});

test('supervisor reads children but cannot open settings', function () {
    $w = World::make();
    $this->withoutVite();
    $this->actingAs($w->supervisor)->get('/admin/children')->assertOk();
    $this->actingAs($w->supervisor)->get('/admin/settings')->assertForbidden();
});
