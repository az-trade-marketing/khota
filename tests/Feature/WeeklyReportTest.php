<?php

use App\Models\WeeklyReport;
use App\Models\WhatsappNumber;
use App\Services\Memory\RecitationService;
use App\Services\Reports\WeeklyReports;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\Support\World;

test('weekly report: built, parent notified in-app, signed public link (14 days, this child only), wa.me fallback', function () {
    World::quran();
    $w = World::make();
    $this->withoutVite();
    app(RecitationService::class)->record($w->childA, $w->teacherA, ['kind' => 'new', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => []]);
    $this->artisan('khota:weekly-reports --force')->assertSuccessful();
    $r = WeeklyReport::where('child_id', $w->childA->id)->first();
    expect($r->data['recitations'])->toBe(1)->and($w->parentA->notifications()->count())->toBeGreaterThan(0);
    $this->get($r->publicUrl())->assertOk()->assertSee($w->childA->name)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/r/'.$r->id)->assertForbidden();               // unsigned
    $this->travel(15)->days();
    $this->get($r->publicUrl() ? URL::temporarySignedRoute('reports.public', now()->subDay(), ['report' => $r->id]) : '')->assertForbidden();
    $this->travelBack();
    $this->actingAs($w->parentA)->get("/app/{$w->childA->id}/reports/{$r->id}")->assertOk()->assertSee('wa.me/');
    $this->actingAs($w->parentB)->get("/app/{$w->childA->id}/reports/{$r->id}")->assertForbidden();
});

test('WhatsApp Cloud API used only when a number + template exist; sends are logged', function () {
    World::quran();
    $w = World::make();
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]], 200)]);
    $svc = app(WeeklyReports::class);
    $r = $svc->build($w->childA);
    $svc->notify($r);
    Http::assertNothingSent();
    WhatsappNumber::create(['label' => 'x', 'display_number' => '01099990009', 'phone_number_id' => '123', 'token' => 't', 'services' => ['reports'], 'templates' => ['reports' => 'weekly_ar']]);
    $svc->notify($r);
    Http::assertSentCount(1);
    expect(DB::table('message_log')->where('channel', 'wa_api')->where('status', 'sent')->count())->toBe(1);
});
